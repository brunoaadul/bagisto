<?php

namespace Bruno\Mpesa\Lib;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;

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
        // Debug logging to see what's in the config
        Log::info('M-Pesa Config:', [
            'all_config' => Config::get('sales.payment_methods.mpesa'),
            'direct_core_config' => Config::get('core')
        ]);

        $this->env = $this->getConfig('sandbox', true) ? 'sandbox' : 'live';
        $this->shortcode = $this->getConfig('BusinessShortCode') ?? $this->getConfig('shortcode');
        $this->consumer_key = $this->getConfig('consumer_key');
        $this->consumer_secret = $this->getConfig('consumer_secret');
        $this->passkey = $this->getConfig('passkey');
        $this->certificate_path = __DIR__ . '/../certificates/' . 
            ($this->env === 'sandbox' ? 'SandboxCertificate.cer' : 'ProductionCertificate.cer');
        $this->security_credential = $this->generateSecurityCredential();
    }

    /**
     * Helper method to get config values from multiple potential locations
     */
    private function getConfig($key, $default = null)
    {
        $paths = [
            "sales.payment_methods.mpesa.{$key}",
            "payment_methods.mpesa.{$key}",
            "mpesa.{$key}"
        ];
        
        foreach ($paths as $path) {
            // Try core()->getConfigData first
            $value = core()->getConfigData($path);
            if (!empty($value)) {
                Log::info("Found config using core()->getConfigData for {$path}: " . substr($value, 0, 3) . '***');
                return $value;
            }
            
            // Then try Config facade
            $value = Config::get($path);
            if (!empty($value)) {
                Log::info("Found config using Config::get for {$path}: " . substr($value, 0, 3) . '***');
                return $value;
            }
        }
        
        Log::warning("Config value for {$key} not found, using default: " . $default);
        return $default;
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

            // Try various common naming patterns
            $initiator_password = $this->getConfig('InitiatorPassword') ?? $this->getConfig('initiator_password');
            
            // For debugging
            Log::info('Security credential check', [
                'initiator_password_exists' => !empty($initiator_password),
                'certificate_path' => $this->certificate_path,
                'certificate_exists' => file_exists($this->certificate_path)
            ]);

            if (!$initiator_password) {
                // Temporarily use a default value for testing
                // IMPORTANT: This should be replaced with actual configuration in production
                $initiator_password = "test1234";
                Log::warning('Using default initiator password - Update in admin settings!');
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

        $response = Http::withBasicAuth($this->consumer_key, $this->consumer_secret)
            ->get($this->getBaseUrl() . '/oauth/v1/generate?grant_type=client_credentials');

        if (!$response->successful()) {
            Log::error('Failed to generate access token', ['response' => $response->json()]);
            throw new \Exception('Failed to generate access token');
        }

        $token = $response->json('access_token');
        $expiresIn = $response->json('expires_in', 3600);

        Cache::put($cacheKey, $token, Carbon::now()->addSeconds($expiresIn - 60));

        return $token;
    }

    public function initiateSTKPush($phone, $amount, $reference, $description)
    {
        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
        $callbackUrl = url('/mpesa/callback');

        $response = Http::withToken($this->getAccessToken())
            ->post($this->getBaseUrl() . '/mpesa/stkpush/v1/processrequest', [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => $amount,
                'PartyA' => $phone,
                'PartyB' => $this->shortcode,
                'PhoneNumber' => $phone,
                'CallBackURL' => $callbackUrl,
                'AccountReference' => $reference,
                'TransactionDesc' => $description
            ]);

        if (!$response->successful()) {
            Log::error('STK push failed', ['response' => $response->json()]);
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