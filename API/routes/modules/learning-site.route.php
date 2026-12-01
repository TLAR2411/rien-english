<?php

/*
| Public website — /api/web/site/...
| No login: visitors read published lessons for free (PLAN.md golden rule 4).
| Only Lesson::visible() lessons are returned, and never quiz answers.
*/

use App\Http\Controllers\Api\Learning\Site\HomeController;
use App\Http\Controllers\Api\Learning\Site\LessonController;
use App\Http\Controllers\Api\Learning\Site\LevelController;
use App\Http\Controllers\Api\Learning\Site\ReportController;
use App\Http\Controllers\Api\Learning\Site\TypingFightController;
use Illuminate\Support\Facades\Route;

Route::get('home', HomeController::class);
Route::get('levels', LevelController::class);
Route::get('lessons', [LessonController::class, 'index']);
Route::get('lessons/{lesson:slug}', [LessonController::class, 'show']);

// Typing Fight for visitors (T83): try the game against the computer, nothing is saved
Route::get('games/typing-fight', [TypingFightController::class, 'show']);
Route::post('games/typing-fight', [TypingFightController::class, 'start'])
    ->middleware('throttle:'.config('learning.typing_fight.guest_start_per_minute').',1,guest-typing-fight');
// Question mode (T87): check one answer (the right answers come sealed with the round)
Route::post('games/typing-fight/answer', [TypingFightController::class, 'answer'])
    ->middleware('throttle:'.config('learning.typing_fight.answer_per_minute').',1,guest-typing-fight-answer');

// "Report a mistake" on a lesson or a quiz question (visitors too; a logged-in user is saved as the sender)
// Limit: config learning.reports.per_minute (the "mistake-reports" limiter in AppServiceProvider)
Route::post('reports', [ReportController::class, 'store'])->middleware('throttle:mistake-reports');
