<?php

namespace App\Services;

use Anthropic\Client;
use App\AI\Tools\ToolDispatcher;
use Illuminate\Support\Facades\Log;

class AnthropicService
{
    private Client $client;
    private array $tools;

    public function __construct(private ToolDispatcher $dispatcher)
    {
        $this->client = new Client(
            apiKey: config('anthropic.api_key'),
        );

        $this->tools = [
            [
                'name'         => 'getCurrentDate',
                'description'  => 'Повертає поточну дату у форматі YYYY-MM-DD.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => (object)[],
                ],
            ],
            [
                'name'         => 'calculate',
                'description'  => 'Обчислює математичний вираз. Приклад: "2 + 2", "100 * 365".',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'expression' => [
                            'type'        => 'string',
                            'description' => 'Математичний вираз для обчислення.',
                        ],
                    ],
                    'required' => ['expression'],
                ],
            ],
        ];
    }

    public function ask(string $prompt): string
    {
        Log::info('[Anthropic] Відправляю запит', ['prompt' => $prompt]);

        $response = $this->client->messages->create(
            maxTokens: 1024,
            messages: [['role' => 'user', 'content' => $prompt]],
            model: config('anthropic.default_model'),
            tools: $this->tools,
        );

        if ($response->stopReason === 'tool_use') {
            return $this->handleToolUse($prompt, $response);
        }

        return $response->content[0]->text;
    }

    private function handleToolUse(string $originalPrompt, mixed $response): string
    {
        $messages = [
            ['role' => 'user', 'content' => $originalPrompt],
        ];

        $currentResponse = $response;
        $maxIterations   = 5;
        $iteration       = 0;

        while ($currentResponse->stopReason === 'tool_use' && $iteration < $maxIterations) {
            $iteration++;

            // Конвертуємо SDK об'єкти в прості масиви
            $assistantContent = [];
            foreach ($currentResponse->content as $block) {
                if ($block->type === 'text') {
                    $assistantContent[] = [
                        'type' => 'text',
                        'text' => $block->text,
                    ];
                } elseif ($block->type === 'tool_use') {
                    $assistantContent[] = [
                        'type'  => 'tool_use',
                        'id'    => $block->id,
                        'name'  => $block->name,
                        'input' => (object) $block->input,
                    ];
                }
            }

            $messages[] = ['role' => 'assistant', 'content' => $assistantContent];

            // Виконуємо інструменти
            $toolResults = [];
            foreach ($currentResponse->content as $block) {
                if ($block->type !== 'tool_use') continue;

                Log::info('[Tool] Викликаю', ['tool' => $block->name, 'input' => $block->input]);

                $result = $this->dispatcher->dispatch($block->name, (array) $block->input);

                Log::info('[Tool] Результат', ['tool' => $block->name, 'result' => $result]);

                $toolResults[] = [
                    'type'        => 'tool_result',
                    'tool_use_id' => $block->id,
                    'content'     => $result,
                ];
            }

            $messages[] = ['role' => 'user', 'content' => $toolResults];

            $currentResponse = $this->client->messages->create(
                maxTokens: 1024,
                messages: $messages,
                model: config('anthropic.default_model'),
                tools: $this->tools,
            );
        }

        return $currentResponse->content[0]->text;
    }    public function askWithSystem(string $system, string $prompt): string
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
