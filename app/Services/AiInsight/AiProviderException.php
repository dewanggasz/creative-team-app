<?php

namespace App\Services\AiInsight;

use RuntimeException;

/**
 * Kegagalan dari satu provider AI (atau dari semuanya).
 *
 * - getMessage() : detail teknis, hanya untuk log.
 * - $reason      : ringkasan pendek yang aman ditampilkan ke pengguna.
 */
class AiProviderException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $reason = 'gagal',
        public readonly bool $retryable = false,
        public readonly ?int $retryAfter = null,
        public readonly int $cooldown = 0,
    ) {
        parent::__construct($message);
    }
}