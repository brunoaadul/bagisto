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
    private $certificate_path;

    public function __construct()
    {
        // Log the current configuration for debugging
        Log::info('M-Pesa Config:', [
            'all_config' => Config::get('sales.payment_methods.mpesa'),
            'direct_core_config' => Config::get('core')
        ]);

        // Determine environment: if sandbox config exists and is truthy, use sandbox; otherwise live.
        $sandbox = $this->getConfig('sandbox');
        $this->env = ($sandbox !== null && $sandbox) ? 'sandbox' : 'live';

        // Retrieve required configuration values from admin config or .env
        $this->shortcode = $this->getConfig('BusinessShortCode') ?: env('BusinessShortCode');
        $this->consumer_key = $this->getConfig('consumer_key') ?: env('consumer_key');
        $this->consumer_secret = $this->getConfig('consumer_secret') ?: env('consumer_secret');
        $this->passkey = $this->getConfig('passkey') ?: env('PassKey');

        if (!$this->shortcode) {
            throw new \Exception('Missing required configuration: BusinessShortCode');
        }
        if (!$this->consumer_key) {
            throw new \Exception('Missing required configuration: consumer_key');
        }
        if (!$this->consumer_secret) {
            throw new \Exception('Missing required configuration: consumer_secret');
        }
        if (!$this->passkey) {
            throw new \Exception('Missing required configuration: passkey / PassKey');
        }

        // Set certificate path based on environment
        $this->certificate_path = __DIR__ . '/../certificates/' . 
            ($this->env === 'sandbox' ? 'SandboxCertificate.cer' : 'ProductionCertificate.cer');

        $this->security_credential = $this->generateSecurityCredential();
    }

    /**
     * Retrieve a configuration value from various possible config locations.
     */
    private function getConfig($key)
    {
        $paths = [
            "sales.payment_methods.mpesa.{$key}",
            "payment_methods.mpesa.{$key}",
            "mpesa.{$key}"
        ];

        foreach ($paths as $path) {
            $value = core()->getConfigData($path);
            if (!empty($value)) {
                Log::info("Found config using core()->getConfigData for {$path}");
                return $value;
            }

            $value = Config::get($path);
            if (!empty($value)) {
                Log::info("Found config using Config::get for {$path}");
                return $value;
            }
        }
        return null;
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

            $initiator_password = $this->getConfig('InitiatorPassword')
                                ?: $this->getConfig('initiator_password')
                                ?: env('initiator_password');

            if (!$initiator_password) {
                throw new \Exception('Missing required configuration: initiator_password');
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

        // When in sandbox mode, disable SSL verification to bypass self-signed certificate issues.
        $httpClient = Http::withBasicAuth($this->consumer_key, $this->consumer_secret);
        if ($this->env === 'sandbox') {
            $httpClient = $httpClient->withoutVerifying();
        }

        $response = $httpClient->get($this->getBaseUrl() . '/oauth/v1/generate?grant_type=client_credentials');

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

        $httpClient = Http::withToken($this->getAccessToken());
        if ($this->env === 'sandbox') {
            $httpClient = $httpClient->withoutVerifying();
        }

        $response = $httpClient->post($this->getBaseUrl() . '/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $this->shortcode,
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'TransactionType'   => 'CustomerPayBillOnline',
            'Amount'            => $amount,
            'PartyA'            => $phone,
            'PartyB'            => $this->shortcode,
            'PhoneNumber'       => $phone,
            'CallBackURL'       => $callbackUrl,
            'AccountReference'  => $reference,
            'TransactionDesc'   => $description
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

        $httpClient = Http::withToken($this->getAccessToken());
        if ($this->env === 'sandbox') {
            $httpClient = $httpClient->withoutVerifying();
        }

        $response = $httpClient->post($this->getBaseUrl() . '/mpesa/stkpushquery/v1/query', [
            'BusinessShortCode' => $this->shortcode,
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId
        ]);

        if (!$response->successful()) {
            Log::error('Transaction status check failed', ['response' => $response->json()]);
            throw new \Exception('Failed to check transaction status');
        }

        return $response->json();
    }
}
