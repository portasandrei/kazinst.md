<?php

namespace App\Providers;

use App\Contracts\ChatCompletionClient;
use App\Http\Middleware\SetAdminLocale;
use App\Services\Chat\OpenAiClient;
use App\Services\Chat\SimulatedChatClient;
use App\Services\ChatAssistant;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Chat driver: "openai" (needs OPENAI_API_KEY), "simulate" (offline, same protocol) or "keyword" (no AI).
        // "auto" uses OpenAI when a key is set, otherwise the simulator.
        $this->app->bind(ChatCompletionClient::class, function () {
            $config = config('shop.openai');
            $driver = $config['driver'] === 'auto' ? ($config['key'] ? 'openai' : 'simulate') : $config['driver'];

            return match ($driver) {
                'openai' => new OpenAiClient((string) $config['key'], $config['base_url'], (string) setting('chat_model', $config['model'])),
                'simulate' => new SimulatedChatClient,
                default => null,
            };
        });
        $this->app->bind(ChatAssistant::class, fn ($app) => new ChatAssistant($app->make(ChatCompletionClient::class)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Livewire updates of admin components keep the admin language.
        Livewire::addPersistentMiddleware([SetAdminLocale::class]);
    }
}
