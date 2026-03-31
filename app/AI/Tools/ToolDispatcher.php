<?php

namespace App\AI\Tools;

class ToolDispatcher
{
    /**
     * Викликає потрібний інструмент по імені від Claude.
     * Повертає результат як рядок.
     */
    public function dispatch(string $toolName, array $input): string
    {
        return match($toolName) {
            'getCurrentDate' => $this->getCurrentDate(),
            'calculate'      => $this->calculate($input['expression']),
            default          => "Інструмент '$toolName' не знайдено.",
        };
    }

    private function getCurrentDate(): string
    {
        return now()->format('Y-m-d'); // 2026-03-31
    }

    private function calculate(string $expression): string
    {
        if (!preg_match('/^[0-9+\-*\/().\s]+$/', $expression)) {
            return 'Помилка: недозволені символи у виразі.';
        }

        try {
            $result = eval("return ({$expression});");
            return (string) $result;
        } catch (\Throwable $e) {
            return 'Помилка обчислення: ' . $e->getMessage();
        }
    }
}
