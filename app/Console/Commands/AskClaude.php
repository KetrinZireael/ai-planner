<?php

namespace App\Console\Commands;

use App\AI\AgentService;
use App\AI\Tools\ToolDispatcher;
use Illuminate\Console\Command;

class AskClaude extends Command
{
    protected $signature   = 'ai:ask {prompt? : Твій запит до Claude}';
    protected $description = 'Запустити агента з agentic loop';

    public function handle(AgentService $agent): int
    {
        $prompt = $this->argument('prompt')
                  ?? $this->ask('Що запитати у Claude?');

        $this->info('⏳ Запускаю агента...');
        $this->newLine();

        $answer = $agent->run(
            prompt: $prompt,
            tools: app(ToolDispatcher::class)->getToolSchemas(),
        );

        $this->line('<fg=cyan>Агент відповів:</>');
        $this->line('─────────────────────────────────');
        $this->line($answer);
        $this->line('─────────────────────────────────');

        return self::SUCCESS;
    }
}
