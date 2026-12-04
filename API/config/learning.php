<?php

/*
|--------------------------------------------------------------------------
| Learning platform settings
|--------------------------------------------------------------------------
| One place for the values you may want to change later.
*/

return [

    // Languages of the website screens (buttons, menus). A user's choice is saved in users.locale.
    'interface_locales' => ['km', 'en'],

    // Levels created by LevelSeeder (code => English / Khmer name).
    // LevelSeeder also creates one free course per level (e.g. A1 "English for Beginners").
    'levels' => [
        'A1' => ['name' => 'Beginner', 'name_km' => 'កម្រិតដំបូង'],
        'A2' => ['name' => 'Elementary', 'name_km' => 'កម្រិតបឋម'],
        'B1' => ['name' => 'Intermediate', 'name_km' => 'កម្រិតមធ្យម'],
        'B2' => ['name' => 'Upper Intermediate', 'name_km' => 'កម្រិតមធ្យមខ្ពស់'],
        'C1' => ['name' => 'Advanced', 'name_km' => 'កម្រិតខ្ពស់'],
    ],

    'quiz' => [
        // % needed to pass a new quiz (each quiz can change its own)
        'pass_score' => 70,
        // Stars on the result page: 3 stars from this %, 2 stars = passed, 1 star from this %
        'three_stars' => 90,
        'one_star' => 50,
        // Quiz submits allowed per minute for one student (stops answer-guessing scripts)
        'submit_per_minute' => (int) env('QUIZ_SUBMIT_PER_MINUTE', 10),
        // T89: check each answer right away (Admin → Settings can change it; this is the default)
        'check_each_answer' => true,
        // Answer checks allowed per minute for one student
        'check_per_minute' => (int) env('QUIZ_CHECK_PER_MINUTE', 60),
    ],

    'mistakes' => [
        // "Practice my mistakes": questions in one round (the oldest mistakes first),
        // and rounds one student may check per minute
        'per_round' => 10,
        'submit_per_minute' => (int) env('MISTAKES_SUBMIT_PER_MINUTE', 10),
    ],

    'words' => [
        // "My words": most words one student can save with ⭐
        'max_saved' => 2000,
        // Daily review: days a word waits after each "I knew it" in a row
        // (1st time 1 day, then 3, 7, 14, then always 30). "I forgot" → tomorrow.
        'review_days' => [1, 3, 7, 14, 30],
        // Most words in one day's review (the rest wait for the next round)
        'review_per_day' => 30,
    ],

    'placement' => [
        // A level counts as "known" from this % of its questions right.
        // The suggested starting level is the first level not known yet.
        'pass_percent' => 60,
        // Placement tests one student may send per minute
        'submit_per_minute' => (int) env('PLACEMENT_SUBMIT_PER_MINUTE', 5),
    ],

    'writing' => [
        // Writings one student may send per minute
        'submit_per_minute' => (int) env('WRITING_SUBMIT_PER_MINUTE', 5),
        // Longest writing accepted (characters) and the highest word target a teacher can set
        'max_length' => 20000,
        'max_words' => 2000,
        // Most checklist items on one writing task
        'checklist_max' => 10,
        // Longest teacher feedback (characters)
        'feedback_max_length' => 5000,

        // AI check right after a student sends a writing (T35c). The teacher's score stays final.
        //   driver: fake = sample result, no AI, free (for testing) · claude = real check · off = no AI check
        //   The API key is ANTHROPIC_API_KEY in .env (never in code).
        'ai' => [
            'driver' => env('WRITING_AI_DRIVER', 'fake'),
            'model' => env('WRITING_AI_MODEL', 'claude-haiku-5-5'),
            'effort' => env('WRITING_AI_EFFORT', 'low'),
            // AI checks one student may get per day (keeps the cost under control)
            'daily_limit' => (int) env('WRITING_AI_DAILY_LIMIT', 10),
            // Seconds to wait for the AI before giving up
            'timeout' => 90,
        ],
    ],

    'matching' => [
        // Matching game of a vocabulary lesson: pairs per game (random words when there are more),
        // fewest words a lesson needs for the game, games one student may check per minute
        'max_pairs' => 8,
        'min_words' => 3,
        'submit_per_minute' => (int) env('MATCHING_SUBMIT_PER_MINUTE', 10),
    ],

    'typing_fight' => [
        // Typing Fight game (T79). On / off, round seconds and computer speeds are in
        // Admin → Settings; these are the defaults when a setting is missing.
        'defaults' => [
            'enabled' => true,
            'round_seconds' => 90,
            'cpu_wpm' => ['easy' => 20, 'normal' => 30, 'hard' => 45],
            // Paragraph mode (T86): the time is enough to type the paragraph at this many words a minute
            'paragraph_wpm' => 15,
            // Question mode (T87): seconds to answer one question
            'question_seconds' => 15,
        ],
        // Allowed range for the round time (seconds)
        'round_seconds_min' => 30,
        'round_seconds_max' => 300,
        // Words in one game, and the fewest lesson words before the built-in list fills the rest
        'words_per_game' => 40,
        'min_lesson_words' => 20,
        // Fewest words a topic needs before students can choose it (T85)
        'min_topic_words' => 5,
        // Only plain words: letters a–z, 2–12 letters (no spaces, no "rice field")
        'word_pattern' => '/^[a-z]{2,12}$/',
        // The computer (T80): chance of a wrong letter by speed, and short rests (milliseconds)
        'cpu_miss_chance' => ['easy' => 0.10, 'normal' => 0.07, 'hard' => 0.04],
        'cpu_rest_ms' => ['start' => 700, 'after_word' => 450, 'after_mistake' => 150],
        // Anti-cheat (T80): a word typed faster than this per letter is refused (35 ms ≈ 340 words a minute),
        // keys may not be later than the time that really passed (+ this much, for a slow internet)
        'min_ms_per_letter' => 35,
        'late_slack_ms' => 5000,
        // Most keys in one game, games one student may start / finish per minute
        'max_keys' => 3000,
        'start_per_minute' => (int) env('TYPING_FIGHT_START_PER_MINUTE', 20),
        'submit_per_minute' => (int) env('TYPING_FIGHT_SUBMIT_PER_MINUTE', 10),
        // Visitors without login (T83): rounds one visitor (internet address) may start per minute
        'guest_start_per_minute' => (int) env('TYPING_FIGHT_GUEST_START_PER_MINUTE', 10),
        // Paragraph mode (T86): HP lost for a wrong key (Easy / Normal / Hard), allowed paragraph
        // (letters to type, spaces included), most paragraphs in one topic, extra seconds to start reading
        'paragraph_hit' => ['easy' => 2, 'normal' => 4, 'hard' => 6],
        'paragraph_letters_min' => 40,
        'paragraph_letters_max' => 400,
        'paragraph_wpm_min' => 5,
        'paragraph_wpm_max' => 60,
        'max_paragraphs' => 20,
        'paragraph_extra_seconds' => 5,
        // English letters, spaces and . , ! ? ' " : ; - only (no numbers: write "ten", not "10").
        // Curly quotes ’ “ ” are allowed: the game makes them plain (students type ' and ")
        'paragraph_pattern' => "/^[A-Za-z\\s.,!?'‘’\"“”:;-]+$/u",
        // Paragraphs for Mixed when no topic has one
        'fallback_paragraphs' => [
            'My name is Dara. I live in a small village with my family. Every day I go to school by bicycle. I want to learn English to talk with people from other countries.',
            'Today is Sunday. I help my mother cook rice and soup. In the afternoon I read a book and play football with my friends. In the evening we eat together.',
            'Learning English is not hard if you practice every day. Read a little, write a little and speak a little. Make mistakes and learn from them.',
        ],
        // Question mode (T87): a question with 3 answers, one is right. Questions in one round, HP a right
        // answer takes from the computer (20 = 5 right answers knock it out), HP a wrong answer or time up
        // costs the student (Easy / Normal / Hard), allowed question time (seconds), fewest questions a topic
        // needs before students can choose it, most questions in one topic.
        // Answers: English letters, space, ' and - (the game keyboard), 1–30 letters.
        // An answer is on time until question time + this much (the pause after an answer, a slow internet).
        'questions_per_game' => 10,
        'question_damage' => 20,
        'question_hit' => ['easy' => 15, 'normal' => 20, 'hard' => 25],
        'question_seconds_min' => 5,
        'question_seconds_max' => 60,
        'min_topic_questions' => 5,
        'max_questions' => 50,
        'question_max_length' => 150,
        'answer_pattern' => "/^[A-Za-z][A-Za-z' -]{0,29}$/",
        'answer_slack_ms' => 8000,
        'answer_per_minute' => (int) env('TYPING_FIGHT_ANSWER_PER_MINUTE', 60),
        // Questions for Mixed when the topics have too few: [question, right answer, wrong, wrong]
        'fallback_questions' => [
            ['What do you drink when you are thirsty?', 'water', 'rice', 'chair'],
            ['Which animal says "meow"?', 'cat', 'dog', 'cow'],
            ['What color is the sky on a sunny day?', 'blue', 'green', 'black'],
            ['Where do students learn?', 'school', 'market', 'hospital'],
            ['How many days are in one week?', 'seven', 'five', 'ten'],
            ['What do you use to write?', 'pen', 'cup', 'shoe'],
            ['Who is your mother\'s mother?', 'grandmother', 'sister', 'aunt'],
            ['Which one is a fruit?', 'mango', 'carrot', 'bread'],
            ['What do you wear on your feet?', 'shoes', 'hat', 'gloves'],
            ['When do you eat breakfast?', 'in the morning', 'at night', 'at noon'],
            ['Which word means the opposite of "hot"?', 'cold', 'big', 'fast'],
            ['What is the capital city of Cambodia?', 'Phnom Penh', 'Siem Reap', 'Battambang'],
        ],
        // Play with a friend (T81, T82): a room closes this many minutes after it is made
        'room_minutes' => 10,
        // Games started but never finished are deleted after this many days
        'unfinished_days' => 2,
        // Built-in words when a level has too few lesson words (word => Khmer meaning)
        'fallback_words' => [
            'family' => 'គ្រួសារ', 'mother' => 'ម្តាយ', 'father' => 'ឪពុក', 'school' => 'សាលារៀន',
            'book' => 'សៀវភៅ', 'water' => 'ទឹក', 'rice' => 'បាយ', 'friend' => 'មិត្តភក្តិ',
            'house' => 'ផ្ទះ', 'teacher' => 'គ្រូបង្រៀន', 'happy' => 'សប្បាយចិត្ត', 'morning' => 'ពេលព្រឹក',
            'market' => 'ផ្សារ', 'river' => 'ទន្លេ', 'apple' => 'ផ្លែប៉ោម', 'chair' => 'កៅអី',
            'small' => 'តូច', 'dog' => 'ឆ្កែ', 'cat' => 'ឆ្មា', 'kitchen' => 'ផ្ទះបាយ',
            'yesterday' => 'ម្សិលមិញ', 'weather' => 'អាកាសធាតុ', 'village' => 'ភូមិ', 'travel' => 'ធ្វើដំណើរ',
            'cheap' => 'ថោក', 'hospital' => 'មន្ទីរពេទ្យ', 'bicycle' => 'កង់', 'beautiful' => 'ស្អាត',
            'hungry' => 'ឃ្លាន', 'birthday' => 'ថ្ងៃកំណើត', 'homework' => 'កិច្ចការផ្ទះ', 'culture' => 'វប្បធម៌',
            'future' => 'អនាគត', 'success' => 'ជោគជ័យ', 'journey' => 'ដំណើរ', 'knowledge' => 'ចំណេះដឹង',
            'education' => 'ការអប់រំ', 'technology' => 'បច្ចេកវិទ្យា', 'compare' => 'ប្រៀបធៀប', 'improve' => 'កែលម្អ',
        ],
    ],

    'speaking' => [
        // Speaking practice (T97): the student hears a sentence, records it, and gets a score
        // for each word. Laravel sends the recording to the scoring service and saves the result.
        //   driver: browser = free (T104): the browser's speech recognition writes down the words and
        //             Laravel compares them with the sentence (Chrome, Edge, Safari, Android; not Firefox)
        //           azure = real scoring of each sound by Azure Pronunciation Assessment (needs
        //             AZURE_SPEECH_KEY and AZURE_SPEECH_REGION in .env; without them it works like browser)
        //           fake = sample scores, free (for testing the screens) · off = students can only listen
        'driver' => env('SPEAKING_DRIVER', 'browser'),
        // Language of the sentences (Azure language code)
        'language' => 'en-US',
        // Recordings one student may send per minute, and per day (keeps the Azure cost under control)
        'submit_per_minute' => (int) env('SPEAKING_SUBMIT_PER_MINUTE', 10),
        'daily_limit' => (int) env('SPEAKING_DAILY_LIMIT', 60),
        // Biggest recording accepted (KB). The browser sends a 16 kHz mono WAV: 15 seconds ≈ 470 KB.
        'max_kb' => 1024,
        'max_seconds' => 15,
        // Word colors: green from this score, yellow from this score, red below
        'good_score' => 80,
        'ok_score' => 60,
        // Seconds to wait for Azure before giving up
        'timeout' => 20,
        // Longest sentence a teacher can add (letters)
        'sentence_max_length' => 200,
    ],

    'reports' => [
        // "Report a mistake": reports one person (or one internet address) may send per minute,
        // and the longest message (characters)
        'per_minute' => (int) env('REPORT_PER_MINUTE', 5),
        'message_max_length' => 1000,
    ],

    'progress' => [
        // Quiz tries shown in the "Scores over time" chart (the newest ones)
        'chart_attempts' => 30,
    ],

    'motivation' => [
        // A badge when the student has finished this many lessons
        'lesson_badges' => [1, 5, 10, 25, 50, 100],
        // Days the streak looks back (the longest streak counts inside this window)
        'streak_window_days' => 400,
        // Today's goal on the student's Home tab: lessons to finish each day
        'daily_goal' => 2,
    ],

    'dashboard' => [
        // "New sign-ups", "active students" and "quizzes taken" count the last N days
        'recent_days' => 7,
        // Days shown in the "Activity" chart (quiz tries + sign-ups per day)
        'activity_days' => 14,
        // How many lessons the "Most popular lessons" list shows
        'popular_lessons' => 5,
    ],

    // Longest lesson text accepted (characters of HTML, per language)
    'lesson_max_length' => 200000,

    // Files teachers upload (audio for lessons/examples, images in lesson text).
    // Saved on this disk under `folder` (run `php artisan storage:link` once).
    'uploads' => [
        'disk' => 'public',
        'folder' => 'learning',
        'types' => [
            'audio' => ['mimes' => ['mp3'], 'max_kb' => 10 * 1024],
            'image' => ['mimes' => ['jpg', 'jpeg', 'png', 'webp'], 'max_kb' => 2 * 1024],
        ],
        // Images are made smaller when uploaded (faster pages on phones):
        // at most this many pixels wide / high, saved as WebP with this quality (0–100)
        'image_max_size' => 1600,
        'image_quality' => 80,
    ],

    // Rows per page in admin lists
    'per_page' => 25,

];
