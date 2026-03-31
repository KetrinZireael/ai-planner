<?php

namespace App\AI;

use Anthropic\Client;
use App\AI\Tools\ToolDispatcher;
use Illuminate\Support\Facades\Log;

class AgentService
{
    private Client $client;
    private int $maxIterations = 10;

    public function __construct(private ToolDispatcher $dispatcher)
    {
        $this->client = new Client(
            apiKey: config('anthropic.api_key'),
        );
    }

    /**
     * Запускає agentic loop з інструментами.
     * Claude думає стільки кроків скільки треба — поки не дасть фінальну відповідь.
     */
    public function run(string $prompt, array $tools = [], string $system = ''): string
    {
        $messages  = [['role' => 'user', 'content' => $prompt]];
        $iteration = 0;

        Log::info('[Agent] Старт', ['prompt' => $prompt]);

        while ($iteration < $this->maxIterations) {
            $iteration++;

            Log::info("[Agent] Ітерація {$iteration}");

            // Збираємо параметри запиту
            $params = [
                'maxTokens' => 2048,
                'messages'  => $messages,
                'model'     => config('anthropic.default_model'),
            ];

            if (!empty($tools)) {
                $params['tools'] = $tools;
            }

            if (!empty($system)) {
                $params['system'] = $system;
            }

            $response = $this->client->messages->create(...$params);

            Log::info('[Agent] Відповідь', [
                'stop_reason'   => $response->stopReason,
                'input_tokens'  => $response->usage->inputTokens,
                'output_tokens' => $response->usage->outputTokens,
            ]);

            // Claude закінчив — повертаємо відповідь
            if ($response->stopReason === 'end_turn') {
                $text = collect($response->content)
                            ->where('type', 'text')
                            ->first()
                            ?->text ?? '';

                Log::info('[Agent] Завершено', ['iterations' => $iteration]);

                return $text;
            }

            // Claude хоче викликати інструменти
            if ($response->stopReason === 'tool_use') {
                $messages = $this->processToolUse($messages, $response);
                continue;
            }

            // Щось інше — виходимо
            break;
        }

        Log::warning('[Agent] Досягнуто maxIterations', ['max' => $this->maxIterations]);

        return 'Агент не зміг завершити задачу за ' . $this->maxIterations . ' кроків.';
    }

    /**
     * Обробляє один крок tool_use:
     * додає відповідь Claude + результати інструментів в messages.
     */
    private function processToolUse(array $messages, mixed $response): array
    {
        $assistantContent = [];

        foreach ($response->content as $block) {
            if ($block->type === 'text' && !empty($block->text)) {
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

        $toolResults = [];

        foreach ($response->content as $block) {
            if ($block->type !== 'tool_use') continue;

            Log::info('[Agent] Виклик інструменту', [
                'tool'  => $block->name,
                'input' => $block->input,
            ]);

            $result = $this->dispatcher->dispatch($block->name, (array) $block->input);

            Log::info('[Agent] Результат інструменту', [
                'tool'   => $block->name,
                'result' => $result,
            ]);

            $toolResults[] = [
                'type'        => 'tool_result',
                'tool_use_id' => $block->id,
                'content'     => $result,
            ];
        }

        // Додаємо тільки якщо є результати
        if (!empty($toolResults)) {
            $messages[] = ['role' => 'user', 'content' => $toolResults];
        }

        return $messages;
    }
}
