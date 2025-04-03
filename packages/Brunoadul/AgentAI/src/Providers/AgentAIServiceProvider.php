<?php

namespace Brunoadul\AgentAI\Providers;

use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;
use Brunoadul\AgentAI\Facades\AgentAI as AgentAIFacade;
use Brunoadul\AgentAI\AgentAI;
use Brunoadul\AgentAI\Console\Commands\ProcessAgentCommand;

class AgentAIServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');
        
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'agent_ai');
        
        $this->loadTranslationsFrom(__DIR__ . '/../Resources/lang', 'agent_ai');
        
        $this->publishes([
            __DIR__ . '/../Resources/views' => resource_path('views/vendor/agent_ai'),
        ], 'agent-ai-views');
        
        $this->publishes([
            __DIR__ . '/../Config/agent_ai.php' => config_path('agent_ai.php'),
        ], 'agent-ai-config');
        
        $this->publishes([
            __DIR__ . '/../Resources/lang' => resource_path('lang/vendor/agent_ai'),
        ], 'agent-ai-lang');
        
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ProcessAgentCommand::class,
            ]);
        }
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->registerConfig();

        $loader = AliasLoader::getInstance();

        $loader->alias('agent_ai', AgentAIFacade::class);

        $this->app->singleton('agent_ai', function () {
            return new AgentAI;
        });
    }

    /**
     * Register package config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/agent_ai.php', 'agent_ai'
        );
    }
}<?php

namespace Brunoadul\AgentAI\Providers;

use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;
use Brunoadul\AgentAI\Facades\AgentAI as AgentAIFacade;
use Brunoadul\AgentAI\AgentAI;
use Brunoadul\AgentAI\Console\Commands\ProcessAgentCommand;

class AgentAIServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');
        
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'agent_ai');
        
        $this->loadTranslationsFrom(__DIR__ . '/../Resources/lang', 'agent_ai');
        
        $this->publishes([
            __DIR__ . '/../Resources/views' => resource_path('views/vendor/agent_ai'),
        ], 'agent-ai-views');
        
        $this->publishes([
            __DIR__ . '/../Config/agent_ai.php' => config_path('agent_ai.php'),
        ], 'agent-ai-config');
        
        $this->publishes([
            __DIR__ . '/../Resources/lang' => resource_path('lang/vendor/agent_ai'),
        ], 'agent-ai-lang');
        
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ProcessAgentCommand::class,
            ]);
        }
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->registerConfig();

        $loader = AliasLoader::getInstance();

        $loader->alias('agent_ai', AgentAIFacade::class);

        $this->app->singleton('agent_ai', function () {
            return new AgentAI;
        });
    }

    /**
     * Register package config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/agent_ai.php', 'agent_ai'
        );
    }
}