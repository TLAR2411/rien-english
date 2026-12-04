<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'was-were',
        'title_en' => 'Past of to be: was, were',
        'title_km' => 'អតីតកាលនៃ to be៖ was, were',
        'summary' => 'Talk about the past with was and were: I was at home yesterday.',
        'sort_order' => 2,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p><strong>Was</strong> and <strong>were</strong> are the past of am, is and are.</p>
            <p>am / is → <strong>was</strong> · are → <strong>were</strong></p>
            <p>In Khmer we add a time word (<em>ម្សិលមិញ</em>) and the verb does not change. In English the verb changes too: <em>I am tired today. I was tired yesterday.</em></p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p></p></th><th><p>Positive</p></th><th><p>Negative</p></th><th><p>Question</p></th></tr>
            <tr><td><p>I / he / she / it</p></td><td><p>She was at school.</p></td><td><p>She wasn't at school.</p></td><td><p>Was she at school?</p></td></tr>
            <tr><td><p>you / we / they</p></td><td><p>They were happy.</p></td><td><p>They weren't happy.</p></td><td><p>Were they happy?</p></td></tr>
            </tbody></table>
            <p><strong>Short answers:</strong> Yes, I was. / No, I wasn't. · Yes, they were. / No, they weren't.</p>
            <p><strong>Time words:</strong> yesterday, last night, last week, two days ago, in 2020</p>
            <h2>When to use</h2>
            <ol>
            <li><p>Where someone was — <em>I was in Kampot last weekend.</em></p></li>
            <li><p>How someone or something was — <em>The food was delicious.</em></p></li>
            <li><p>Age, jobs and facts in the past — <em>My grandfather was a teacher.</em></p></li>
            <li><p>Born — <em>I was born in 2005.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ They was at the party. → ✅ They were at the party.</p></li>
            <li><p>❌ I born in Takeo. → ✅ I was born in Takeo.</p></li>
            <li><p>❌ Yesterday I am sick. → ✅ Yesterday I was sick.</p></li>
            <li><p>❌ Did you were at home? → ✅ Were you at home? — no did with was / were.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>was</strong> (I, he, she, it) និង <strong>were</strong> (you, we, they) គឺជាអតីតកាលនៃ am / is / are។</p>
            <p>ក្នុងភាសាខ្មែរ យើងគ្រាន់តែបន្ថែមពាក្យពេលវេលា។ ក្នុងភាសាអង់គ្លេស កិរិយាសព្ទក៏ត្រូវប្តូរដែរ។</p>
            <p>«ខ្ញុំកើតនៅ…» = <em>I <strong>was</strong> born in …</em></p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ I born in Takeo. → ✅ I was born in Takeo.</p></li>
            <li><p>❌ Yesterday I am sick. → ✅ Yesterday I was sick.</p></li>
            <li><p>❌ They was at the party. → ✅ They were at the party.</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I was at home last night.', 'ខ្ញុំនៅផ្ទះកាលពីយប់មិញ។'],
        ['The weather was very hot yesterday.', 'អាកាសធាតុក្តៅខ្លាំងណាស់កាលពីម្សិលមិញ។'],
        ['We were tired after the trip.', 'យើងហត់បន្ទាប់ពីការធ្វើដំណើរ។'],
        ['I was born in Kampong Cham.', 'ខ្ញុំកើតនៅកំពង់ចាម។'],
        ["She wasn't at work on Monday.", 'នាងមិនបាននៅកន្លែងធ្វើការនៅថ្ងៃច័ន្ទទេ។'],
        ['Were you busy last week?', 'តើអ្នករវល់កាលពីសប្តាហ៍មុនទេ?'],
        ['My grandfather was a farmer.', 'ជីតារបស់ខ្ញុំជាកសិករ។'],
        ["The shops weren't open on the holiday.", 'ហាងទាំងឡាយមិនបានបើកនៅថ្ងៃឈប់សម្រាកទេ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Was, were',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'I ___ at the market yesterday.',
                'options' => ['was' => true, 'were' => false, 'am' => false],
                'explanation' => 'I + was (past).',
                'explanation_km' => 'I + was (អតីតកាល)។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'My friends ___ very kind to me.',
                'options' => ['were' => true, 'was' => false, 'is' => false],
                'explanation' => 'My friends = they → were.',
                'explanation_km' => 'My friends = they → were។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => '___ the film good?',
                'options' => ['Was' => true, 'Were' => false, 'Did' => false],
                'explanation' => 'The film = it → Was …?',
                'explanation_km' => 'The film = it → Was …?',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"I born in 2008." is a correct sentence.',
                'correct' => false,
                'explanation' => 'We say: I was born in 2008.',
                'explanation_km' => 'យើងនិយាយ៖ I was born in 2008។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"They weren\'t at school last Friday." is a correct sentence.',
                'correct' => true,
                'explanation' => "They + weren't.",
                'explanation_km' => "They + weren't។",
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Were you hungry? — No, I ___.',
                'answers' => ["wasn't", 'was not'],
                'explanation' => "Short answer with I: No, I wasn't.",
                'explanation_km' => "ចម្លើយខ្លីជាមួយ I៖ No, I wasn't។",
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['Where were you last night?'],
                'explanation' => 'Question word + were + you + time.',
                'explanation_km' => 'ពាក្យសំណួរ + were + you + ពេលវេលា។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'The students was happy with the test.',
                'options' => ['The students' => false, 'was' => true, 'happy' => false, 'with the test.' => false],
                'explanation' => 'The students = they → were.',
                'explanation_km' => 'The students = they → were។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Where ___ you last Sunday?',
                'options' => ['were' => true, 'was' => false, 'did' => false],
                'explanation' => 'You + were.',
                'explanation_km' => 'You + were។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'My grandparents ___ (be) farmers.',
                'answers' => ['were'],
                'explanation' => 'My grandparents = they → were.',
                'explanation_km' => 'My grandparents = they → were។',
            ],
        ],
    ],
];
