<?php

namespace Brunoadul\AgentAI\Actions;

use Brunoadul\AgentAI\Exceptions\ActionNotFoundException;

class ActionFactory
{
    /**
     * Create an action handler instance.
     */
    public function create(string $action): ActionInterface
    {
        $className = $this->getActionClassName($action);

        if (!class_exists($className)) {
            throw new ActionNotFoundException("Action handler for '{$action}' not found.");
        }

        return app($className);
    }

    /**
     * Get the action class name.
     */
    protected function getActionClassName(string $action): string
    {
        $action = str_replace('_', ' ', $action);
        $action = ucwords($action);
        $action = str_replace(' ', '', $action);

        return 'Brunoadul\\AgentAI\\Actions\\' . $action . 'Action';
    }
}<?php

namespace Brunoadul\AgentAI\Actions;

use Brunoadul\AgentAI\Exceptions\ActionNotFoundException;

class ActionFactory
{
    /**
     * Create an action handler instance.
     */
    public function create(string $action): ActionInterface
    {
        $className = $this->getActionClassName($action);

        if (!class_exists($className)) {
            throw new ActionNotFoundException("Action handler for '{$action}' not found.");
        }

        return app($className);
    }

    /**
     * Get the action class name.
     */
    protected function getActionClassName(string $action): string
    {
        $action = str_replace('_', ' ', $action);
        $action = ucwords($action);
        $action = str_replace(' ', '', $action);

        return 'Brunoadul\\AgentAI\\Actions\\' . $action . 'Action';
    }
}