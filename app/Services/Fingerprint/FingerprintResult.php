<?php

namespace App\Services\Fingerprint;

class FingerprintResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly ?string $template = null,
        public readonly ?int $matchedId = null,
        public readonly ?string $matchedType = null,
        public readonly ?int $score = null,
        public readonly array $raw = []
    ) {}

    public static function success(
        string $message,
        ?string $template = null,
        ?int $matchedId = null,
        ?string $matchedType = null,
        ?int $score = null,
        array $raw = []
    ): self {
        return new self(
            success: true,
            message: $message,
            template: $template,
            matchedId: $matchedId,
            matchedType: $matchedType,
            score: $score,
            raw: $raw
        );
    }

    public static function failure(string $message, array $raw = []): self
    {
        return new self(
            success: false,
            message: $message,
            raw: $raw
        );
    }
}
