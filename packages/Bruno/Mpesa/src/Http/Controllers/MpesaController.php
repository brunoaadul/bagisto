<?php

namespace Bruno\Mpesa\Http\Controllers;

use Illuminate\Http\Request;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\InvoiceRepository;
use Bruno\Mpesa\Lib\MpesaHelper;
use Illuminate\Support\Facades\Log;

class MpesaController extends Controller
{
    protected $orderRepository;
    protected $invoiceRepository;
    protected $mpesa;

    public function __construct(
        OrderRepository $orderRepository,
        InvoiceRepository $invoiceRepository,
        MpesaHelper $mpesa
    ) {
        $this->orderRepository = $orderRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->mpesa = $mpesa;
    }

    /**
     * Handles both rendering the payment form (GET) and processing the STK push (POST).
     */
    public function initiateSTK(Request $request)
    {
        Log::debug('Initiate STK called', ['method' => $request->method(), 'full_url' => $request->fullUrl()]);

        if ($request->isMethod('get')) {
            $cart = Cart::getCart();
            Log::debug('GET request detected', ['cart' => $cart]);

            if (!$cart) {
                Log::warning('Cart not found in GET request');
                return redirect()->route('shop.checkout.cart.index')
                    ->with('error', 'Cart is empty');
            }

            Log::debug('Rendering payment form', [
                'cart_id' => $cart->id ?? null,
                'billingAddress' => $cart->billing_address ?? 'Not Set'
            ]);

            return view('mpesa::mpesa-form', [
                'cart'           => $cart,
                'billingAddress' => $cart->billing_address
            ]);
        }

        // For POST request, process STK push initiation.
        $cart = Cart::getCart();
        Log::debug('POST request detected', ['cart' => $cart]);

        if (!$cart) {
            Log::error('Cart not found in POST request');
            return response()->json([
                'success' => false,
                'message' => 'Cart is empty'
            ]);
        }

        $phone = $request->input('mpesa_phone');
        Log::debug('Phone input received', ['phone' => $phone]);

        if (!$phone) {
            Log::error('No phone number provided');
            return response()->json([
                'success' => false,
                'message' => 'Phone number is required'
            ]);
        }

        // Format phone number: remove leading zero and prepend country code (254)
        $formattedPhone = preg_replace('/^0/', '254', $phone);
        Log::debug('Formatted phone number', ['formattedPhone' => $formattedPhone]);

        if (!preg_match('/^254\d{9}$/', $formattedPhone)) {
            Log::error('Invalid phone number format', ['formattedPhone' => $formattedPhone]);
            return response()->json([
                'success' => false,
                'message' => 'Invalid phone number format'
            ]);
        }

        try {
            Log::debug('Attempting to initiate STK push', [
                'phone'   => $formattedPhone,
                'amount'  => $cart->grand_total,
                'orderId' => $cart->id
            ]);

            $response = $this->mpesa->initiateSTKPush(
                $formattedPhone,
                $cart->grand_total,
                $cart->id,
                route('mpesa.callback')
            );

            Log::info('STK Push Response received', ['response' => $response]);

            if (isset($response['ResponseCode']) && $response['ResponseCode'] === "0") {
                session()->put('mpesa_checkout_request_id', $response['CheckoutRequestID']);
                session()->put('mpesa_order_id', $cart->id);

                Log::debug('STK push initiated successfully', [
                    'CheckoutRequestID' => $response['CheckoutRequestID']
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'STK push sent successfully',
                    'checkout_request_id' => $response['CheckoutRequestID']
                ]);
            }

            Log::error('STK push did not return success', ['response' => $response]);

            return response()->json([
                'success' => false,
                'message' => $response['ResponseDescription'] ?? 'Failed to initiate payment'
            ]);
        } catch (\Exception $e) {
            Log::error('STK Push Exception caught', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate payment: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Handles the callback from M-Pesa.
     */
    public function callback(Request $request)
    {
        Log::debug('Callback received', ['data' => $request->all()]);

        try {
            $callbackData = $request->all();
            if (!isset($callbackData['Body']['stkCallback'])) {
                Log::error('Invalid callback data structure', ['data' => $callbackData]);
                throw new \Exception('Invalid callback data structure');
            }

            $stkCallback = $callbackData['Body']['stkCallback'];
            $resultCode = $stkCallback['ResultCode'];
            $checkoutRequestId = $stkCallback['CheckoutRequestID'];

            Log::debug('Processing callback', [
                'ResultCode' => $resultCode,
                'CheckoutRequestID' => $checkoutRequestId
            ]);

            if ($resultCode == 0) {
                $items = $stkCallback['CallbackMetadata']['Item'];
                $amount = null;
                $mpesaReceiptNumber = null;
                $transactionDate = null;
                $phoneNumber = null;

                foreach ($items as $item) {
                    switch ($item['Name']) {
                        case 'Amount':
                            $amount = $item['Value'];
                            break;
                        case 'MpesaReceiptNumber':
                            $mpesaReceiptNumber = $item['Value'];
                            break;
                        case 'TransactionDate':
                            $transactionDate = $item['Value'];
                            break;
                        case 'PhoneNumber':
                            $phoneNumber = $item['Value'];
                            break;
                    }
                }

                Log::debug('Callback data parsed', [
                    'amount'             => $amount,
                    'mpesaReceiptNumber' => $mpesaReceiptNumber,
                    'transactionDate'    => $transactionDate,
                    'phoneNumber'        => $phoneNumber
                ]);

                if ($orderId = session()->get('mpesa_order_id')) {
                    Log::debug('Order ID found in session', ['order_id' => $orderId]);

                    // Create the order from cart data
                    $order = $this->orderRepository->create(Cart::prepareDataForOrder());
                    Log::debug('Order created', ['order_id' => $order->id]);

                    // Update the order with payment details
                    $this->orderRepository->update([
                        'status'            => 'processing',
                        'mpesa_receipt'     => $mpesaReceiptNumber,
                        'mpesa_phone'       => $phoneNumber,
                        'transaction_date'  => $transactionDate
                    ], $order->id);
                    Log::debug('Order updated with payment details', ['order_id' => $order->id]);

                    if ($order->canInvoice()) {
                        $this->invoiceRepository->create($this->prepareInvoiceData($order));
                        Log::debug('Invoice created for order', ['order_id' => $order->id]);
                    }

                    // Deactivate the current cart session
                    Cart::deActivateCart();
                    Log::debug('Cart deactivated');

                    session()->flash('order', $order);

                    return response()->json([
                        'success'      => true,
                        'message'      => 'Payment completed successfully',
                        'redirect_url' => route('shop.checkout.success')
                    ]);
                }
            }

            Log::warning('Callback processing failed or payment not successful', ['stkCallback' => $stkCallback]);
            return response()->json([
                'success' => false,
                'message' => $stkCallback['ResultDesc'] ?? 'Payment failed'
            ]);
        } catch (\Exception $e) {
            Log::error('Callback Exception caught', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to process payment callback'
            ]);
        }
    }

    /**
     * Prepares invoice data for the order.
     */
    protected function prepareInvoiceData($order)
    {
        $invoiceData = ['order_id' => $order->id];
        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }
        Log::debug('Prepared invoice data', ['invoiceData' => $invoiceData]);
        return $invoiceData;
    }

    /**
     * Checks the status of the pending transaction.
     */
    public function checkStatus(Request $request)
    {
        Log::debug('Checking payment status');
        try {
            $checkoutRequestId = session()->get('mpesa_checkout_request_id');
            if (!$checkoutRequestId) {
                Log::warning('No pending transaction found in session');
                return response()->json([
                    'success' => false,
                    'message' => 'No pending transaction found'
                ]);
            }
            $response = $this->mpesa->checkTransactionStatus($checkoutRequestId);
            Log::debug('Transaction status received', ['status' => $response]);
            return response()->json([
                'success' => true,
                'status'  => $response
            ]);
        } catch (\Exception $e) {
            Log::error('Status Check Exception caught', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to check transaction status'
            ]);
        }
    }
}
