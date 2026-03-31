<?php

namespace App\Console\Commands;

use App\AI\AgentService;
use App\AI\Tools\ToolDispatcher;
use Illuminate\Console\Command;

class AskClaude extends Command
{
    protected $signature   = 'ai:ask {prompt? : Твій запит до Claude}';
    protected $description = 'Запустити агента';

    public function handle(AgentService $agent, ToolDispatcher $dispatcher): int
    {
        $prompt = $this->argument('prompt')
                  ?? $this->ask('Що запитати у Claude?');

        $this->info('⏳ Запускаю агента...');
        $this->newLine();

        $result = $agent->run(
            prompt: $prompt,
            tools:  $dispatcher->getToolSchemas(),
        );

        $this->line('<fg=cyan>Відповідь:</>');
        $this->line('─────────────────────────────────');
        $this->line($result->answer);

        if (!empty($result->steps)) {
            $this->newLine();
            $this->line('<fg=yellow>Кроки:</>');
            foreach ($result->steps as $i => $step) {
                $this->line("  " . ($i + 1) . ". {$step}");
            }
        }

        if (!$result->isSuccessful()) {
            $this->newLine();
            $this->error('Помилка: ' . $result->error);
        }

        $this->line('─────────────────────────────────');

        return self::SUCCESS;
    }
}
