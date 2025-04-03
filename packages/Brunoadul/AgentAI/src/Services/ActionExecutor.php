<?php

namespace Brunoadul\AgentAI\Services;

use Illuminate\Support\Facades\Log;
use Brunoadul\AgentAI\Exceptions\ActionExecutionException;
use Brunoadul\AgentAI\Actions\ActionFactory;

class ActionExecutor
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected ActionFactory $actionFactory
    ) {
    }

    /**
     * Execute the action based on the intent.
     */
    public function execute(array $intent, ?int $userId = null): array
    {
        if (config('agent_ai.log_requests')) {
            Log::info('AgentAI Action Execution Request', [
                'intent' => $intent,
                'user_id' => $userId,
            ]);
        }

        try {
            // Check if the action is allowed
            $action = $intent['action'] ?? null;
            
            if (!$action || !in_array($action, config('agent_ai.allowed_actions'))) {
                throw new ActionExecutionException("Action '{$action}' is not allowed or does not exist.");
            }

            // Check confidence threshold
            $confidence = $intent['confidence'] ?? 0;
            $threshold = config('agent_ai.intent_recognition.confidence_threshold');
            
            if ($confidence < $threshold) {
                throw new ActionExecutionException("Confidence level too low ({$confidence}) to execute action.");
            }

            // Get the action handler
            $handler = $this->actionFactory->create($action);

            // Execute the action
            $result = $handler->execute($intent['parameters'] ?? [], $userId);

            if (config('agent_ai.log_requests')) {
                Log::info('AgentAI Action Execution Response', [
                    'action' => $action,
                    'result' => $result,
                ]);
            }

            return [
                'action' => $action,
                'success' => true,
                'data' => $result,
            ];
        } catch (\Exception $e) {
            Log::error('AgentAI Action Execution Error', [
                'intent' => $intent,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);

            return [
                'action' => $intent['action'] ?? 'unknown',
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}<?php

namespace Brunoadul\AgentAI\Services;

use Illuminate\Support\Facades\Log;
use Brunoadul\AgentAI\Exceptions\ActionExecutionException;
use Brunoadul\AgentAI\Actions\ActionFactory;

class ActionExecutor
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected ActionFactory $actionFactory
    ) {
    }

    /**
     * Execute the action based on the intent.
     */
    public function execute(array $intent, ?int $userId = null): array
    {
        if (config('agent_ai.log_requests')) {
            Log::info('AgentAI Action Execution Request', [
                'intent' => $intent,
                'user_id' => $userId,
            ]);
        }

        try {
            // Check if the action is allowed
            $action = $intent['action'] ?? null;
            
            if (!$action || !in_array($action, config('agent_ai.allowed_actions'))) {
                throw new ActionExecutionException("Action '{$action}' is not allowed or does not exist.");
            }

            // Check confidence threshold
            $confidence = $intent['confidence'] ?? 0;
            $threshold = config('agent_ai.intent_recognition.confidence_threshold');
            
            if ($confidence < $threshold) {
                throw new ActionExecutionException("Confidence level too low ({$confidence}) to execute action.");
            }

            // Get the action handler
            $handler = $this->actionFactory->create($action);

            // Execute the action
            $result = $handler->execute($intent['parameters'] ?? [], $userId);

            if (config('agent_ai.log_requests')) {
                Log::info('AgentAI Action Execution Response', [
                    'action' => $action,
                    'result' => $result,
                ]);
            }

            return [
                'action' => $action,
                'success' => true,
                'data' => $result,
            ];
        } catch (\Exception $e) {
            Log::error('AgentAI Action Execution Error', [
                'intent' => $intent,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);

            return [
                'action' => $intent['action'] ?? 'unknown',
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}