<?php

namespace Bruno\Mpesa\Http\Controllers;

use Illuminate\Http\Request;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Transformers\OrderResource;
use Bruno\Mpesa\lib\MpesaHelper;

class MpesaController extends Controller
{
    protected $orderRepository;
    protected $invoiceRepository;
    protected $mpesaHelper;

    public function __construct(
        OrderRepository $orderRepository,
        InvoiceRepository $invoiceRepository,
        MpesaHelper $mpesaHelper
    ) {
        $this->orderRepository = $orderRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->mpesaHelper = $mpesaHelper;
    }

    public function initiateSTK()
    {
        $cart = Cart::getCart();
        if (!$cart) {
            return redirect()->route('shop.checkout.cart.index')->with('error', 'Cart is empty');
        }

        $billingAddress = $cart->billing_address;
        $phone = $billingAddress->phone;
        
        // Format phone number to required format (254XXXXXXXXX)
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 1) == '0') {
            $phone = '254' . substr($phone, 1);
        }

        $shipping_rate = $cart->selected_shipping_rate ? $cart->selected_shipping_rate->price : 0;
        $discount_amount = $cart->discount_amount;
        $total_amount = ($cart->sub_total + $cart->tax_total + $shipping_rate) - $discount_amount;

        $orderId = $cart->id . '_' . now()->format('YmdHis');
        session()->put('mpesa_order_id', $orderId);

        $callbackUrl = route('mpesa.callback');
        
        $response = $this->mpesaHelper->initiateSTKPush(
            $phone,
            $total_amount,
            $orderId,
            $callbackUrl
        );

        if (isset($response->ResponseCode) && $response->ResponseCode == '0') {
            // STK Push initiated successfully
            session()->put('mpesa_checkout_request_id', $response->CheckoutRequestID);
            
            return view('mpesa::stk-waiting', [
                'orderId' => $orderId,
                'confirmUrl' => route('mpesa.confirm', ['orderId' => $orderId])
            ]);
        }

        return redirect()->route('shop.checkout.cart.index')
            ->with('error', 'Failed to initiate Mpesa payment. Please try again.');
    }

    public function handleCallback(Request $request)
    {
        $callback = $request->all();
        \Log::info('Mpesa Callback', $callback);

        if (isset($callback['Body']['stkCallback']['ResultCode']) 
            && $callback['Body']['stkCallback']['ResultCode'] == 0) {
            
            $orderId = $callback['Body']['stkCallback']['CallbackMetadata']['Item'][1]['Value'];
            session()->put('mpesa_payment_success_' . $orderId, true);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Success']);
    }

    public function confirmPayment($orderId)
    {
        if (session()->get('mpesa_payment_success_' . $orderId)) {
            $cart = Cart::getCart();
            
            $data = (new OrderResource($cart))->jsonSerialize();
            $order = $this->orderRepository->create($data);
            
            $this->orderRepository->update(['status' => 'processing'], $order->id);
            
            if ($order->canInvoice()) {
                $this->invoiceRepository->create($this->prepareInvoiceData($order));
            }
            
            Cart::deActivateCart();
            session()->flash('order_id', $order->id);
            
            return response()->json(['success' => true, 'redirect' => route('shop.checkout.onepage.success')]);
        }

        return response()->json(['success' => false]);
    }

    protected function prepareInvoiceData($order)
    {
        $invoiceData = ["order_id" => $order->id];

        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }

        return $invoiceData;
    }
} 