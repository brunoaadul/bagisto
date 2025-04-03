<?php

namespace Brunoadul\AgentAI\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class ViewComposerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        // Only add the chat bubble if the feature is enabled
        if (config('agent_ai.enabled', true)) {
            // Add chat bubble to shop layout
            View::composer('shop::components.layouts.footer.index', function ($view) {
                // Check if user is authenticated when authentication is required
                $shouldDisplay = true;
                
                if (config('agent_ai.security.require_authentication', true)) {
                    $shouldDisplay = auth()->guard('customer')->check();
                }
                
                $view->with('showAgentChatBubble', $shouldDisplay);
            });
        }
    }
}