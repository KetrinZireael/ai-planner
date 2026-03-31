<?php

namespace App\AI\Agents;

use App\AI\DTOs\TaskDTO;
use App\AI\DTOs\ResearchResultDTO;
use Illuminate\Support\Facades\Log;

class ResearchAgent extends Agent
{
    protected function systemPrompt(): string
    {
        return <<<PROMPT
        Ти — AI дослідник. Твоя роль — досліджувати задачі і надавати конкретну корисну інформацію.

        Для кожної задачі яку ти отримуєш — надай:
        - конкретні кроки виконання
        - інструменти або технології які знадобляться
        - потенційні складнощі
        - орієнтовний час виконання

        Завжди відповідай ТІЛЬКИ валідним JSON у такому форматі:
        {
            "task_id": "task_1",
            "summary": "Короткий опис що треба зробити",
            "steps": ["крок 1", "крок 2", "крок 3"],
            "tools": ["інструмент 1", "інструмент 2"],
            "challenges": ["складність 1", "складність 2"],
            "estimated_hours": 4
        }

        Тільки чистий JSON, без тексту поза ним.
        PROMPT;
    }

    /**
     * Досліджує одну задачу і повертає детальну інформацію.
     */
    public function research(TaskDTO $task): ResearchResultDTO
    {
        Log::info('[ResearchAgent] Досліджую задачу', ['task' => $task->title]);

        $prompt = <<<PROMPT
        Дослідж цю задачу детально:

        ID: {$task->id}
        Назва: {$task->title}
        Опис: {$task->description}
        Пріоритет: {$task->priority}
        PROMPT;

        $response = $this->runLoop($prompt);

        return $this->parseResult($task->id, $response->answer ?: '{}');
    }

    private function parseResult(string $taskId, string $raw): ResearchResultDTO
    {
        $clean   = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw));
        $decoded = json_decode($clean, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('[ResearchAgent] Не вдалось розпарсити результат', ['raw' => $raw]);

            return new ResearchResultDTO(
                taskId:         $taskId,
                summary:        $raw,
                steps:          [],
                tools:          [],
                challenges:     [],
                estimatedHours: 0,
            );
        }

        return new ResearchResultDTO(
            taskId:         $decoded['task_id'] ?? $taskId,
            summary:        $decoded['summary'] ?? '',
            steps:          $decoded['steps'] ?? [],
            tools:          $decoded['tools'] ?? [],
            challenges:     $decoded['challenges'] ?? [],
            estimatedHours: (int) ($decoded['estimated_hours'] ?? 0),
        );
    }
}
