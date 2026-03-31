<?php

namespace App\AI\Tools;

class ToolDispatcher
{
    /**
     * Повертає JSON Schema всіх інструментів для передачі в API.
     */
    public function getToolSchemas(): array
    {
        return [
            [
                'name'         => 'getCurrentDate',
                'description'  => 'Повертає поточну дату у форматі YYYY-MM-DD.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => (object)[],
                ],
            ],
            [
                'name'         => 'calculate',
                'description'  => 'Обчислює математичний вираз. Приклад: "2 + 2", "100 * 365".',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'expression' => [
                            'type'        => 'string',
                            'description' => 'Математичний вираз для обчислення.',
                        ],
                    ],
                    'required' => ['expression'],
                ],
            ],
        ];
    }

    /**
     * Викликає потрібний інструмент по імені від Claude.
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
        return now()->format('Y-m-d');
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
