<?php

namespace App\Console\Commands;

use App\Services\AnthropicService;
use Illuminate\Console\Command;

class AskClaude extends Command
{
    protected $signature   = 'ai:ask {prompt? : Твій запит до Claude}';
    protected $description = 'Надіслати запит до Claude прямо з терміналу';

    public function handle(AnthropicService $anthropic): int
    {
        $prompt = $this->argument('prompt')
                  ?? $this->ask('Що запитати у Claude?');

        $this->info('⏳ Запитую Claude...');
        $this->newLine();

        $answer = $anthropic->ask($prompt);

        $this->line('<fg=cyan>Claude відповів:</>');
        $this->line('─────────────────────────────────');
        $this->line($answer);
        $this->line('─────────────────────────────────');

        return self::SUCCESS;
    }
}
