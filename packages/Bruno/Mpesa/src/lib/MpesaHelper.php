<?php

namespace Bruno\Mpesa\lib;

class MpesaHelper
{
    protected $consumerKey;
    protected $consumerSecret;
    protected $passkey;
    protected $shortcode;
    protected $sandbox;
    
    public function __construct()
    {
        $this->consumerKey = core()->getConfigData('sales.payment_methods.mpesa.consumer_key');
        $this->consumerSecret = core()->getConfigData('sales.payment_methods.mpesa.consumer_secret');
        $this->passkey = core()->getConfigData('sales.payment_methods.mpesa.passkey');
        $this->shortcode = core()->getConfigData('sales.payment_methods.mpesa.shortcode');
        $this->sandbox = core()->getConfigData('sales.payment_methods.mpesa.sandbox');
    }

    public function getAccessToken()
    {
        $url = $this->sandbox ? 
            'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials' :
            'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

        $credentials = base64_encode($this->consumerKey . ':' . $this->consumerSecret);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response);
        return $result->access_token;
    }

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
        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response);
    }
} 