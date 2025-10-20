<?php

namespace App\DTOs;

/**
 * Data Transfer Object for typing test results.
 * Encapsulates all data needed to create a typing test result.
 */
class ResultData
{
    public function __construct(
        public readonly int $passageId,
        public readonly float $wpm,
        public readonly float $accuracy,
        public readonly int $durationMs,
        public readonly ?array $keystrokes,
        public readonly string $sourceIp,
        public readonly string $userAgent,
    ) {}

    /**
     * Create ResultData from validated request data and additional context.
     */
    public static function fromRequest(array $validated, string $sourceIp, string $userAgent): self
    {
        return new self(
            passageId: $validated['passage_id'],
            wpm: $validated['wpm'],
            accuracy: $validated['accuracy'],
            durationMs: $validated['duration_ms'],
            keystrokes: $validated['keystrokes'] ?? null,
            sourceIp: $sourceIp,
            userAgent: $userAgent,
        );
    }

    /**
     * Convert to array format for database insertion.
     */
    public function toArray(): array
    {
        return [
            'passage_id' => $this->passageId,
            'wpm' => $this->wpm,
            'accuracy' => $this->accuracy,
            'duration_ms' => $this->durationMs,
            'keystrokes' => $this->keystrokes,
            'source_ip' => $this->sourceIp,
            'user_agent' => $this->userAgent,
        ];
    }
}
