<?php

use Illuminate\Support\Facades\Route;
use Brunoadul\AgentAI\Http\Controllers\AgentAIController;
use Brunoadul\AgentAI\Http\Controllers\Shop\AgentController as ShopAgentController;
use Brunoadul\AgentAI\Http\Controllers\Admin\AgentController as AdminAgentController;

Route::group(['middleware' => ['web', 'theme', 'locale', 'currency']], function () {
    Route::prefix('agent-ai')->group(function () {
        Route::post('process', [AgentAIController::class, 'process'])->name('agent_ai.process');
    });
    
    Route::group(['middleware' => ['customer']], function () {
        Route::get('assistant', [ShopAgentController::class, 'index'])->name('shop.agent_ai.index');
    });
});

Route::group(['middleware' => ['web', 'admin'], 'prefix' => 'admin'], function () {
    Route::prefix('agent-ai')->group(function () {
        Route::post('process', [AgentAIController::class, 'processAdmin'])->name('admin.agent_ai.process');
        Route::get('/', [AdminAgentController::class, 'index'])->name('admin.agent_ai.index');
    });
});<?php

use Illuminate\Support\Facades\Route;
use Brunoadul\AgentAI\Http\Controllers\AgentAIController;
use Brunoadul\AgentAI\Http\Controllers\Shop\AgentController as ShopAgentController;
use Brunoadul\AgentAI\Http\Controllers\Admin\AgentController as AdminAgentController;

Route::group(['middleware' => ['web', 'theme', 'locale', 'currency']], function () {
    Route::prefix('agent-ai')->group(function () {
        Route::post('process', [AgentAIController::class, 'process'])->name('agent_ai.process');
    });
    
    Route::group(['middleware' => ['customer']], function () {
        Route::get('assistant', [ShopAgentController::class, 'index'])->name('shop.agent_ai.index');
    });
});

Route::group(['middleware' => ['web', 'admin'], 'prefix' => 'admin'], function () {
    Route::prefix('agent-ai')->group(function () {
        Route::post('process', [AgentAIController::class, 'processAdmin'])->name('admin.agent_ai.process');
        Route::get('/', [AdminAgentController::class, 'index'])->name('admin.agent_ai.index');
    });
});