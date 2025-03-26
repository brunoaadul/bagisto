<?php

namespace Bruno\Mpesa\Helpers;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class MpesaHelper
{
    protected $client;
    protected $config;
    protected $accessToken;

    public function __construct()
    {
        $this->config = Config::get('payment_methods.mpesa');
        $this->client = new Client([
            'base_uri' => $this->config['sandbox'] ? 
                'https://sandbox.safaricom.co.ke/' : 
                'https://api.safaricom.co.ke/',
            'verify' => false
        ]);
    }

    /**
     * Set HTTP client (for testing)
     */
    public function setClient(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Get M-Pesa access token
     */
    public function getAccessToken()
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        try {
            $credentials = base64_encode($this->config['consumer_key'] . ':' . $this->config['consumer_secret']);
            
            $response = $this->client->request('GET', 'oauth/v1/generate?grant_type=client_credentials', [
                'headers' => [
                    'Authorization' => 'Basic ' . $credentials
                ]
            ]);

            $result = json_decode($response->getBody()->getContents());
            
            if (!isset($result->access_token)) {
                throw new \Exception('Invalid response from M-Pesa API');
            }

            $this->accessToken = $result->access_token;
            return $this->accessToken;

        } catch (\Exception $e) {
            Log::error('M-Pesa access token error: ' . $e->getMessage());
            throw new \Exception('Could not get access token from M-Pesa API');
        }
    }

    /**
     * Initiate STK Push
     */
    public function initiateSTKPush($data)
    {
        try {
            $time = date('YmdHis');
            $shortcode = $this->config['shortcode'];
            $passkey = $this->config['passkey'];
            $password = base64_encode($shortcode . $passkey . $time);

            // Validate required data
            foreach (['phone', 'amount', 'reference', 'description'] as $field) {
                if (empty($data[$field])) {
                    throw new \Exception("Missing required field: {$field}");
                }
            }

            // Validate phone number format
            if (!preg_match('/^254[17][0-9]{8}$/', $data['phone'])) {
                throw new \Exception('Invalid phone number format');
            }

            $response = $this->client->request('POST', 'mpesa/stkpush/v1/processrequest', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->getAccessToken(),
                    'Content-Type' => 'application/json'
                ],
                'json' => [
                    'BusinessShortCode' => $shortcode,
                    'Password' => $password,
                    'Timestamp' => $time,
                    'TransactionType' => 'CustomerPayBillOnline',
                    'Amount' => ceil($data['amount']),
                    'PartyA' => $data['phone'],
                    'PartyB' => $shortcode,
                    'PhoneNumber' => $data['phone'],
                    'CallBackURL' => route('mpesa.callback'),
                    'AccountReference' => $data['reference'],
                    'TransactionDesc' => $data['description']
                ]
            ]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (isset($result['ResponseCode']) && $result['ResponseCode'] === '0') {
                Log::info('M-Pesa STK push successful', [
                    'checkout_request_id' => $result['CheckoutRequestID'],
                    'merchant_request_id' => $result['MerchantRequestID']
                ]);

                return [
                    'success' => true,
                    'message' => 'STK push initiated successfully',
                    'data' => $result
                ];
            }

            Log::error('M-Pesa STK push failed', $result);
            return [
                'success' => false,
                'message' => $result['errorMessage'] ?? $result['ResponseDescription'] ?? 'Failed to initiate STK push'
            ];

        } catch (\Exception $e) {
            Log::error('M-Pesa STK push error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to initiate payment: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Validate M-Pesa callback
     */
    public function validateCallback($data)
    {
        try {
            Log::info('M-Pesa callback received', $data);

            if (!isset($data['Body']['stkCallback'])) {
                throw new \Exception('Invalid callback data structure');
            }

            $callbackData = $data['Body']['stkCallback'];

            if (!isset($callbackData['ResultCode'])) {
                throw new \Exception('Missing ResultCode in callback data');
            }

            if ($callbackData['ResultCode'] !== 0) {
                return [
                    'success' => false,
                    'message' => $callbackData['ResultDesc'],
                    'status' => 'FAILED'
                ];
            }

            if (!isset($callbackData['CallbackMetadata']['Item'])) {
                throw new \Exception('Missing callback metadata');
            }

            $items = collect($callbackData['CallbackMetadata']['Item']);
            
            $requiredFields = [
                'Amount' => 'amount',
                'MpesaReceiptNumber' => 'receipt',
                'PhoneNumber' => 'phone'
            ];

            $result = [
                'success' => true,
                'status' => 'COMPLETED',
                'reference' => $callbackData['CheckoutRequestID']
            ];

            foreach ($requiredFields as $mpesaField => $localField) {
                $item = $items->firstWhere('Name', $mpesaField);
                if (!$item || !isset($item['Value'])) {
                    throw new \Exception("Missing {$mpesaField} in callback metadata");
                }
                $result[$localField] = $item['Value'];
            }

            Log::info('M-Pesa callback validated successfully', $result);
            return $result;

        } catch (\Exception $e) {
            Log::error('M-Pesa callback validation error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to validate callback: ' . $e->getMessage(),
                'status' => 'FAILED'
            ];
        }
    }

    /**
     * Query STK Push status
     */
    public function querySTKStatus($checkoutRequestId)
    {
        try {
            if (empty($checkoutRequestId)) {
                throw new \Exception('Checkout request ID is required');
            }

            $time = date('YmdHis');
            $shortcode = $this->config['shortcode'];
            $passkey = $this->config['passkey'];
            $password = base64_encode($shortcode . $passkey . $time);

            $response = $this->client->request('POST', 'mpesa/stkpushquery/v1/query', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->getAccessToken(),
                    'Content-Type' => 'application/json'
                ],
                'json' => [
                    'BusinessShortCode' => $shortcode,
                    'Password' => $password,
                    'Timestamp' => $time,
                    'CheckoutRequestID' => $checkoutRequestId
                ]
            ]);

            $result = json_decode($response->getBody()->getContents(), true);

            Log::info('M-Pesa status query response', $result);

            if (isset($result['ResultCode'])) {
                if ($result['ResultCode'] === '0') {
                    return [
                        'success' => true,
                        'status' => 'COMPLETED'
                    ];
                }

                return [
                    'success' => false,
                    'status' => 'FAILED',
                    'message' => $result['ResultDesc']
                ];
            }

            return [
                'success' => false,
                'status' => 'PENDING'
            ];

        } catch (\Exception $e) {
            Log::error('M-Pesa query status error: ' . $e->getMessage());
            return [
                'success' => false,
                'status' => 'ERROR',
                'message' => 'Failed to query status: ' . $e->getMessage()
            ];
        }
    }
}
