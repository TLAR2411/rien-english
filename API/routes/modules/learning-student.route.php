<?php

/*
| Student features — /api/web/student/...
| Already behind auth:api + role student (see routes/api.php).
*/

use App\Http\Controllers\Api\Learning\Student\AchievementController;
use App\Http\Controllers\Api\Learning\Student\DashboardController;
use App\Http\Controllers\Api\Learning\Student\FightRoomController;
use App\Http\Controllers\Api\Learning\Student\LessonProgressController;
use App\Http\Controllers\Api\Learning\Student\LessonSearchController;
use App\Http\Controllers\Api\Learning\Student\LevelController;
use App\Http\Controllers\Api\Learning\Student\MistakeController;
use App\Http\Controllers\Api\Learning\Student\MyLessonController;
use App\Http\Controllers\Api\Learning\Student\PathController;
use App\Http\Controllers\Api\Learning\Student\PlacementController;
use App\Http\Controllers\Api\Learning\Student\PracticeController;
use App\Http\Controllers\Api\Learning\Student\ProgressController;
use App\Http\Controllers\Api\Learning\Student\QuizAttemptController;
use App\Http\Controllers\Api\Learning\Student\QuizController;
use App\Http\Controllers\Api\Learning\Student\SavedWordController;
use App\Http\Controllers\Api\Learning\Student\SpeakingController;
use App\Http\Controllers\Api\Learning\Student\TelegramController;
use App\Http\Controllers\Api\Learning\Student\TypingFightController;
use App\Http\Controllers\Api\Learning\Student\WordMatchController;
use App\Http\Controllers\Api\Learning\Student\WordReviewController;
use App\Http\Controllers\Api\Learning\Student\WritingController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', DashboardController::class);
Route::put('level', [LevelController::class, 'update'])->middleware('throttle:30,1,student-level');
// Placement test: mixed questions A1 → B1, graded on the server; the result sets the student's level
Route::get('placement', [PlacementController::class, 'show']);
Route::post('placement', [PlacementController::class, 'submit'])
    ->middleware('throttle:'.config('learning.placement.submit_per_minute').',1,placement-submit');

// My achievements: daily streak, lesson badges, level certificates
Route::get('achievements', [AchievementController::class, 'index']);
Route::get('certificates/{code}', [AchievementController::class, 'certificate']);

// The Learn tab: a level's lessons as a path (done, current, next)
Route::get('path', PathController::class);
// Search in the Learn tab (T92): lessons of every level by title, optionally one skill
Route::get('lessons/search', LessonSearchController::class)->middleware('throttle:60,1,lesson-search');
Route::get('my-lessons', [MyLessonController::class, 'index']);
Route::get('progress', ProgressController::class);
Route::post('lessons/{lesson}/complete', [LessonProgressController::class, 'complete'])->middleware('throttle:30,1,lesson-complete');
// The lesson to do after this one ("Next lesson" on the lesson's Done step)
Route::get('lessons/{lesson:slug}/next', [LessonProgressController::class, 'next']);

// Quizzes: questions without answers; answers graded on the server
Route::get('lessons/{lesson:slug}/quiz', [QuizController::class, 'show']);
Route::post('quizzes/{quiz}/submit', [QuizController::class, 'submit'])
    ->middleware('throttle:'.config('learning.quiz.submit_per_minute').',1,quiz-submit');
// T89: check one answer right away (the first check of a question is locked and scored at submit)
Route::post('quizzes/{quiz}/check', [QuizController::class, 'check'])
    ->middleware('throttle:'.config('learning.quiz.check_per_minute').',1,quiz-check');

// Practice my mistakes: quiz questions the student got wrong, checked on the server
Route::get('mistakes', [MistakeController::class, 'show']);
Route::post('mistakes', [MistakeController::class, 'check'])
    ->middleware('throttle:'.config('learning.mistakes.submit_per_minute').',1,mistakes-submit');

// The Practice tab (T91): what is waiting in each practice (words to review, mistakes, saved words, game)
Route::get('practice', PracticeController::class);

// Speaking practice (T97): hear a sentence, record it, Laravel gets the scores from Azure and saves them
Route::get('speaking', [SpeakingController::class, 'index'])->middleware('throttle:60,1,speaking');
Route::post('speaking/{sentence}', [SpeakingController::class, 'store'])
    ->whereNumber('sentence')
    ->middleware('throttle:'.config('learning.speaking.submit_per_minute').',1,speaking-submit');
// Browser mode (T104, free): the words the browser heard, compared with the sentence by Laravel
Route::post('speaking/{sentence}/heard', [SpeakingController::class, 'heard'])
    ->whereNumber('sentence')
    ->middleware('throttle:'.config('learning.speaking.submit_per_minute').',1,speaking-heard');

// My words: lesson words saved with ⭐
Route::get('words', [SavedWordController::class, 'index']);
Route::get('words/ids', [SavedWordController::class, 'ids']);
Route::post('words', [SavedWordController::class, 'store'])->middleware('throttle:60,1,saved-words');
Route::delete('words/{word}', [SavedWordController::class, 'destroy'])->middleware('throttle:60,1,saved-words');
// Daily word review: saved words come back on the day they are due ("I knew it" / "I forgot")
Route::get('words/review', [WordReviewController::class, 'show']);
Route::post('words/{word}/review', [WordReviewController::class, 'answer'])->middleware('throttle:120,1,word-review');

// Connect Telegram (Me): a one-time link to the bot, status, daily reminder on / off, disconnect
Route::get('telegram', [TelegramController::class, 'show']);
Route::post('telegram/link', [TelegramController::class, 'link'])->middleware('throttle:10,1,telegram-link');
Route::put('telegram/reminders', [TelegramController::class, 'reminders'])->middleware('throttle:30,1,telegram-reminders');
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
    ->middleware('throttle:'.config('learning.writing.submit_per_minute').',1,writing-submit');

// Games: Typing Fight against the computer (T79, T80) — choose screen, start a game, send the keys typed
// (the result is worked out on the server)
Route::get('games/typing-fight', [TypingFightController::class, 'show'])->middleware('throttle:30,1,typing-fight');
Route::post('games/typing-fight', [TypingFightController::class, 'start'])
    ->middleware('throttle:'.config('learning.typing_fight.start_per_minute').',1,typing-fight-start');
// Question mode (T87): one answer at a time, checked at once
Route::post('games/typing-fight/{game}/answer', [TypingFightController::class, 'answer'])
    ->whereNumber('game')
    ->middleware('throttle:'.config('learning.typing_fight.answer_per_minute').',1,typing-fight-answer');
Route::post('games/typing-fight/{game}/finish', [TypingFightController::class, 'finish'])
    ->whereNumber('game')
    ->middleware('throttle:'.config('learning.typing_fight.submit_per_minute').',1,typing-fight-finish');

// Typing Fight with a friend (T82): rooms joined with a 6-letter code; Laravel checks every word
Route::post('games/rooms', [FightRoomController::class, 'store'])->middleware('throttle:10,1,fight-room-create');
Route::prefix('games/rooms/{room}')->where(['room' => '[A-Za-z0-9]{6}'])->group(function () {
    Route::get('/', [FightRoomController::class, 'show'])->middleware('throttle:90,1,fight-room-show');
    Route::post('join', [FightRoomController::class, 'join'])->middleware('throttle:20,1,fight-room-join');
    Route::post('ready', [FightRoomController::class, 'ready'])->middleware('throttle:30,1,fight-room-ready');
    Route::post('words', [FightRoomController::class, 'word'])->middleware('throttle:150,1,fight-room-word');
    Route::post('ping', [FightRoomController::class, 'ping'])->middleware('throttle:30,1,fight-room-ping');
    Route::post('time-up', [FightRoomController::class, 'timeUp'])->middleware('throttle:20,1,fight-room-time-up');
    Route::post('claim', [FightRoomController::class, 'claim'])->middleware('throttle:20,1,fight-room-claim');
    Route::post('rematch', [FightRoomController::class, 'rematch'])->middleware('throttle:20,1,fight-room-rematch');
    Route::post('leave', [FightRoomController::class, 'leave'])->middleware('throttle:20,1,fight-room-leave');
});

// Vocabulary lessons: matching game (words ↔ meanings), graded on the server
Route::get('lessons/{lesson:slug}/matching', [WordMatchController::class, 'show']);
Route::post('lessons/{lesson:slug}/matching', [WordMatchController::class, 'check'])
    ->middleware('throttle:'.config('learning.matching.submit_per_minute').',1,matching-submit');
