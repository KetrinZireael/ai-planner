<?php

namespace App\AI;

use App\AI\Agents\PlannerAgent;
use App\AI\Agents\ResearchAgent;
use App\AI\DTOs\PlanResultDTO;
use App\AI\DTOs\ResearchResultDTO;
use App\AI\DTOs\TaskDTO;

class AgentManager
{
    public function __construct(
        private PlannerAgent  $planner,
        private ResearchAgent $researcher,
        private AgentPipeline $pipeline,
    ) {}

    /**
     * Запустити повний pipeline.
     */
    public function pipeline(string $goal): PlanResultDTO
    {
        return $this->pipeline->run($goal);
    }

    /**
     * Тільки планування — без дослідження.
     *
     * @return TaskDTO[]
     */
    public function plan(string $goal): array
    {
        return $this->planner->run($goal);
    }

    /**
     * Дослідити одну задачу.
     */
    public function research(TaskDTO $task): ResearchResultDTO
    {
        return $this->researcher->research($task);
    }
}
