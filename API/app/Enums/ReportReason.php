<?php

namespace App\Enums;

/** Why a student or visitor reports a mistake (WEB/src/constants/learning.js → REPORT_REASONS). */
enum ReportReason: string
{
    case WrongAnswer = 'wrong_answer';
    case Spelling = 'spelling';
    case Translation = 'translation';
    case Media = 'media';
    case Other = 'other';
}
