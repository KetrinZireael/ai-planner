<?php

namespace App\AI;

use Anthropic\Client;
use App\AI\DTOs\AgentResponseDTO;
use App\AI\Tools\ToolDispatcher;
use Illuminate\Support\Facades\Log;

class AgentService
{
    private Client $client;
    private int $maxIterations = 10;

    // System prompt який змушує Claude завжди повертати валідний JSON
    private string $jsonSystemPrompt = <<<PROMPT
    Ти — AI асистент. Завжди відповідай ТІЛЬКИ валідним JSON у такому форматі:
    {
        "answer": "твоя відповідь тут",
        "steps": ["крок 1", "крок 2"],
        "status": "success"
    }
    Якщо сталась помилка:
    {
        "answer": "",
        "steps": [],
        "status": "error",
        "error": "опис помилки"
    }
    Ніякого тексту поза JSON. Ніяких ```json блоків. Тільки чистий JSON.
    PROMPT;

    public function __construct(
        private ToolDispatcher     $dispatcher,
        private AgentResponseParser $parser,
    ) {
        $this->client = new Client(
            apiKey: config('anthropic.api_key'),
        );
    }

    public function run(string $prompt, array $tools = []): AgentResponseDTO
    {
        $messages  = [['role' => 'user', 'content' => $prompt]];
        $iteration = 0;

        Log::info('[Agent] Старт', ['prompt' => $prompt]);

        while ($iteration < $this->maxIterations) {
            $iteration++;

            Log::info("[Agent] Ітерація {$iteration}");

            $params = [
                'maxTokens' => 2048,
                'messages'  => $messages,
                'model'     => config('anthropic.default_model'),
                'system'    => $this->jsonSystemPrompt,
            ];

            if (!empty($tools)) {
                $params['tools'] = $tools;
            }

            $response = $this->client->messages->create(...$params);

            Log::info('[Agent] Відповідь', [
                'stop_reason'   => $response->stopReason,
                'input_tokens'  => $response->usage->inputTokens,
                'output_tokens' => $response->usage->outputTokens,
            ]);

            if ($response->stopReason === 'end_turn') {
                $text = collect($response->content)
                            ->where('type', 'text')
                            ->first()
                            ?->text ?? '';

                Log::info('[Agent] Завершено', ['iterations' => $iteration]);

                return $this->parser->parse($text);
            }

            if ($response->stopReason === 'tool_use') {
                $messages = $this->processToolUse($messages, $response);
                continue;
            }

            break;
        }

        return new AgentResponseDTO(
            answer: '',
            steps:  [],
            status: 'error',
            error:  'Агент не зміг завершити задачу за ' . $this->maxIterations . ' кроків.',
        );
    }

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

        if (!empty($toolResults)) {
            $messages[] = ['role' => 'user', 'content' => $toolResults];
        }

        return $messages;
    }
}
