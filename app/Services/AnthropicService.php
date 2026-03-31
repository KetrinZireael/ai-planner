<?php

namespace App\Services;

use Anthropic\Client;
use Illuminate\Support\Facades\Log;

class AnthropicService
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client(
            apiKey: config('anthropic.api_key'),
        );
    }

    public function ask(string $prompt): string
    {
        Log::info('[Anthropic] Відправляю запит', [
            'prompt_length' => strlen($prompt),
        ]);

        $response = $this->client->messages->create(
            maxTokens: 1024,
            messages: [['role' => 'user', 'content' => $prompt]],
            model: config('anthropic.default_model'),
        );

        Log::info('[Anthropic] Відповідь отримана', [
            'input_tokens'  => $response->usage->inputTokens,
            'output_tokens' => $response->usage->outputTokens,
        ]);

        return $response->content[0]->text;
    }

    public function askWithSystem(string $system, string $prompt): string
    {
        $response = $this->client->messages->create(
            maxTokens: 1024,
            messages: [['role' => 'user', 'content' => $prompt]],
            model: config('anthropic.default_model'),
            system: $system,
        );

        return $response->content[0]->text;
    }
}
