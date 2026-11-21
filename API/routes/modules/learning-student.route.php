<?php

/*
| Student features — /api/web/student/...
| Already behind auth:api + role student (see routes/api.php).
*/

use App\Http\Controllers\Api\Learning\Student\AchievementController;
use App\Http\Controllers\Api\Learning\Student\DashboardController;
use App\Http\Controllers\Api\Learning\Student\LessonProgressController;
use App\Http\Controllers\Api\Learning\Student\LevelController;
use App\Http\Controllers\Api\Learning\Student\MistakeController;
use App\Http\Controllers\Api\Learning\Student\MyLessonController;
use App\Http\Controllers\Api\Learning\Student\PathController;
use App\Http\Controllers\Api\Learning\Student\PlacementController;
use App\Http\Controllers\Api\Learning\Student\ProgressController;
use App\Http\Controllers\Api\Learning\Student\QuizAttemptController;
use App\Http\Controllers\Api\Learning\Student\QuizController;
use App\Http\Controllers\Api\Learning\Student\SavedWordController;
use App\Http\Controllers\Api\Learning\Student\TelegramController;
use App\Http\Controllers\Api\Learning\Student\WordMatchController;
use App\Http\Controllers\Api\Learning\Student\WordReviewController;
use App\Http\Controllers\Api\Learning\Student\WritingController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', DashboardController::class);
Route::put('level', [LevelController::class, 'update'])->middleware('throttle:30,1');
// Placement test: mixed questions A1 → B1, graded on the server; the result sets the student's level
Route::get('placement', [PlacementController::class, 'show']);
Route::post('placement', [PlacementController::class, 'submit'])
    ->middleware('throttle:'.config('learning.placement.submit_per_minute').',1');

// My achievements: daily streak, lesson badges, level certificates
Route::get('achievements', [AchievementController::class, 'index']);
Route::get('certificates/{code}', [AchievementController::class, 'certificate']);

// The Learn tab: a level's lessons as a path (done, current, next)
Route::get('path', PathController::class);
Route::get('my-lessons', [MyLessonController::class, 'index']);
Route::get('progress', ProgressController::class);
Route::post('lessons/{lesson}/complete', [LessonProgressController::class, 'complete'])->middleware('throttle:30,1');
// The lesson to do after this one ("Next lesson" on the lesson's Done step)
Route::get('lessons/{lesson:slug}/next', [LessonProgressController::class, 'next']);

// Quizzes: questions without answers; answers graded on the server
Route::get('lessons/{lesson:slug}/quiz', [QuizController::class, 'show']);
Route::post('quizzes/{quiz}/submit', [QuizController::class, 'submit'])
    ->middleware('throttle:'.config('learning.quiz.submit_per_minute').',1');

// Practice my mistakes: quiz questions the student got wrong, checked on the server
Route::get('mistakes', [MistakeController::class, 'show']);
Route::post('mistakes', [MistakeController::class, 'check'])
    ->middleware('throttle:'.config('learning.mistakes.submit_per_minute').',1');

// My words: lesson words saved with ⭐
Route::get('words', [SavedWordController::class, 'index']);
Route::get('words/ids', [SavedWordController::class, 'ids']);
Route::post('words', [SavedWordController::class, 'store'])->middleware('throttle:60,1');
Route::delete('words/{word}', [SavedWordController::class, 'destroy'])->middleware('throttle:60,1');
// Daily word review: saved words come back on the day they are due ("I knew it" / "I forgot")
Route::get('words/review', [WordReviewController::class, 'show']);
Route::post('words/{word}/review', [WordReviewController::class, 'answer'])->middleware('throttle:120,1');

// Connect Telegram (Me): a one-time link to the bot, status, daily reminder on / off, disconnect
Route::get('telegram', [TelegramController::class, 'show']);
Route::post('telegram/link', [TelegramController::class, 'link'])->middleware('throttle:10,1');
Route::put('telegram/reminders', [TelegramController::class, 'reminders'])->middleware('throttle:30,1');
Route::delete('telegram', [TelegramController::class, 'destroy']);

// My Quizzes: the student's own attempts and old results
Route::get('quiz-attempts', [QuizAttemptController::class, 'index']);
Route::get('quiz-attempts/{attempt}', [QuizAttemptController::class, 'show']);

// Writing lessons: send a writing (waits for a teacher), see my writings for a lesson
// My Writing: every writing with the teacher's score + feedback
Route::get('writings', [WritingController::class, 'index']);
Route::get('writings/{writing}', [WritingController::class, 'mine']);
Route::get('lessons/{lesson:slug}/writing', [WritingController::class, 'show']);
Route::post('lessons/{lesson:slug}/writing', [WritingController::class, 'store'])
    ->middleware('throttle:'.config('learning.writing.submit_per_minute').',1');

// Vocabulary lessons: matching game (words ↔ meanings), graded on the server
Route::get('lessons/{lesson:slug}/matching', [WordMatchController::class, 'show']);
Route::post('lessons/{lesson:slug}/matching', [WordMatchController::class, 'check'])
    ->middleware('throttle:'.config('learning.matching.submit_per_minute').',1');
