<?php

namespace App\AI\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\AI\DTOs\PlanResultDTO pipeline(string $goal)
 * @method static \App\AI\DTOs\TaskDTO[]      plan(string $goal)
 * @method static \App\AI\DTOs\ResearchResultDTO research(\App\AI\DTOs\TaskDTO $task)
 *
 * @see \App\AI\AgentManager
 */
class Agent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'agent';
    }
}
