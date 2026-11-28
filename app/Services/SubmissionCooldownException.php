<?php

namespace App\Services;

use RuntimeException;

/**
 * Thrown when a participant attempts to submit again before the per-minute
 * submission cooldown window has elapsed.
 */
class SubmissionCooldownException extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct(
            "Você deve esperar pelo menos um minuto para enviar outra submissão. Tente novamente em {$retryAfterSeconds}s."
        );
    }
}
