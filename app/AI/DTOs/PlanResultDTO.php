<?php

namespace App\AI\DTOs;

class PlanResultDTO
{
    public function __construct(
        public readonly string $goal,
        /** @var TaskDTO[] */
        public readonly array $tasks,
        /** @var ResearchResultDTO[] */
        public readonly array $research,
        public readonly int   $totalHours,
    ) {}

    public function toArray(): array
    {
        return [
            'goal'        => $this->goal,
            'total_hours' => $this->totalHours,
            'tasks'       => array_map(fn(TaskDTO $t) => array_merge(
                $t->toArray(),
                ['research' => $this->getResearchForTask($t->id)?->toArray()]
            ), $this->tasks),
        ];
    }

    public function getResearchForTask(string $taskId): ?ResearchResultDTO
    {
        foreach ($this->research as $result) {
            if ($result->taskId === $taskId) {
                return $result;
            }
        }
        return null;
    }
}
