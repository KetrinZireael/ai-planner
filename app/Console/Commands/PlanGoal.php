<?php

namespace App\Console\Commands;

use App\AI\Agents\PlannerAgent;
use Illuminate\Console\Command;

class PlanGoal extends Command
{
    protected $signature   = 'ai:plan {goal? : Ціль для планування}';
    protected $description = 'Розбити ціль на підзадачі через PlannerAgent';

    public function handle(PlannerAgent $agent): int
    {
        $goal = $this->argument('goal')
                ?? $this->ask('Яка твоя ціль?');

        $this->info('⏳ Планую...');
        $this->newLine();

        $tasks = $agent->run($goal);

        if (empty($tasks)) {
            $this->error('Не вдалось створити план.');
            return self::FAILURE;
        }

        $this->line('<fg=cyan>План:</>');
        $this->newLine();

        foreach ($tasks as $task) {
            $this->line("<fg=yellow>[{$task->priority}] {$task->title}</>");
            $this->line("    {$task->description}");
            $this->newLine();
        }

        return self::SUCCESS;
    }
}
