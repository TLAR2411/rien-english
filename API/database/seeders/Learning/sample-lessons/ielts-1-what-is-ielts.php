<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)
// Test facts (times, number of questions) were correct in 2026 — check ielts.org once a year.

return [
    'course' => 'ielts-preparation',

    'lesson' => [
        'skill' => 'reading',
        'slug' => 'ielts-what-is-the-ielts-test',
        'title_en' => 'Reading: What is the IELTS test?',
        'title_km' => 'ការអាន៖ តើការប្រឡង IELTS ជាអ្វី?',
        'summary' => 'Read about the four parts of the IELTS test, how long each part takes and how band scores work.',
        'sort_order' => 1,

        'content' => <<<'HTML'
            <h2>Before you read</h2>
            <p>This is the first lesson of the IELTS course. Before you practise, you need to know <strong>what is in the test</strong>.</p>
            <p>Read the text one time quickly. Then read it again slowly and look at the <strong>Words to know</strong>.</p>
            <h2>Read the text</h2>
            <h3>The IELTS test</h3>
            <p>IELTS (the International English Language Testing System) is one of the most popular English tests in the world. Universities, employers and governments in many countries use it to check a person's English.</p>
            <p>There are two versions of the test. Students who want to study at a university take <strong>IELTS Academic</strong>. People who want to work or live in another country often take <strong>IELTS General Training</strong>. The Listening and Speaking parts are the same in both versions, but the Reading and Writing parts are different. This course prepares you for IELTS Academic.</p>
            <p>The test has four parts. In <strong>Listening</strong>, you hear four recordings and answer 40 questions in about 30 minutes. In <strong>Reading</strong>, you have 60 minutes to read three long passages and answer another 40 questions. In <strong>Writing</strong>, you also have 60 minutes. Task 1 asks you to describe a graph, table, chart or diagram in at least 150 words. Task 2 is an essay of at least 250 words. Task 2 is worth twice as much as Task 1, so you should spend about 40 minutes on it.</p>
            <p>The last part is <strong>Speaking</strong>. It is a conversation with an examiner and takes 11 to 14 minutes. You answer questions about yourself, then you speak alone about a topic for up to two minutes, and finally you discuss bigger ideas with the examiner. Listening, Reading and Writing are on the same day, with no breaks between them. Speaking can be on the same day or up to a week before or after.</p>
            <p>There is no pass or fail in IELTS. Instead, you get a <strong>band score</strong> from 0 to 9 for each part. Your overall band is the average of the four scores, rounded to the nearest half band. For example, scores of 6.5, 6.5, 5.5 and 6.0 give an average of 6.125, so the overall band is 6.0. Many universities ask for an overall band of 6.0 or 6.5.</p>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការណែនាំ</h2>
            <p>មេរៀននេះពន្យល់ពីការប្រឡង IELTS៖ ផ្នែកទាំងបួន (Listening, Reading, Writing, Speaking) រយៈពេលនៃផ្នែកនីមួយៗ និងរបៀបគិតពិន្ទុ (band score ពី 0 ដល់ 9)។</p>
            <p>អានអត្ថបទជាភាសាអង់គ្លេសម្តងយ៉ាងលឿន ដើម្បីយល់អត្ថន័យទូទៅ។ បន្ទាប់មកអានម្តងទៀតយឺតៗ ហើយមើល <strong>Words to know</strong>។ ចុងក្រោយធ្វើលំហាត់។</p>
            HTML,
    ],

    // "Words to know" — shown under the text
    'words' => [
        ['version', 'one of two or more different forms of the same thing', 'ទម្រង់ / ប្រភេទ', 'There are two versions of the test.'],
        ['academic', 'about study at a university', 'ផ្នែកសិក្សា / បែបសិក្សា', 'Students take IELTS Academic.'],
        ['passage', 'a long piece of writing in a test', 'អត្ថបទអាន', 'You read three long passages.'],
        ['task', 'a piece of work you must do', 'កិច្ចការ', 'Task 2 is an essay.'],
        ['be worth', 'to have a value of', 'មានតម្លៃ / ទទួលបានពិន្ទុ', 'Task 2 is worth twice as much as Task 1.'],
        ['examiner', 'a person who listens to you and gives you a score', 'អ្នកប្រឡង / អ្នកវាយតម្លៃ', 'Speaking is a conversation with an examiner.'],
        ['band score', 'a score in IELTS, from 0 to 9', 'ពិន្ទុ IELTS (ពី 0 ដល់ 9)', 'Many universities ask for a band score of 6.5.'],
        ['average', 'the number you get when you add scores and divide by how many there are', 'មធ្យមភាគ', 'Your overall band is the average of the four scores.'],
        ['round (a number)', 'to change a number to the nearest simple number', 'បង្គត់លេខ', '6.125 is rounded to 6.0.'],
    ],

    'examples' => [
        ['Students who want to study at a university take IELTS Academic.', 'សិស្សដែលចង់សិក្សានៅសាកលវិទ្យាល័យ ប្រឡង IELTS Academic។'],
        ['Task 2 is worth twice as much as Task 1.', 'កិច្ចការទី២ មានពិន្ទុច្រើនជាងកិច្ចការទី១ ពីរដង។'],
        ['There is no pass or fail in IELTS.', 'IELTS មិនមានការជាប់ ឬធ្លាក់ទេ។'],
        ['Many universities ask for an overall band of 6.0 or 6.5.', 'សាកលវិទ្យាល័យជាច្រើនតម្រូវឱ្យមានពិន្ទុរួម 6.0 ឬ 6.5។'],
    ],

    'quiz' => [
        'title' => 'Quiz: What is the IELTS test?',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'Which version of IELTS should a student take to study at a university?',
                'options' => ['IELTS Academic' => true, 'IELTS General Training' => false, 'Both versions together' => false],
                'explanation' => 'The text says: "Students who want to study at a university take IELTS Academic."',
                'explanation_km' => 'អត្ថបទនិយាយថា សិស្សដែលចង់សិក្សានៅសាកលវិទ្យាល័យ ប្រឡង IELTS Academic។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Which parts are the same in both versions of the test?',
                'options' => ['Listening and Speaking' => true, 'Reading and Writing' => false, 'All four parts' => false],
                'explanation' => 'Listening and Speaking are the same; Reading and Writing are different.',
                'explanation_km' => 'Listening និង Speaking ដូចគ្នា ប៉ុន្តែ Reading និង Writing ខុសគ្នា។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'In the Reading test, you answer ___ questions.',
                'answers' => ['40', 'forty'],
                'explanation' => '"…answer another 40 questions." Listening also has 40 questions.',
                'explanation_km' => '«…answer another 40 questions.» ផ្នែក Listening ក៏មាន 40 សំណួរដែរ។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'About how many minutes should you spend on Writing Task 2?',
                'options' => ['40' => true, '20' => false, '60' => false],
                'explanation' => 'Writing is 60 minutes. Task 2 is worth more, so spend about 40 minutes on it and 20 on Task 1.',
                'explanation_km' => 'Writing មាន 60 នាទី។ កិច្ចការទី២ មានពិន្ទុច្រើនជាង ដូច្នេះចំណាយប្រហែល 40 នាទីលើវា។',
            ],
            [
                'type' => 'true_false',
                'prompt' => 'In Speaking Part 2, you speak alone for up to two minutes.',
                'correct' => true,
                'explanation' => '"…you speak alone about a topic for up to two minutes."',
                'explanation_km' => '«…you speak alone about a topic for up to two minutes.» — និយាយម្នាក់ឯងរហូតដល់ពីរនាទី។',
            ],
            [
                'type' => 'true_false',
                'prompt' => 'You get a short break between Listening, Reading and Writing.',
                'correct' => false,
                'explanation' => 'The text says they are on the same day, "with no breaks between them".',
                'explanation_km' => 'អត្ថបទនិយាយថា ផ្នែកទាំងបីនៅថ្ងៃតែមួយ ហើយ «គ្មានពេលសម្រាក» រវាងពួកវាទេ។',
            ],
            [
                'type' => 'true_false',
                'prompt' => 'You need a band score of 5.0 to pass IELTS.',
                'correct' => false,
                'explanation' => 'There is no pass or fail. You get a band score from 0 to 9.',
                'explanation_km' => 'IELTS មិនមានការជាប់ ឬធ្លាក់ទេ។ អ្នកទទួលបានពិន្ទុពី 0 ដល់ 9។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'A student gets Listening 7.0, Reading 6.5, Writing 6.0 and Speaking 6.5. What is the overall band?',
                'options' => ['6.5' => true, '6.0' => false, '7.0' => false],
                'explanation' => '(7.0 + 6.5 + 6.0 + 6.5) ÷ 4 = 6.5.',
                'explanation_km' => '(7.0 + 6.5 + 6.0 + 6.5) ÷ 4 = 6.5។',
            ],
        ],
    ],
];
