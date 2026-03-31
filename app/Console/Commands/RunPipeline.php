<?php

namespace App\Console\Commands;

use App\AI\AgentPipeline;
use Illuminate\Console\Command;

class RunPipeline extends Command
{
    protected $signature   = 'ai:pipeline {goal? : Ціль для планування}';
    protected $description = 'Запустити повний pipeline: Planner → Research';

    public function handle(AgentPipeline $pipeline): int
    {
        $goal = $this->argument('goal')
                ?? $this->ask('Яка твоя ціль?');

        $this->info('⏳ Запускаю pipeline...');
        $this->newLine();

        $result = $pipeline->run($goal);

        if (empty($result->tasks)) {
            $this->error('Pipeline не повернув результатів.');
            return self::FAILURE;
        }

        $this->line("<fg=cyan>Ціль:</> {$result->goal}");
        $this->line("<fg=cyan>Загальний час:</> ~{$result->totalHours} годин");
        $this->newLine();

        foreach ($result->tasks as $task) {
            $research = $result->getResearchForTask($task->id);

            $this->line("<fg=yellow>[{$task->priority}] {$task->title}</>");
            $this->line("    {$task->description}");

            if ($research) {
                $this->newLine();
                $this->line("    <fg=green>Дослідження:</> {$research->summary}");
                $this->line("    <fg=green>Час:</> ~{$research->estimatedHours} год");

                if (!empty($research->steps)) {
                    $this->line("    <fg=green>Кроки:</>");
                    foreach ($research->steps as $step) {
                        $this->line("      • {$step}");
                    }
                }

                if (!empty($research->tools)) {
                    $this->line("    <fg=green>Інструменти:</> " . implode(', ', $research->tools));
                }
            }

            $this->newLine();
        }

        return self::SUCCESS;
    }
}
