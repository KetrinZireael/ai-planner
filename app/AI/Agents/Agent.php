<?php

namespace App\AI\Agents;

use Anthropic\Client;
use App\AI\AgentResponseParser;
use App\AI\DTOs\AgentResponseDTO;
use App\AI\Tools\ToolDispatcher;
use Illuminate\Support\Facades\Log;

abstract class Agent
{
    protected Client $client;
    protected int $maxIterations;
    protected int $maxTokens;

    abstract protected function systemPrompt(): string;

    protected function tools(): array
    {
        return [];
    }

    public function __construct(
        protected ToolDispatcher      $dispatcher,
        protected AgentResponseParser $parser,
    ) {
        $this->client        = new Client(apiKey: config('anthropic.api_key'));
        $this->maxIterations = config('agents.max_iterations', 10);
        $this->maxTokens     = config('agents.max_tokens', 2048);
    }

    protected function runLoop(string $prompt): AgentResponseDTO
    {
        $messages  = [['role' => 'user', 'content' => $prompt]];
        $iteration = 0;
        $tools     = $this->tools();
        $agentName = class_basename($this);

        Log::info("[{$agentName}] Старт", ['prompt' => $prompt]);

        while ($iteration < $this->maxIterations) {
            $iteration++;

            Log::info("[{$agentName}] Ітерація {$iteration}");

            $params = [
                'maxTokens' => $this->maxTokens,
                'messages'  => $messages,
                'model'     => config('agents.default_model'),
                'system'    => $this->systemPrompt(),
            ];

            if (!empty($tools)) {
                $params['tools'] = $tools;
            }

            $response = $this->client->messages->create(...$params);

            Log::info("[{$agentName}] Відповідь", [
                'stop_reason'   => $response->stopReason,
                'input_tokens'  => $response->usage->inputTokens,
                'output_tokens' => $response->usage->outputTokens,
            ]);

            if ($response->stopReason === 'end_turn') {
                $text = collect($response->content)
                            ->where('type', 'text')
                            ->first()
                            ?->text ?? '';

                Log::info("[{$agentName}] Завершено", ['iterations' => $iteration]);

                return $this->parser->parse($text);
            }

            if ($response->stopReason === 'tool_use') {
                $messages = $this->processToolUse($messages, $response, $agentName);
                continue;
            }

            break;
        }

        return new AgentResponseDTO(
            answer: '',
            steps:  [],
            status: 'error',
            error:  "{$agentName} не зміг завершити задачу за {$this->maxIterations} кроків.",
        );
    }

    private function processToolUse(array $messages, mixed $response, string $agentName): array
    {
        $assistantContent = [];

        foreach ($response->content as $block) {
            if ($block->type === 'text' && !empty($block->text)) {
                $assistantContent[] = ['type' => 'text', 'text' => $block->text];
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

            Log::info("[{$agentName}] Виклик інструменту", [
                'tool'  => $block->name,
                'input' => $block->input,
            ]);

            $result = $this->dispatcher->dispatch($block->name, (array) $block->input);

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
