<?php

namespace App\Enums;

/** A mistake report: open (new) → fixed, or ignored (not a mistake). */
enum ReportStatus: string
{
    case Open = 'open';
    case Fixed = 'fixed';
    case Ignored = 'ignored';
}
