<?php

namespace App\AI;

use App\AI\DTOs\AgentResponseDTO;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AgentResponseParser
{
    /**
     * Парсить текстову відповідь агента в DTO.
     * Якщо JSON невалідний — повертає fallback DTO з оригінальним текстом.
     */
    public function parse(string $rawResponse): AgentResponseDTO
    {
        // Витягуємо JSON з відповіді — Claude іноді обгортає його в ```json ... ```
        $json = $this->extractJson($rawResponse);

        if ($json === null) {
            Log::warning('[Parser] JSON не знайдено, використовую fallback', [
                'raw' => $rawResponse,
            ]);

            return $this->fallback($rawResponse);
        }

        // Валідуємо структуру через Laravel Validator
        $validator = Validator::make($json, [
            'answer' => 'required|string',
            'steps'  => 'sometimes|array',
            'status' => 'required|string|in:success,error',
            'error'  => 'sometimes|nullable|string',
        ]);

        if ($validator->fails()) {
            Log::warning('[Parser] Валідація не пройшла', [
                'errors' => $validator->errors()->toArray(),
                'json'   => $json,
            ]);

            return $this->fallback($rawResponse);
        }

        return AgentResponseDTO::fromArray($json);
    }

    /**
     * Витягує JSON з рядка.
     * Обробляє три випадки:
     * 1. Чистий JSON: {"answer": "..."}
     * 2. В блоці: ```json { ... } ```
     * 3. JSON десь всередині тексту
     */
    private function extractJson(string $text): ?array
    {
        // Прибираємо ```json ... ``` обгортку
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));

        // Спробуємо розпарсити напряму
        $decoded = json_decode($clean, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Шукаємо JSON об'єкт всередині тексту
        if (preg_match('/\{.*\}/s', $clean, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function fallback(string $rawResponse): AgentResponseDTO
    {
        return new AgentResponseDTO(
            answer: $rawResponse,
            steps:  [],
            status: 'success',
            error:  null,
        );
    }
}
