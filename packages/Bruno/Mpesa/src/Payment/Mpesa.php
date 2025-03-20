<?php

namespace Bruno\Mpesa\Payment;

use Webkul\Payment\Payment\Payment;
use Illuminate\Support\Facades\Storage;

class Mpesa extends Payment
{
    /**
     * Payment method code
     *
     * @var string
     */
    protected $code = 'mpesa';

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
} 