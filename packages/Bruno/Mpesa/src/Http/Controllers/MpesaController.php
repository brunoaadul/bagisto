<?php

namespace Bruno\Mpesa\Http\Controllers;

use Illuminate\Http\Request;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\InvoiceRepository;
use Bruno\Mpesa\lib\MpesaHelper;
use Illuminate\Support\Facades\Log;

class MpesaController extends Controller
{
    protected $orderRepository;
    protected $invoiceRepository;

    public function __construct(
        OrderRepository $orderRepository,
        InvoiceRepository $invoiceRepository
    ) {
        $this->orderRepository = $orderRepository;
        $this->invoiceRepository = $invoiceRepository;
    }

    public function initiateSTK(Request $request)
    {
        try {
            // If it's a GET request, show the form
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

            // If it's a POST request, process the payment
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
            $phone = '254' . substr($phone, 1);
            
            try {
                $mpesa = new MpesaHelper();
                $response = $mpesa->initiateSTKPush([
                    'phone' => $phone,
                    'amount' => $cart->grand_total,
                    'reference' => $cart->id,
                    'description' => 'Payment for Order #' . $cart->id
                ]);

                if ($response['ResponseCode'] === "0") {
                    // STK Push was successful, redirect to waiting page
                    return response()->json([
                        'success' => true,
                        'redirect_url' => route('mpesa.confirm', ['orderId' => $cart->id])
                    ]);
                } else {
                    throw new \Exception($response['ResponseDescription'] ?? 'Failed to initiate payment');
                }
            } catch (\Exception $e) {
                Log::error('Mpesa STK Push failed: ' . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to initiate payment: ' . $e->getMessage()
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Mpesa payment error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function checkStatus(Request $request, $orderId)
    {
        try {
            $checkoutRequestId = session()->get('mpesa_checkout_request_id');
            $sessionOrderId = session()->get('mpesa_order_id');

            if (!$checkoutRequestId || $sessionOrderId != $orderId) {
                throw new \Exception('Invalid payment session');
            }

            $mpesa = new MpesaHelper();
            $status = $mpesa->queryTransactionStatus($checkoutRequestId);

            if ($status['ResultCode'] === '0') {
                session()->forget(['mpesa_checkout_request_id', 'mpesa_order_id']);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Payment successful',
                    'redirect_url' => route('shop.checkout.success')
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $status['ResultDesc'] ?? 'Payment pending'
            ]);

        } catch (\Exception $e) {
            Log::error("Payment status check failed: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to check payment status'
            ], 422);
        }
    }

    public function callback(Request $request)
    {
        try {
            Log::info("M-Pesa callback received: " . json_encode($request->all()));

            $body = $request->all();
            
            if (!isset($body['Body']['stkCallback'])) {
                throw new \Exception('Invalid callback data');
            }

            $callback = $body['Body']['stkCallback'];
            $resultCode = $callback['ResultCode'];
            $checkoutRequestId = $callback['CheckoutRequestID'];

            if ($resultCode === 0) {
                $orderId = session()->get('mpesa_order_id');
                
                if ($orderId) {
                    $cart = Cart::getCart();
                    if ($cart && $cart->id == $orderId) {
                        Cart::deActivateCart();
                    }
                }
            }

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error("M-Pesa callback processing failed: " . $e->getMessage());
            return response()->json(['success' => false], 422);
        }
    }
}