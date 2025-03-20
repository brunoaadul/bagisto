<?php

namespace Bruno\Mpesa\lib;

class MpesaHelper
{
    /**
     * @var string
     */
    protected $consumerKey;

    /**
     * @var string
     */
    protected $consumerSecret;

    /**
     * @var string
     */
    protected $passkey;

    /**
     * @var string
     */
    protected $shortcode;

    /**
     * @var bool
     */
    protected $sandbox;

    /**
     * Create a new helper instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->consumerKey = core()->getConfigData('sales.payment_methods.mpesa.consumer_key');
        $this->consumerSecret = core()->getConfigData('sales.payment_methods.mpesa.consumer_secret');
        $this->passkey = core()->getConfigData('sales.payment_methods.mpesa.passkey');
        $this->shortcode = core()->getConfigData('sales.payment_methods.mpesa.shortcode');
        $this->sandbox = (bool) core()->getConfigData('sales.payment_methods.mpesa.sandbox');

        if (empty($this->consumerKey) || empty($this->consumerSecret)) {
            \Log::error('Mpesa credentials not configured', [
                'consumer_key_exists' => !empty($this->consumerKey),
                'consumer_secret_exists' => !empty($this->consumerSecret)
            ]);
            throw new \Exception('Mpesa credentials not properly configured');
        }
    }

    /**
     * Get OAuth access token
     *
     * @return string
     */
    public function getAccessToken()
    {
        $url = $this->sandbox ?
            'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials' :
            'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

        $credentials = base64_encode($this->consumerKey . ':' . $this->consumerSecret);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        
        if ($response === false) {
            \Log::error('Mpesa API Error: ' . curl_error($ch));
            throw new \Exception('Failed to connect to Mpesa API: ' . curl_error($ch));
        }
        
        curl_close($ch);

        $result = json_decode($response);
        
        if (!$result || !isset($result->access_token)) {
            \Log::error('Invalid Mpesa API Response', ['response' => $response]);
            throw new \Exception('Invalid response from Mpesa API: ' . $response);
        }

        return $result->access_token;
    }

    /**
     * Initiate STK Push
     *
     * @param  string  $phone
     * @param  float  $amount
     * @param  string  $orderId
     * @param  string  $callbackUrl
     * @return object
     */
    public function initiateSTKPush($phone, $amount, $orderId, $callbackUrl)
    {
        $url = $this->sandbox ?
            'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest' :
            'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

        $curl_post_data = [
            'BusinessShortCode' => $this->shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => round($amount),
            'PartyA' => $phone,
            'PartyB' => $this->shortcode,
            'PhoneNumber' => $phone,
            'CallBackURL' => $callbackUrl,
            'AccountReference' => $orderId,
            'TransactionDesc' => 'Payment for order ' . $orderId
        ];

        $data_string = json_encode($curl_post_data);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->getAccessToken(),
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        
        if ($response === false) {
            \Log::error('Mpesa STK Push Error: ' . curl_error($ch));
            throw new \Exception('Failed to initiate STK Push: ' . curl_error($ch));
        }
        
        curl_close($ch);

        $result = json_decode($response);
        
        if (!$result) {
            \Log::error('Invalid STK Push Response', ['response' => $response]);
            throw new \Exception('Invalid response from STK Push: ' . $response);
        }

        return $result;
    }
}