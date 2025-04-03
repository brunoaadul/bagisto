<?php

namespace Brunoadul\AgentAI\Actions;

interface ActionInterface
{
    /**
     * Execute the action.
     */
    public function execute(array $parameters, ?int $userId = null): array;
}