<?php

namespace Brunoadul\AgentAI\Services;

use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;
use Brunoadul\AgentAI\Exceptions\IntentRecognitionException;

class IntentRecognizer
{
    /**
     * Recognize the intent from the user prompt.
     */
    public function recognize(string $prompt): array
    {
        if (config('agent_ai.log_requests')) {
            Log::info('AgentAI Intent Recognition Request', ['prompt' => $prompt]);
        }

        try {
            $result = OpenAI::chat()->create([
                'model' => config('agent_ai.model'),
                'temperature' => 0.2, // Lower temperature for more deterministic results
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->getSystemPrompt(),
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
                'response_format' => ['type' => 'json_object'],
            ]);

            $content = $result->choices[0]->message->content;
            $intent = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new IntentRecognitionException('Failed to parse intent JSON: ' . json_last_error_msg());
            }

            if (config('agent_ai.log_requests')) {
                Log::info('AgentAI Intent Recognition Response', ['intent' => $intent]);
            }

            return $intent;
        } catch (\Exception $e) {
            Log::error('AgentAI Intent Recognition Error', [
                'prompt' => $prompt,
                'error' => $e->getMessage(),
            ]);

            throw new IntentRecognitionException('Failed to recognize intent: ' . $e->getMessage());
        }
    }

    /**
     * Get the system prompt for intent recognition.
     */
    protected function getSystemPrompt(): string
    {
        return <<<EOT
You are an AI assistant for an e-commerce platform. Your task is to analyze user requests and extract the intent and parameters.
Respond with a JSON object containing the following fields:
- "action": The primary action the user wants to perform (e.g., place_order, cancel_order, track_order, view_orders, search_products, add_to_cart, etc.)
- "parameters": An object containing any relevant parameters for the action
- "confidence": A number between 0 and 1 indicating your confidence in the intent recognition
- "requires_confirmation": Boolean indicating if this action should require user confirmation before execution
- "original_query": The original user query

Here are the possible actions:
- place_order: Place a new order
- cancel_order: Cancel an existing order
- track_order: Track the status of an order
- view_orders: View order history
- view_products: View product details
- search_products: Search for products
- add_to_cart: Add products to cart
- view_cart: View current cart
- update_cart: Update quantities in cart
- clear_cart: Remove all items from cart
- apply_coupon: Apply a coupon code
- remove_coupon: Remove an applied coupon
- update_profile: Update user profile information
- view_profile: View user profile information

Example response:
{
  "action": "place_order",
  "parameters": {
    "payment_method": "credit_card",
    "shipping_method": "standard",
    "items": [{"product_id": null, "product_name": "red shoes", "quantity": 2}]
  },
  "confidence": 0.95,
  "requires_confirmation": true,
  "original_query": "I want to order 2 pairs of red shoes"
}

Always respond with valid JSON. If you're unsure about the intent, set a lower confidence score.
EOT;
    }
}<?php

namespace Brunoadul\AgentAI\Services;

use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;
use Brunoadul\AgentAI\Exceptions\IntentRecognitionException;

class IntentRecognizer
{
    /**
     * Recognize the intent from the user prompt.
     */
    public function recognize(string $prompt): array
    {
        if (config('agent_ai.log_requests')) {
            Log::info('AgentAI Intent Recognition Request', ['prompt' => $prompt]);
        }

        try {
            $result = OpenAI::chat()->create([
                'model' => config('agent_ai.model'),
                'temperature' => 0.2, // Lower temperature for more deterministic results
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->getSystemPrompt(),
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
                'response_format' => ['type' => 'json_object'],
            ]);

            $content = $result->choices[0]->message->content;
            $intent = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new IntentRecognitionException('Failed to parse intent JSON: ' . json_last_error_msg());
            }

            if (config('agent_ai.log_requests')) {
                Log::info('AgentAI Intent Recognition Response', ['intent' => $intent]);
            }

            return $intent;
        } catch (\Exception $e) {
            Log::error('AgentAI Intent Recognition Error', [
                'prompt' => $prompt,
                'error' => $e->getMessage(),
            ]);

            throw new IntentRecognitionException('Failed to recognize intent: ' . $e->getMessage());
        }
    }

    /**
     * Get the system prompt for intent recognition.
     */
    protected function getSystemPrompt(): string
    {
        return <<<EOT
You are an AI assistant for an e-commerce platform. Your task is to analyze user requests and extract the intent and parameters.
Respond with a JSON object containing the following fields:
- "action": The primary action the user wants to perform (e.g., place_order, cancel_order, track_order, view_orders, search_products, add_to_cart, etc.)
- "parameters": An object containing any relevant parameters for the action
- "confidence": A number between 0 and 1 indicating your confidence in the intent recognition
- "requires_confirmation": Boolean indicating if this action should require user confirmation before execution
- "original_query": The original user query

Here are the possible actions:
- place_order: Place a new order
- cancel_order: Cancel an existing order
- track_order: Track the status of an order
- view_orders: View order history
- view_products: View product details
- search_products: Search for products
- add_to_cart: Add products to cart
- view_cart: View current cart
- update_cart: Update quantities in cart
- clear_cart: Remove all items from cart
- apply_coupon: Apply a coupon code
- remove_coupon: Remove an applied coupon
- update_profile: Update user profile information
- view_profile: View user profile information

Example response:
{
  "action": "place_order",
  "parameters": {
    "payment_method": "credit_card",
    "shipping_method": "standard",
    "items": [{"product_id": null, "product_name": "red shoes", "quantity": 2}]
  },
  "confidence": 0.95,
  "requires_confirmation": true,
  "original_query": "I want to order 2 pairs of red shoes"
}

Always respond with valid JSON. If you're unsure about the intent, set a lower confidence score.
EOT;
    }
}