<?php

namespace Bruno\Mpesa\Lib;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;

class MpesaHelper
{
    private $security_credential;
    private $env;
    private $shortcode;
    private $consumer_key;
    private $consumer_secret;
    private $passkey;
    private $callback_url;
    private $certificate_path;

    public function __construct()
    {
        $this->env = core()->getConfigData('sales.payment_methods.mpesa.sandbox') ? 'sandbox' : 'live';
        $this->shortcode = core()->getConfigData('sales.payment_methods.mpesa.shortcode');
        $this->consumer_key = core()->getConfigData('sales.payment_methods.mpesa.consumer_key');
        $this->consumer_secret = core()->getConfigData('sales.payment_methods.mpesa.consumer_secret');
        $this->passkey = core()->getConfigData('sales.payment_methods.mpesa.passkey');
        $this->certificate_path = __DIR__ . '/../certificates/' . 
            ($this->env === 'sandbox' ? 'SandboxCertificate.cer' : 'ProductionCertificate.cer');
        $this->security_credential = $this->generateSecurityCredential();
    }

    private function generateSecurityCredential()
    {
        try {
            $cert = file_get_contents($this->certificate_path);
            if (!$cert) {
                throw new \Exception('Could not read certificate file');
            }

            $pubKey = openssl_pkey_get_public($cert);
            if (!$pubKey) {
                throw new \Exception('Invalid certificate');
            }

            $initiator_password = core()->getConfigData('sales.payment_methods.mpesa.initiator_password');
            if (!$initiator_password) {
                throw new \Exception('Initiator password not configured');
            }

            openssl_public_encrypt($initiator_password, $encrypted, $pubKey, OPENSSL_PKCS1_PADDING);
            return base64_encode($encrypted);

        } catch (\Exception $e) {
            Log::error('Failed to generate security credential: ' . $e->getMessage());
            throw $e;
        }
    }

    private function getBaseUrl()
    {
        return $this->env === 'sandbox' 
            ? 'https://sandbox.safaricom.co.ke' 
            : 'https://api.safaricom.co.ke';
    }

    private function getAccessToken()
    {
        $cacheKey = 'mpesa_access_token';
        
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $url = $this->getBaseUrl() . '/oauth/v1/generate?grant_type=client_credentials';
        
        $response = Http::withBasicAuth($this->consumer_key, $this->consumer_secret)
            ->get($url);

        if ($response->successful()) {
            $token = $response->json('access_token');
            Cache::put($cacheKey, $token, Carbon::now()->addMinutes(50));
            return $token;
        }

        Log::error('Failed to get Mpesa access token', ['response' => $response->json()]);
        throw new \Exception('Failed to get Mpesa access token');
    }

    public function initiateSTKPush($phone, $amount, $reference, $callback_url)
    {
        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
        
        $response = Http::withToken($this->getAccessToken())
            ->post($this->getBaseUrl() . '/mpesa/stkpush/v1/processrequest', [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => ceil($amount),
                'PartyA' => $phone,
                'PartyB' => $this->shortcode,
                'PhoneNumber' => $phone,
                'CallBackURL' => $callback_url,
                'AccountReference' => $reference,
                'TransactionDesc' => 'Payment for order ' . $reference
            ]);

        if (!$response->successful()) {
            Log::error('STK Push failed', ['response' => $response->json()]);
            throw new \Exception('Failed to initiate STK push');
        }

        return $response->json();
    }

    public function checkTransactionStatus($checkoutRequestId)
    {
        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

        $response = Http::withToken($this->getAccessToken())
            ->post($this->getBaseUrl() . '/mpesa/stkpushquery/v1/query', [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $checkoutRequestId
            ]);

        if (!$response->successful()) {
            Log::error('Transaction status check failed', ['response' => $response->json()]);
            throw new \Exception('Failed to check transaction status');
        }

        return $response->json();
    }
}