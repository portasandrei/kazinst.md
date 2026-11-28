<?php

namespace App\Services\Chat;

use App\Contracts\ChatCompletionClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Real OpenAI Chat Completions client. The key is read from config (`.env`) only. */
final class OpenAiClient implements ChatCompletionClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly string $model,
        private readonly int $timeout = 40,
        private readonly int $maxTokens = 600,
    ) {}

    public function complete(array $messages, array $tools, array $options = []): ?array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->retry(2, 500, throw: false)
                ->post(rtrim($this->baseUrl, '/').'/chat/completions', array_filter($options + [
                    'model' => $this->model,
                    'messages' => $messages,
                    'tools' => $tools ?: null,
                    'temperature' => 0.3,
                    'max_tokens' => $this->maxTokens,
                ], fn ($v) => $v !== null));

            if ($response->failed()) {
                Log::warning('OpenAI chat failed', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

                return null;
            }

            return $response->json();
        } catch (Throwable $e) {
            Log::warning('OpenAI chat exception: '.$e->getMessage());

            return null;
        }
    }
}
