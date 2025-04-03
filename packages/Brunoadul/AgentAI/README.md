# AgentAI for Bagisto

AgentAI is a powerful package for Bagisto that enables agentic capabilities through natural language commands. It allows customers to interact with your e-commerce platform using conversational language to perform actions like placing orders, checking order status, searching for products, and more.

## Features

- Natural language understanding powered by OpenAI
- Support for multiple e-commerce actions:
  - Place orders
  - Cancel orders
  - Track orders
  - View order history
  - Search products
  - Add products to cart
  - View and manage cart
  - Apply/remove coupons
  - Update profile information
- Extensible architecture for adding custom actions
- Admin and customer interfaces
- Command-line interface for testing and automation

## Installation

### Step 1: Require the Package

```bash
composer require brunoadul/agent-ai
```

### Step 2: Add Service Provider

Add the service provider to your `config/app.php` file:

```php
'providers' => [
    // ...
    Brunoadul\AgentAI\Providers\AgentAIServiceProvider::class,
],
```

### Step 3: Publish Configuration

```bash
php artisan vendor:publish --tag=agent-ai-config
```

### Step 4: Set Up OpenAI API Key

Add your OpenAI API key to your `.env` file:

```
OPENAI_API_KEY=your-api-key
```

## Configuration

You can configure the package by editing the `config/agent_ai.php` file:

```php
return [
    'enabled' => env('AGENT_AI_ENABLED', true),
    'model' => env('AGENT_AI_MODEL', 'gpt-3.5-turbo'),
    'temperature' => env('AGENT_AI_TEMPERATURE', 0.7),
    'max_tokens' => env('AGENT_AI_MAX_TOKENS', 500),
    'log_requests' => env('AGENT_AI_LOG_REQUESTS', true),
    'allowed_actions' => [
        'place_order',
        'cancel_order',
        // ...
    ],
    'intent_recognition' => [
        'confidence_threshold' => 0.7,
    ],
    'security' => [
        'require_authentication' => true,
        'allowed_roles' => ['customer', 'admin'],
    ],
];
```

## Usage

### Frontend Integration

You can integrate the AgentAI into your frontend by making AJAX requests to the provided endpoints:

```javascript
// Example using fetch API
fetch('/agent-ai/process', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    },
    body: JSON.stringify({
        prompt: 'I want to order 2 pairs of red shoes'
    })
})
.then(response => response.json())
.then(data => {
    console.log(data.response);
})
.catch(error => {
    console.error('Error:', error);
});
```

### Admin Usage

Admins can use the AgentAI to perform actions on behalf of customers:

```javascript
fetch('/admin/agent-ai/process', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    },
    body: JSON.stringify({
        prompt: 'Show me the recent orders for customer with ID 123',
        customer_id: 123
    })
})
.then(response => response.json())
.then(data => {
    console.log(data.response);
})
.catch(error => {
    console.error('Error:', error);
});
```

### Command Line

You can also use the AgentAI from the command line:

```bash
php artisan agent:process "Show me my recent orders" --user-id=123
```

## Extending

### Adding Custom Actions

1. Create a new action class that implements `ActionInterface`:

```php
namespace App\AgentAI\Actions;

use Brunoadul\AgentAI\Actions\ActionInterface;

class CustomAction implements ActionInterface
{
    public function execute(array $parameters, ?int $userId = null): array
    {
        // Your implementation here
        return [
            'custom_data' => 'value',
        ];
    }
}
```

2. Register your action in the configuration:

```php
// config/agent_ai.php
'allowed_actions' => [
    // ...
    'custom_action',
],
```

3. Extend the action factory in a service provider:

```php
$this->app->extend(Brunoadul\AgentAI\Actions\ActionFactory::class, function ($factory, $app) {
    return new class($factory) extends Brunoadul\AgentAI\Actions\ActionFactory {
        protected function getActionClassName(string $action): string
        {
            if ($action === 'custom_action') {
                return App\AgentAI\Actions\CustomAction::class;
            }
            
            return parent::getActionClassName($action);
        }
    };
});
```

## License

This package is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).# AgentAI for Bagisto

AgentAI is a powerful package for Bagisto that enables agentic capabilities through natural language commands. It allows customers to interact with your e-commerce platform using conversational language to perform actions like placing orders, checking order status, searching for products, and more.

## Features

- Natural language understanding powered by OpenAI
- Support for multiple e-commerce actions:
  - Place orders
  - Cancel orders
  - Track orders
  - View order history
  - Search products
  - Add products to cart
  - View and manage cart
  - Apply/remove coupons
  - Update profile information
- Extensible architecture for adding custom actions
- Admin and customer interfaces
- Command-line interface for testing and automation

## Installation

### Step 1: Require the Package

```bash
composer require brunoadul/agent-ai
```

### Step 2: Add Service Provider

Add the service provider to your `config/app.php` file:

```php
'providers' => [
    // ...
    Brunoadul\AgentAI\Providers\AgentAIServiceProvider::class,
],
```

### Step 3: Publish Configuration

```bash
php artisan vendor:publish --tag=agent-ai-config
```

### Step 4: Set Up OpenAI API Key

Add your OpenAI API key to your `.env` file:

```
OPENAI_API_KEY=your-api-key
```

## Configuration

You can configure the package by editing the `config/agent_ai.php` file:

```php
return [
    'enabled' => env('AGENT_AI_ENABLED', true),
    'model' => env('AGENT_AI_MODEL', 'gpt-3.5-turbo'),
    'temperature' => env('AGENT_AI_TEMPERATURE', 0.7),
    'max_tokens' => env('AGENT_AI_MAX_TOKENS', 500),
    'log_requests' => env('AGENT_AI_LOG_REQUESTS', true),
    'allowed_actions' => [
        'place_order',
        'cancel_order',
        // ...
    ],
    'intent_recognition' => [
        'confidence_threshold' => 0.7,
    ],
    'security' => [
        'require_authentication' => true,
        'allowed_roles' => ['customer', 'admin'],
    ],
];
```

## Usage

### Frontend Integration

You can integrate the AgentAI into your frontend by making AJAX requests to the provided endpoints:

```javascript
// Example using fetch API
fetch('/agent-ai/process', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    },
    body: JSON.stringify({
        prompt: 'I want to order 2 pairs of red shoes'
    })
})
.then(response => response.json())
.then(data => {
    console.log(data.response);
})
.catch(error => {
    console.error('Error:', error);
});
```

### Admin Usage

Admins can use the AgentAI to perform actions on behalf of customers:

```javascript
fetch('/admin/agent-ai/process', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    },
    body: JSON.stringify({
        prompt: 'Show me the recent orders for customer with ID 123',
        customer_id: 123
    })
})
.then(response => response.json())
.then(data => {
    console.log(data.response);
})
.catch(error => {
    console.error('Error:', error);
});
```

### Command Line

You can also use the AgentAI from the command line:

```bash
php artisan agent:process "Show me my recent orders" --user-id=123
```

## Extending

### Adding Custom Actions

1. Create a new action class that implements `ActionInterface`:

```php
namespace App\AgentAI\Actions;

use Brunoadul\AgentAI\Actions\ActionInterface;

class CustomAction implements ActionInterface
{
    public function execute(array $parameters, ?int $userId = null): array
    {
        // Your implementation here
        return [
            'custom_data' => 'value',
        ];
    }
}
```

2. Register your action in the configuration:

```php
// config/agent_ai.php
'allowed_actions' => [
    // ...
    'custom_action',
],
```

3. Extend the action factory in a service provider:

```php
$this->app->extend(Brunoadul\AgentAI\Actions\ActionFactory::class, function ($factory, $app) {
    return new class($factory) extends Brunoadul\AgentAI\Actions\ActionFactory {
        protected function getActionClassName(string $action): string
        {
            if ($action === 'custom_action') {
                return App\AgentAI\Actions\CustomAction::class;
            }
            
            return parent::getActionClassName($action);
        }
    };
});
```

## License

This package is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).