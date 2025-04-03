<?php

namespace Brunoadul\AgentAI\Services;

use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;
use Brunoadul\AgentAI\Exceptions\ResponseGenerationException;

class ResponseGenerator
{
    /**
     * Generate a response based on the intent and result.
     */
    public function generate(array $intent, array $result): string
    {
        if (config('agent_ai.log_requests')) {
            Log::info('AgentAI Response Generation Request', [
                'intent' => $intent,
                'result' => $result,
            ]);
        }

        try {
            // If there's an error in the result, generate an error response
            if (!($result['success'] ?? false)) {
                return $this->generateErrorResponse($intent, $result);
            }

            // Generate a success response based on the action
            $action = $intent['action'] ?? 'unknown';
            $response = $this->generateSuccessResponse($action, $intent, $result);

            if (config('agent_ai.log_requests')) {
                Log::info('AgentAI Response Generation Response', [
                    'response' => $response,
                ]);
            }

            return $response;
        } catch (\Exception $e) {
            Log::error('AgentAI Response Generation Error', [
                'intent' => $intent,
                'result' => $result,
                'error' => $e->getMessage(),
            ]);

            throw new ResponseGenerationException('Failed to generate response: ' . $e->getMessage());
        }
    }

    /**
     * Generate an error response.
     */
    protected function generateErrorResponse(array $intent, array $result): string
    {
        $action = $intent['action'] ?? 'unknown';
        $error = $result['error'] ?? 'An unknown error occurred';

        $errorMessages = [
            'place_order' => "I couldn't place your order because: {$error}. Please try again or contact customer support.",
            'cancel_order' => "I couldn't cancel your order because: {$error}. Please try again or contact customer support.",
            'track_order' => "I couldn't track your order because: {$error}. Please try again with a valid order number.",
            'view_orders' => "I couldn't retrieve your orders because: {$error}. Please try again later.",
            'search_products' => "I couldn't search for products because: {$error}. Please try a different search term.",
            'add_to_cart' => "I couldn't add the item to your cart because: {$error}. Please check if the product is available.",
            'view_cart' => "I couldn't retrieve your cart because: {$error}. Please try again later.",
            'update_cart' => "I couldn't update your cart because: {$error}. Please try again with valid quantities.",
            'clear_cart' => "I couldn't clear your cart because: {$error}. Please try again later.",
            'apply_coupon' => "I couldn't apply the coupon because: {$error}. Please check if the coupon code is valid.",
            'remove_coupon' => "I couldn't remove the coupon because: {$error}. Please try again later.",
            'update_profile' => "I couldn't update your profile because: {$error}. Please try again with valid information.",
            'view_profile' => "I couldn't retrieve your profile because: {$error}. Please try again later.",
        ];

        return $errorMessages[$action] ?? "I couldn't complete your request because: {$error}. Please try again or contact customer support.";
    }

    /**
     * Generate a success response based on the action.
     */
    protected function generateSuccessResponse(string $action, array $intent, array $result): string
    {
        $data = $result['data'] ?? [];

        // Use OpenAI to generate a natural language response
        $response = OpenAI::chat()->create([
            'model' => config('agent_ai.model'),
            'temperature' => 0.7,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $this->getSystemPrompt(),
                ],
                [
                    'role' => 'user',
                    'content' => json_encode([
                        'action' => $action,
                        'intent' => $intent,
                        'result' => $data,
                        'original_query' => $intent['original_query'] ?? '',
                    ]),
                ],
            ],
        ]);

        return $response->choices[0]->message->content;
    }

    /**
     * Get the system prompt for response generation.
     */
    protected function getSystemPrompt(): string
    {
        return <<<EOT
You are an AI assistant for an e-commerce platform. Your task is to generate natural, helpful responses to users based on the actions they've taken and the results of those actions.

I will provide you with:
1. The action that was performed
2. The original intent data
3. The result data
4. The original user query

Your response should be conversational, helpful, and appropriate for the action and result. Do not include JSON or technical details in your response, just natural language that a customer service representative might use.

For example:
- For a successful order placement: "Great! I've placed your order for [items]. Your order number is [order_number]. You'll receive a confirmation email shortly."
- For a successful order cancellation: "I've cancelled your order #[order_number]. You should receive a refund within 3-5 business days."
- For a successful product search: "I found [count] products matching '[search_term]'. Here are the top results: [list top 3-5 products with prices]"

Keep responses concise but complete, and always maintain a helpful, friendly tone.
EOT;
    }
}<?php

namespace Brunoadul\AgentAI\Services;

use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;
use Brunoadul\AgentAI\Exceptions\ResponseGenerationException;

class ResponseGenerator
{
    /**
     * Generate a response based on the intent and result.
     */
    public function generate(array $intent, array $result): string
    {
        if (config('agent_ai.log_requests')) {
            Log::info('AgentAI Response Generation Request', [
                'intent' => $intent,
                'result' => $result,
            ]);
        }

        try {
            // If there's an error in the result, generate an error response
            if (!($result['success'] ?? false)) {
                return $this->generateErrorResponse($intent, $result);
            }

            // Generate a success response based on the action
            $action = $intent['action'] ?? 'unknown';
            $response = $this->generateSuccessResponse($action, $intent, $result);

            if (config('agent_ai.log_requests')) {
                Log::info('AgentAI Response Generation Response', [
                    'response' => $response,
                ]);
            }

            return $response;
        } catch (\Exception $e) {
            Log::error('AgentAI Response Generation Error', [
                'intent' => $intent,
                'result' => $result,
                'error' => $e->getMessage(),
            ]);

            throw new ResponseGenerationException('Failed to generate response: ' . $e->getMessage());
        }
    }

    /**
     * Generate an error response.
     */
    protected function generateErrorResponse(array $intent, array $result): string
    {
        $action = $intent['action'] ?? 'unknown';
        $error = $result['error'] ?? 'An unknown error occurred';

        $errorMessages = [
            'place_order' => "I couldn't place your order because: {$error}. Please try again or contact customer support.",
            'cancel_order' => "I couldn't cancel your order because: {$error}. Please try again or contact customer support.",
            'track_order' => "I couldn't track your order because: {$error}. Please try again with a valid order number.",
            'view_orders' => "I couldn't retrieve your orders because: {$error}. Please try again later.",
            'search_products' => "I couldn't search for products because: {$error}. Please try a different search term.",
            'add_to_cart' => "I couldn't add the item to your cart because: {$error}. Please check if the product is available.",
            'view_cart' => "I couldn't retrieve your cart because: {$error}. Please try again later.",
            'update_cart' => "I couldn't update your cart because: {$error}. Please try again with valid quantities.",
            'clear_cart' => "I couldn't clear your cart because: {$error}. Please try again later.",
            'apply_coupon' => "I couldn't apply the coupon because: {$error}. Please check if the coupon code is valid.",
            'remove_coupon' => "I couldn't remove the coupon because: {$error}. Please try again later.",
            'update_profile' => "I couldn't update your profile because: {$error}. Please try again with valid information.",
            'view_profile' => "I couldn't retrieve your profile because: {$error}. Please try again later.",
        ];

        return $errorMessages[$action] ?? "I couldn't complete your request because: {$error}. Please try again or contact customer support.";
    }

    /**
     * Generate a success response based on the action.
     */
    protected function generateSuccessResponse(string $action, array $intent, array $result): string
    {
        $data = $result['data'] ?? [];

        // Use OpenAI to generate a natural language response
        $response = OpenAI::chat()->create([
            'model' => config('agent_ai.model'),
            'temperature' => 0.7,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $this->getSystemPrompt(),
                ],
                [
                    'role' => 'user',
                    'content' => json_encode([
                        'action' => $action,
                        'intent' => $intent,
                        'result' => $data,
                        'original_query' => $intent['original_query'] ?? '',
                    ]),
                ],
            ],
        ]);

        return $response->choices[0]->message->content;
    }

    /**
     * Get the system prompt for response generation.
     */
    protected function getSystemPrompt(): string
    {
        return <<<EOT
You are an AI assistant for an e-commerce platform. Your task is to generate natural, helpful responses to users based on the actions they've taken and the results of those actions.

I will provide you with:
1. The action that was performed
2. The original intent data
3. The result data
4. The original user query

Your response should be conversational, helpful, and appropriate for the action and result. Do not include JSON or technical details in your response, just natural language that a customer service representative might use.

For example:
- For a successful order placement: "Great! I've placed your order for [items]. Your order number is [order_number]. You'll receive a confirmation email shortly."
- For a successful order cancellation: "I've cancelled your order #[order_number]. You should receive a refund within 3-5 business days."
- For a successful product search: "I found [count] products matching '[search_term]'. Here are the top results: [list top 3-5 products with prices]"

Keep responses concise but complete, and always maintain a helpful, friendly tone.
EOT;
    }
}