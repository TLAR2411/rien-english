<?php

namespace App\Services\Learning\Speaking;

use RuntimeException;
use Throwable;

/**
 * A recording could not be scored. `reason` says why, so the page can show a simple message:
 *   not_heard     = no speech was heard (too quiet, too short) — the student tries again
 *   not_set_up    = no Azure key / region, or the key is wrong — the owner must fix .env
 *   busy          = Azure is busy or cannot be reached — try again in a minute
 */
class SpeakingFailed extends RuntimeException
{
    public const NOT_HEARD = 'not_heard';

    public const NOT_SET_UP = 'not_set_up';

    public const BUSY = 'busy';

    public function __construct(string $message, public readonly string $reason, ?Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }
}
