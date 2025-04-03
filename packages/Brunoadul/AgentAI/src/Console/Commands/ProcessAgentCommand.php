<?php

namespace Brunoadul\AgentAI\Console\Commands;

use Illuminate\Console\Command;
use Brunoadul\AgentAI\Facades\AgentAI;

class ProcessAgentCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agent:process 
                            {prompt : The prompt to process}
                            {--user-id= : The user ID to associate with the request}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process a prompt through the AgentAI system';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $prompt = $this->argument('prompt');
        $userId = $this->option('user-id');

        $this->info('Processing prompt: ' . $prompt);

        $result = AgentAI::setPrompt($prompt)
            ->setUserId($userId)
            ->process();

        if ($result['success']) {
            $this->info('Response: ' . $result['response']);
            
            if (isset($result['intent'])) {
                $this->table(
                    ['Action', 'Confidence'],
                    [[
                        $result['intent']['action'] ?? 'unknown',
                        $result['intent']['confidence'] ?? 'unknown',
                    ]]
                );
            }
        } else {
            $this->error('Error: ' . ($result['error'] ?? 'Unknown error'));
            $this->info('Response: ' . $result['response']);
        }

        return $result['success'] ? 0 : 1;
    }
}<?php

namespace Brunoadul\AgentAI\Console\Commands;

use Illuminate\Console\Command;
use Brunoadul\AgentAI\Facades\AgentAI;

class ProcessAgentCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agent:process 
                            {prompt : The prompt to process}
                            {--user-id= : The user ID to associate with the request}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process a prompt through the AgentAI system';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $prompt = $this->argument('prompt');
        $userId = $this->option('user-id');

        $this->info('Processing prompt: ' . $prompt);

        $result = AgentAI::setPrompt($prompt)
            ->setUserId($userId)
            ->process();

        if ($result['success']) {
            $this->info('Response: ' . $result['response']);
            
            if (isset($result['intent'])) {
                $this->table(
                    ['Action', 'Confidence'],
                    [[
                        $result['intent']['action'] ?? 'unknown',
                        $result['intent']['confidence'] ?? 'unknown',
                    ]]
                );
            }
        } else {
            $this->error('Error: ' . ($result['error'] ?? 'Unknown error'));
            $this->info('Response: ' . $result['response']);
        }

        return $result['success'] ? 0 : 1;
    }
}