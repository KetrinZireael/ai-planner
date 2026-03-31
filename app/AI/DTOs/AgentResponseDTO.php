<?php

namespace App\AI\DTOs;

class AgentResponseDTO
{
    public function __construct(
        public readonly string $answer,
        public readonly array  $steps,
        public readonly string $status,
        public readonly ?string $error = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            answer: $data['answer'],
            steps:  $data['steps'] ?? [],
            status: $data['status'],
            error:  $data['error'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'answer' => $this->answer,
            'steps'  => $this->steps,
            'status' => $this->status,
            'error'  => $this->error,
        ];
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'success';
    }
}
