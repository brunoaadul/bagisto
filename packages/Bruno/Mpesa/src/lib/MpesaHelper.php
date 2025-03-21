<?php

namespace Bruno\Mpesa\lib;

use Illuminate\Support\Facades\Log;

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
        $this->sandbox = core()->getConfigData('sales.payment_methods.mpesa.sandbox') === "1";

        if (!$this->consumerKey || !$this->consumerSecret || !$this->passkey || !$this->shortcode) {
            Log::error('Mpesa credentials missing:', [
                'consumer_key' => $this->consumerKey ? 'Set' : 'Not Set',
                'consumer_secret' => $this->consumerSecret ? 'Set' : 'Not Set',
                'passkey' => $this->passkey ? 'Set' : 'Not Set',
                'shortcode' => $this->shortcode ? 'Set' : 'Not Set',
                'sandbox' => $this->sandbox
            ]);
            throw new \Exception('Mpesa credentials not properly configured. Please check your admin settings.');
        }
    }

    public function getAccessToken()
    {
        try {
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
                throw new \Exception('Curl error: ' . curl_error($ch));
            }
            
            curl_close($ch);

            $result = json_decode($response);
            
            if (!isset($result->access_token)) {
                Log::error('Failed to get access token:', ['response' => $response]);
                throw new \Exception('Failed to get access token from Mpesa API');
            }

            return $result->access_token;
        } catch (\Exception $e) {
            Log::error('Error getting access token: ' . $e->getMessage());
            throw $e;
        }
    }

    public function initiateSTKPush($phone, $amount, $orderId, $callbackUrl)
    {
        try {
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

            Log::info('STK Push Request:', ['data' => $curl_post_data]);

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
                throw new \Exception('Curl error: ' . curl_error($ch));
            }
            
            curl_close($ch);

            $result = json_decode($response);
            
            if (!$result) {
                Log::error('Invalid JSON response from Mpesa:', ['response' => $response]);
                throw new \Exception('Invalid response from Mpesa API');
            }

            Log::info('STK Push Response:', ['response' => $response]);
            
            return $result;
        } catch (\Exception $e) {
            Log::error('Error initiating STK Push: ' . $e->getMessage());
            throw $e;
        }
    }
} 