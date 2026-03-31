<?php

namespace App\AI;

use App\AI\Agents\PlannerAgent;
use App\AI\Agents\ResearchAgent;
use App\AI\DTOs\PlanResultDTO;
use App\AI\DTOs\ResearchResultDTO;
use App\AI\DTOs\TaskDTO;
use Illuminate\Support\Facades\Log;

class AgentPipeline
{
    public function __construct(
        private PlannerAgent  $planner,
        private ResearchAgent $researcher,
    ) {}

    /**
     * Повний pipeline: ціль → план → дослідження кожної задачі → результат.
     */
    public function run(string $goal): PlanResultDTO
    {
        Log::info('[Pipeline] Старт', ['goal' => $goal]);

        // Крок 1 — PlannerAgent розбиває ціль на задачі
        Log::info('[Pipeline] Крок 1: планування');
        $tasks = $this->planner->run($goal);

        if (empty($tasks)) {
            Log::error('[Pipeline] Планувальник не повернув задачі');
            return new PlanResultDTO(
                goal:       $goal,
                tasks:      [],
                research:   [],
                totalHours: 0,
            );
        }

        Log::info('[Pipeline] Задачі створено', ['count' => count($tasks)]);

        // Крок 2 — ResearchAgent досліджує кожну задачу
        Log::info('[Pipeline] Крок 2: дослідження');
        $researchResults = [];

        foreach ($tasks as $task) {
            $researchResults[] = $this->researcher->research($task);
        }

        // Рахуємо загальний час
        $totalHours = array_sum(
            array_map(fn(ResearchResultDTO $r) => $r->estimatedHours, $researchResults)
        );

        Log::info('[Pipeline] Завершено', [
            'tasks'       => count($tasks),
            'total_hours' => $totalHours,
        ]);

        return new PlanResultDTO(
            goal:       $goal,
            tasks:      $tasks,
            research:   $researchResults,
            totalHours: $totalHours,
        );
    }
}
