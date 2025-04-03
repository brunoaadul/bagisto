<?php

namespace Brunoadul\AgentAI;

use Illuminate\Support\Facades\Log;
use Brunoadul\AgentAI\Services\IntentRecognizer;
use Brunoadul\AgentAI\Services\ActionExecutor;
use Brunoadul\AgentAI\Services\ResponseGenerator;

class AgentAI
{
    /**
     * User prompt.
     */
    protected string $prompt;

    /**
     * User ID.
     */
    protected ?int $userId = null;

    /**
     * Create a new instance.
     */
    public function __construct(
        protected IntentRecognizer $intentRecognizer = null,
        protected ActionExecutor $actionExecutor = null,
        protected ResponseGenerator $responseGenerator = null
    ) {
        $this->intentRecognizer = $intentRecognizer ?? app(IntentRecognizer::class);
        $this->actionExecutor = $actionExecutor ?? app(ActionExecutor::class);
        $this->responseGenerator = $responseGenerator ?? app(ResponseGenerator::class);
    }

    /**
     * Set user prompt.
     */
    public function setPrompt(string $prompt): self
    {
        $this->prompt = $prompt;

        return $this;
    }

    /**
     * Set user ID.
     */
    public function setUserId(?int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    /**
     * Process the user prompt and execute the appropriate action.
     */
    public function process(): array
    {
        try {
            // Recognize the intent from the prompt
            $intent = $this->intentRecognizer->recognize($this->prompt);

            // Execute the action based on the intent
            $result = $this->actionExecutor->execute($intent, $this->userId);

            // Generate a response based on the result
            $response = $this->responseGenerator->generate($intent, $result);

            return [
                'success' => true,
                'intent' => $intent,
                'result' => $result,
                'response' => $response,
            ];
        } catch (\Exception $e) {
            Log::error('AgentAI Error: ' . $e->getMessage(), [
                'prompt' => $this->prompt,
                'user_id' => $this->userId,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'response' => 'Sorry, I encountered an error while processing your request. Please try again or contact support.',
            ];
        }
    }
}<?php

namespace Brunoadul\AgentAI;

use Illuminate\Support\Facades\Log;
use Brunoadul\AgentAI\Services\IntentRecognizer;
use Brunoadul\AgentAI\Services\ActionExecutor;
use Brunoadul\AgentAI\Services\ResponseGenerator;

class AgentAI
{
    /**
     * User prompt.
     */
    protected string $prompt;

    /**
     * User ID.
     */
    protected ?int $userId = null;

    /**
     * Create a new instance.
     */
    public function __construct(
        protected IntentRecognizer $intentRecognizer = null,
        protected ActionExecutor $actionExecutor = null,
        protected ResponseGenerator $responseGenerator = null
    ) {
        $this->intentRecognizer = $intentRecognizer ?? app(IntentRecognizer::class);
        $this->actionExecutor = $actionExecutor ?? app(ActionExecutor::class);
        $this->responseGenerator = $responseGenerator ?? app(ResponseGenerator::class);
    }

    /**
     * Set user prompt.
     */
    public function setPrompt(string $prompt): self
    {
        $this->prompt = $prompt;

        return $this;
    }

    /**
     * Set user ID.
     */
    public function setUserId(?int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    /**
     * Process the user prompt and execute the appropriate action.
     */
    public function process(): array
    {
        try {
            // Recognize the intent from the prompt
            $intent = $this->intentRecognizer->recognize($this->prompt);

            // Execute the action based on the intent
            $result = $this->actionExecutor->execute($intent, $this->userId);

            // Generate a response based on the result
            $response = $this->responseGenerator->generate($intent, $result);

            return [
                'success' => true,
                'intent' => $intent,
                'result' => $result,
                'response' => $response,
            ];
        } catch (\Exception $e) {
            Log::error('AgentAI Error: ' . $e->getMessage(), [
                'prompt' => $this->prompt,
                'user_id' => $this->userId,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'response' => 'Sorry, I encountered an error while processing your request. Please try again or contact support.',
            ];
        }
    }
}