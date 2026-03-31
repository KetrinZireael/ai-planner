<?php

namespace App\AI\DTOs;

class ResearchResultDTO
{
    public function __construct(
        public readonly string $taskId,
        public readonly string $summary,
        public readonly array  $steps,
        public readonly array  $tools,
        public readonly array  $challenges,
        public readonly int    $estimatedHours,
    ) {}

    public function toArray(): array
    {
        return [
            'task_id'         => $this->taskId,
            'summary'         => $this->summary,
            'steps'           => $this->steps,
            'tools'           => $this->tools,
            'challenges'      => $this->challenges,
            'estimated_hours' => $this->estimatedHours,
        ];
    }
}
