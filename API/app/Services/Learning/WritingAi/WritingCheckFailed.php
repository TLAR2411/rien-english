<?php

namespace App\Services\Learning\WritingAi;

use RuntimeException;
use Throwable;

/**
 * The AI could not check a writing (no key, network, refusal, bad answer …).
 * `retryable`: trying again later may work (network, busy server, rate limit).
 */
class WritingCheckFailed extends RuntimeException
{
    public function __construct(string $message, public readonly bool $retryable = false, ?Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }
}
