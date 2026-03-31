<?php

namespace App\AI\Agents;

use App\AI\DTOs\TaskDTO;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PlannerAgent extends Agent
{
    protected function systemPrompt(): string
    {
        return <<<PROMPT
        Ти — AI планувальник задач. Твоя єдина роль — розбивати будь-яку ціль на конкретні підзадачі.

        Завжди відповідай ТІЛЬКИ валідним JSON у такому форматі:
        {
            "tasks": [
                {
                    "id": "task_1",
                    "title": "Коротка назва задачі",
                    "description": "Детальний опис що саме треба зробити",
                    "priority": 1
                }
            ]
        }

        Правила:
        - від 3 до 7 підзадач
        - priority від 1 (найвищий) до 5 (найнижчий)
        - задачі мають бути конкретними і виконуваними
        - id формат: task_1, task_2, task_3...
        - тільки чистий JSON, без тексту поза ним
        PROMPT;
    }

    /**
     * Розбиває ціль на підзадачі.
     *
     * @return TaskDTO[]
     */
    public function run(string $goal): array
    {
        Log::info('[PlannerAgent] Планую ціль', ['goal' => $goal]);

        $response = $this->runLoop($goal);

        return $this->parseTasks($response->answer ?: '{}');
    }

    /**
     * Парсить JSON відповідь в масив TaskDTO.
     */
    private function parseTasks(string $raw): array
    {
        // Витягуємо JSON
        $clean   = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw));
        $decoded = json_decode($clean, true);

        if (json_last_error() !== JSON_ERROR_NONE || !isset($decoded['tasks'])) {
            Log::warning('[PlannerAgent] Не вдалось розпарсити tasks', ['raw' => $raw]);
            return [];
        }

        // Валідуємо кожну задачу
        $tasks = [];
        foreach ($decoded['tasks'] as $taskData) {
            $validator = Validator::make($taskData, [
                'id'          => 'required|string',
                'title'       => 'required|string',
                'description' => 'required|string',
                'priority'    => 'required|integer|min:1|max:5',
            ]);

            if ($validator->fails()) {
                Log::warning('[PlannerAgent] Невалідна задача', [
                    'task'   => $taskData,
                    'errors' => $validator->errors()->toArray(),
                ]);
                continue;
            }

            $tasks[] = TaskDTO::fromArray($taskData);
        }

        // Сортуємо по пріоритету
        usort($tasks, fn(TaskDTO $a, TaskDTO $b) => $a->priority <=> $b->priority);

        Log::info('[PlannerAgent] Створено задачі', ['count' => count($tasks)]);

        return $tasks;
    }
}
