<?php

namespace App\Enums;

/** AI check of a writing. No status (null) = not checked by AI. */
enum WritingAiStatus: string
{
    case Checking = 'checking';
    case Done = 'done';
    case Failed = 'failed';
}
