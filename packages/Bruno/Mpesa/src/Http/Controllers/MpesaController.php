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

    public function initiateSTK(Request $request)
    {
        try {
            if ($request->isMethod('get')) {
                $cart = Cart::getCart();
                
                if (!$cart) {
                    return redirect()->route('shop.checkout.cart.index')
                        ->with('error', 'Cart is empty');
                }

                return view('mpesa::mpesa-form', [
                    'cart' => $cart,
                    'billingAddress' => $cart->billing_address
                ]);
            }

            $cart = Cart::getCart();
            
            if (!$cart) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cart is empty'
                ]);
            }

            $phone = $request->input('mpesa_phone');
            
            if (!$phone) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phone number is required'
                ]);
            }

            // Format the phone number (remove leading 0 and add country code)
            $phone = preg_replace('/^0/', '254', $phone);
            if (!preg_match('/^254\d{9}$/', $phone)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid phone number format'
                ]);
            }

            try {
                $response = $this->mpesa->initiateSTKPush(
                    $phone,
                    $cart->grand_total,
                    $cart->id,
                    route('mpesa.callback')
                );

                Log::info('STK Push Response:', ['response' => $response]);

                if (isset($response['ResponseCode']) && $response['ResponseCode'] === "0") {
                    session()->put('mpesa_checkout_request_id', $response['CheckoutRequestID']);
                    session()->put('mpesa_order_id', $cart->id);

                    return response()->json([
                        'success' => true,
                        'message' => 'STK push sent successfully',
                        'checkout_request_id' => $response['CheckoutRequestID']
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'message' => $response['ResponseDescription'] ?? 'Failed to initiate payment'
                ]);

            } catch (\Exception $e) {
                Log::error('STK Push Error:', ['error' => $e->getMessage()]);
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to initiate payment: ' . $e->getMessage()
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Payment Error:', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing your payment'
            ]);
        }
    }

    public function callback(Request $request)
    {
        Log::info('Mpesa Callback received:', ['data' => $request->all()]);

        try {
            $callbackData = $request->all();
            
            if (!isset($callbackData['Body']['stkCallback'])) {
                throw new \Exception('Invalid callback data structure');
            }

            $stkCallback = $callbackData['Body']['stkCallback'];
            $resultCode = $stkCallback['ResultCode'];
            $checkoutRequestId = $stkCallback['CheckoutRequestID'];
            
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

                if ($orderId = session()->get('mpesa_order_id')) {
                    $order = $this->orderRepository->create(Cart::prepareDataForOrder());
                    
                    $this->orderRepository->update([
                        'status' => 'processing',
                        'mpesa_receipt' => $mpesaReceiptNumber,
                        'mpesa_phone' => $phoneNumber,
                        'transaction_date' => $transactionDate
                    ], $order->id);

                    if ($order->canInvoice()) {
                        $this->invoiceRepository->create($this->prepareInvoiceData($order));
                    }

                    Cart::deActivateCart();

                    session()->flash('order', $order);
                    
                    return response()->json([
                        'success' => true,
                        'message' => 'Payment completed successfully',
                        'redirect_url' => route('shop.checkout.success')
                    ]);
                }
            }

            return response()->json([
                'success' => false,
                'message' => $stkCallback['ResultDesc'] ?? 'Payment failed'
            ]);

        } catch (\Exception $e) {
            Log::error('Callback Error:', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to process payment callback'
            ]);
        }
    }

    protected function prepareInvoiceData($order)
    {
        $invoiceData = ['order_id' => $order->id];

        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }

        return $invoiceData;
    }

    public function checkStatus(Request $request)
    {
        try {
            $checkoutRequestId = session()->get('mpesa_checkout_request_id');
            
            if (!$checkoutRequestId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No pending transaction found'
                ]);
            }

            $response = $this->mpesa->checkTransactionStatus($checkoutRequestId);
            
            return response()->json([
                'success' => true,
                'status' => $response
            ]);

        } catch (\Exception $e) {
            Log::error('Status Check Error:', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to check transaction status'
            ]);
        }
    }
}