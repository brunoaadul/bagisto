<?php

namespace Bruno\Mpesa\Payment;

use Webkul\Payment\Payment\Payment;
use Illuminate\Support\Facades\Storage;
use Webkul\Checkout\Facades\Cart;

class Mpesa extends Payment
{
    /**
     * Payment method code
     *
     * @var string
     */
    protected $code = 'mpesa';

    /**
     * Get redirect url
     *
     * @return string
     */
    public function getRedirectUrl()
    {
        return route('mpesa.process');
    }

    /**
     * Get payment method image
     *
     * @return string
     */
    public function getImage()
    {
        $url = $this->getConfigData('image');
        return $url ? Storage::url($url) : '';
    }

    /**
     * Returns payment method additional information
     *
     * @return array
     */
    public function getAdditionalDetails()
    {
        if (! $cart = Cart::getCart()) {
            return [];
        }

        return [
            'title' => 'Mpesa Payment',
            'description' => 'Pay using Mpesa',
            'cart' => Cart::getCart(),
            'billingAddress' => Cart::getCart()->billing_address,
        ];
    }

    /**
     * Returns payment method view
     *
     * @return string
     */
    public function getPaymentView()
    {
        return 'mpesa::mpesa-form';
    }

    /**
     * Returns payment method view component
     *
     * @return string
     */
    public function getComponent()
    {
        return 'mpesa-payment';
    }
}