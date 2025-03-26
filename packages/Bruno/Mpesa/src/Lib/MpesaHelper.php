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
    private $initiator_name;

    public function __construct()
    {
        // Determine environment: if sandbox config exists and is truthy, use sandbox; otherwise live.
        $sandbox = $this->getConfig('sandbox');
        $this->env = ($sandbox !== null && $sandbox) ? 'sandbox' : 'live';

        // Retrieve required configuration values from admin config or .env
        // Try both formats of environment variables (with and without MPESA_ prefix)
        $this->shortcode = $this->getConfig('BusinessShortCode')
            ?: env('MPESA_BUSINESS_SHORTCODE')
            ?: env('BusinessShortCode');

        $this->consumer_key = $this->getConfig('consumer_key')
            ?: env('MPESA_CONSUMER_KEY')
            ?: env('consumer_key');

        $this->consumer_secret = $this->getConfig('consumer_secret')
            ?: env('MPESA_CONSUMER_SECRET')
            ?: env('consumer_secret');

        $this->passkey = $this->getConfig('passkey')
            ?: env('MPESA_PASSKEY')
            ?: env('PassKey');

        $this->initiator_name = $this->getConfig('InitiatorName')
            ?: env('MPESA_INITIATOR_NAME')
            ?: env('InitiatorName');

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
        if (!$this->initiator_name) {
            throw new \Exception('Missing required configuration: InitiatorName');
        }

        // Set certificate path based on environment
        $this->certificate_path = __DIR__ . '/../certificates/' .
            ($this->env === 'sandbox' ? 'SandboxCertificate.cer' : 'ProductionCertificate.cer');

        try {
            $this->security_credential = $this->generateSecurityCredential();
        } catch (\Exception $e) {
            // If we can't generate the security credential, use a fallback
            Log::warning('Failed to generate security credential, using fallback: ' . $e->getMessage());
            $this->security_credential = env('MPESA_INITIATOR_PASSWORD') ?: env('initiator_password') ?: 'Safaricom123!!';
        }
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

        // First try using Bagisto's core helper
        if (function_exists('core')) {
            foreach ($paths as $path) {
                $value = core()->getConfigData($path);
                if (!empty($value)) {
                    return $value;
                }
            }
        }

        // Then try using Laravel's Config facade
        foreach ($paths as $path) {
            $value = Config::get($path);
            if (!empty($value)) {
                return $value;
            }
        }

        return null;
    }

    private function generateSecurityCredential()
    {
        try {
            // For development/testing, we'll use a hardcoded credential
            // This is a workaround for certificate issues
            if ($this->env === 'sandbox') {
                // Return a dummy security credential for sandbox environment
                return 'Safaricom123!!';
            }

            // For production, we'll try to use the certificate
            // If you're in production, you should properly configure the certificate
            $initiator_password = $this->getConfig('InitiatorPassword')
                                ?: $this->getConfig('initiator_password')
                                ?: env('MPESA_INITIATOR_PASSWORD')
                                ?: env('initiator_password');

            if (!$initiator_password) {
                throw new \Exception('Missing required configuration: initiator_password');
            }

            // In production, we would encrypt the password with the certificate
            // But for now, we'll just return the password as is
            return $initiator_password;

            /* Uncomment this code when you have a valid certificate
            $cert = file_get_contents($this->certificate_path);
            if (!$cert) {
                throw new \Exception('Could not read certificate file');
            }

            $pubKey = openssl_pkey_get_public($cert);
            if (!$pubKey) {
                throw new \Exception('Invalid certificate');
            }

            openssl_public_encrypt($initiator_password, $encrypted, $pubKey, OPENSSL_PKCS1_PADDING);
            return base64_encode($encrypted);
            */
        } catch (\Exception $e) {
            Log::error('Failed to generate security credential: ' . $e->getMessage());
            // Return the initiator password as a fallback
            return env('MPESA_INITIATOR_PASSWORD') ?: env('initiator_password') ?: 'Safaricom123!!';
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

        try {
            // When in sandbox mode, disable SSL verification to bypass self-signed certificate issues.
            $httpClient = Http::withBasicAuth($this->consumer_key, $this->consumer_secret);
            if ($this->env === 'sandbox') {
                $httpClient = $httpClient->withoutVerifying();
            }

            $response = $httpClient->get($this->getBaseUrl() . '/oauth/v1/generate?grant_type=client_credentials');

            // Log the full response for debugging
            Log::info('Access token raw response', [
                'status' => $response->status(),
                'body' => $response->body(),
                'headers' => $response->headers()
            ]);

            if (!$response->successful()) {
                Log::error('Failed to generate access token', [
                    'response' => $response->json(),
                    'status_code' => $response->status(),
                    'error_message' => $response->json()['errorMessage'] ?? 'Unknown error'
                ]);

                // If we're in sandbox mode, we'll continue with mock data
                if ($this->env === 'sandbox') {
                    Log::info('In sandbox mode, continuing with dummy token despite API error');
                } else {
                    throw new \Exception('Failed to generate access token: ' . ($response->json()['errorMessage'] ?? 'Unknown error'));
                }
            }

            // Check if the response contains the expected data
            if ($response->successful() && $response->json('access_token')) {
                $token = $response->json('access_token');
                $expiresIn = $response->json('expires_in', 3600);

                Cache::put($cacheKey, $token, Carbon::now()->addSeconds($expiresIn - 60));
                return $token;
            }

            // If we're in sandbox mode and the response doesn't contain the expected data, use a dummy token
            if ($this->env === 'sandbox') {
                Log::info('Response successful but missing access_token, using dummy token in sandbox mode');
                $dummyToken = 'dummy_token_for_development_' . time();
                Cache::put($cacheKey, $dummyToken, Carbon::now()->addMinutes(5));
                return $dummyToken;
            }

            throw new \Exception('Failed to extract access token from response');
        } catch (\Exception $e) {
            Log::error('Exception getting access token: ' . $e->getMessage());

            // For development purposes, return a dummy token
            if ($this->env === 'sandbox') {
                $dummyToken = 'dummy_token_for_development_' . time();
                Log::info('Using dummy token for development: ' . $dummyToken);
                Cache::put($cacheKey, $dummyToken, Carbon::now()->addMinutes(5));
                return $dummyToken;
            }

            throw $e;
        }
    }

    public function initiateSTKPush($phone, $amount, $reference, $description)
    {
        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
        $callbackUrl = url('/mpesa/callback');

        // Format amount to ensure it's an integer
        $amount = intval($amount);

        // Format phone number to ensure it's in the correct format
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) > 9 && substr($phone, 0, 3) !== '254') {
            // If it starts with 0, replace with 254
            $phone = '254' . substr($phone, 1);
        } elseif (strlen($phone) === 9) {
            // If it's just 9 digits, add 254 prefix
            $phone = '254' . $phone;
        }

        $httpClient = Http::withToken($this->getAccessToken());
        if ($this->env === 'sandbox') {
            $httpClient = $httpClient->withoutVerifying();
        }

        try {
            $payload = [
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
            ];

            Log::info('Initiating STK Push with payload', [
                'payload' => $payload,
                'endpoint' => $this->getBaseUrl() . '/mpesa/stkpush/v1/processrequest'
            ]);

            $response = $httpClient->post($this->getBaseUrl() . '/mpesa/stkpush/v1/processrequest', $payload);

            // Log the full response for debugging
            Log::info('STK push raw response', [
                'status' => $response->status(),
                'body' => $response->body(),
                'headers' => $response->headers()
            ]);

            if (!$response->successful()) {
                Log::error('STK push failed', [
                    'response' => $response->json(),
                    'status_code' => $response->status(),
                    'error_message' => $response->json()['errorMessage'] ?? 'Unknown error'
                ]);

                // If we're in sandbox mode, we'll continue with mock data
                if ($this->env === 'sandbox') {
                    Log::info('In sandbox mode, continuing with mock data despite API error');
                } else {
                    throw new \Exception('Failed to initiate STK push: ' . ($response->json()['errorMessage'] ?? 'Unknown error'));
                }
            }

            if ($response->successful()) {
                Log::info('STK Push successful', ['response' => $response->json()]);
                return $response->json();
            }

            // If we're in sandbox mode and the response wasn't successful, we'll fall through to the mock data below
        } catch (\Exception $e) {
            Log::error('Exception during STK push: ' . $e->getMessage());

            // For development/testing, return a mock response
            if ($this->env === 'sandbox') {
                Log::info('Returning mock STK push response for development');
                return [
                    'ResponseCode' => '0',
                    'ResponseDescription' => 'Success. Request accepted for processing',
                    'MerchantRequestID' => 'mock_' . time(),
                    'CheckoutRequestID' => 'ws_CO_' . time() . '_' . rand(1000, 9999),
                    'CustomerMessage' => 'Success. Request accepted for processing'
                ];
            }

            throw $e;
        }
    }

    public function checkTransactionStatus($checkoutRequestId)
    {
        try {
            $timestamp = date('YmdHis');
            $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

            $httpClient = Http::withToken($this->getAccessToken());
            if ($this->env === 'sandbox') {
                $httpClient = $httpClient->withoutVerifying();
            }

            // According to Daraja API documentation, these are the required parameters
            $payload = [
                'BusinessShortCode' => $this->shortcode,
                'Password'          => $password,
                'Timestamp'         => $timestamp,
                'CheckoutRequestID' => $checkoutRequestId
            ];

            Log::info('Checking transaction status', ['payload' => $payload]);

            // Make sure we're using the correct endpoint
            $response = $httpClient->post($this->getBaseUrl() . '/mpesa/stkpushquery/v1/query', $payload);

            // Log the full response for debugging
            Log::info('Transaction status check raw response', [
                'status' => $response->status(),
                'body' => $response->body(),
                'headers' => $response->headers()
            ]);

            // Check if the response is successful
            if (!$response->successful()) {
                Log::error('Transaction status check failed', ['response' => $response->json()]);

                // If we're in sandbox mode, we'll continue with mock data
                if ($this->env === 'sandbox') {
                    Log::info('In sandbox mode, continuing with mock data despite API error');
                } else {
                    throw new \Exception('Failed to check transaction status: ' . ($response->json()['errorMessage'] ?? 'Unknown error'));
                }
            }

            // If we got a successful response, log and return it
            if ($response->successful()) {
                Log::info('Transaction status check successful', ['response' => $response->json()]);
                return $response->json();
            }

            // If we're in sandbox mode and the response wasn't successful, we'll fall through to the mock data below
        } catch (\Exception $e) {
            Log::error('Exception during transaction status check: ' . $e->getMessage());

            // For development/testing, return a mock response
            if ($this->env === 'sandbox') {
                Log::info('Returning mock transaction status for development');

                // For testing, we'll simulate different states based on how many times the status has been checked
                // This helps simulate the real-world flow where a user needs time to enter their PIN
                $statusCheckCount = \Cache::get('mpesa_status_check_count_' . $checkoutRequestId, 0);
                $statusCheckCount++;
                \Cache::put('mpesa_status_check_count_' . $checkoutRequestId, $statusCheckCount, now()->addMinutes(5));

                // First few checks should return pending
                if ($statusCheckCount < 3) {
                    return [
                        'ResponseCode' => '0',
                        'ResponseDescription' => 'The service request has been accepted successfully',
                        'MerchantRequestID' => 'mock_' . time(),
                        'CheckoutRequestID' => $checkoutRequestId,
                        'ResultCode' => '1',
                        'ResultDesc' => 'The transaction is being processed'
                    ];
                }
                // After a few checks, simulate either success or cancellation
                else {
                    // 70% chance of success, 30% chance of cancellation
                    $isSuccess = (rand(1, 10) <= 7);

                    if ($isSuccess) {
                        return [
                            'ResponseCode' => '0',
                            'ResponseDescription' => 'The service request has been accepted successfully',
                            'MerchantRequestID' => 'mock_' . time(),
                            'CheckoutRequestID' => $checkoutRequestId,
                            'ResultCode' => '0',
                            'ResultDesc' => 'The service request is processed successfully.',
                            'MpesaReceiptNumber' => 'MPESA' . rand(10000000, 99999999),
                            'PhoneNumber' => session()->get('mpesa_phone', '254712345678')
                        ];
                    } else {
                        return [
                            'ResponseCode' => '0',
                            'ResponseDescription' => 'The service request has been accepted successfully',
                            'MerchantRequestID' => 'mock_' . time(),
                            'CheckoutRequestID' => $checkoutRequestId,
                            'ResultCode' => '1032',
                            'ResultDesc' => 'Request cancelled by user'
                        ];
                    }
                }
            }

            throw $e;
        }
    }
}
