<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AgentAI Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for the AgentAI module.
    |
    */

    'enabled' => env('AGENT_AI_ENABLED', true),

    'model' => env('AGENT_AI_MODEL', 'gpt-3.5-turbo'),

    'temperature' => env('AGENT_AI_TEMPERATURE', 0.7),

    'max_tokens' => env('AGENT_AI_MAX_TOKENS', 500),

    'log_requests' => env('AGENT_AI_LOG_REQUESTS', true),

    'allowed_actions' => [
        'place_order',
        'cancel_order',
        'track_order',
        'view_orders',
        'view_products',
        'search_products',
        'add_to_cart',
        'view_cart',
        'update_cart',
        'clear_cart',
        'apply_coupon',
        'remove_coupon',
        'update_profile',
        'view_profile',
    ],

    'intent_recognition' => [
        'confidence_threshold' => 0.7,
    ],

    'security' => [
        'require_authentication' => true,
        'allowed_roles' => ['customer', 'admin'],
    ],
];<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AgentAI Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for the AgentAI module.
    |
    */

    'enabled' => env('AGENT_AI_ENABLED', true),

    'model' => env('AGENT_AI_MODEL', 'gpt-3.5-turbo'),

    'temperature' => env('AGENT_AI_TEMPERATURE', 0.7),

    'max_tokens' => env('AGENT_AI_MAX_TOKENS', 500),

    'log_requests' => env('AGENT_AI_LOG_REQUESTS', true),

    'allowed_actions' => [
        'place_order',
        'cancel_order',
        'track_order',
        'view_orders',
        'view_products',
        'search_products',
        'add_to_cart',
        'view_cart',
        'update_cart',
        'clear_cart',
        'apply_coupon',
        'remove_coupon',
        'update_profile',
        'view_profile',
    ],

    'intent_recognition' => [
        'confidence_threshold' => 0.7,
    ],

    'security' => [
        'require_authentication' => true,
        'allowed_roles' => ['customer', 'admin'],
    ],
];