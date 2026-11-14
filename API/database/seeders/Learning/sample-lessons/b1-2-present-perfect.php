<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-real-life',

    'lesson' => [
        'slug' => 'present-perfect',
        'title_en' => 'Present Perfect',
        'title_km' => 'បច្ចុប្បន្នកាលពេញលេញ (Present Perfect)',
        'summary' => 'Talk about life experience and past actions that matter now: I have been to Thailand.',
        'sort_order' => 2,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use the <strong>Present Perfect</strong> to connect the past with now. We do not say exactly <em>when</em> it happened.</p>
            <h2>Form</h2>
            <p><strong>have / has + past participle</strong> (the 3rd form of the verb)</p>
            <table><tbody>
            <tr><th><p></p></th><th><p>Positive</p></th><th><p>Negative</p></th><th><p>Question</p></th></tr>
            <tr><td><p>I / you / we / they</p></td><td><p>I have (I've) finished.</p></td><td><p>I haven't finished.</p></td><td><p>Have you finished?</p></td></tr>
            <tr><td><p>he / she / it</p></td><td><p>She has (she's) finished.</p></td><td><p>She hasn't finished.</p></td><td><p>Has she finished?</p></td></tr>
            </tbody></table>
            <p><strong>Past participles:</strong> work → worked · go → gone / been · see → seen · eat → eaten · do → done · write → written · take → taken · be → been</p>
            <h2>When to use</h2>
            <ol>
            <li><p>Life experience (ever / never) — <em>Have you ever eaten durian? I have never been to Japan.</em></p></li>
            <li><p>A past action with a result now — <em>I have lost my keys.</em> (I can't open the door now.)</p></li>
            <li><p>Recent news (just / already / yet) — <em>She has just arrived. Have you done your homework yet?</em></p></li>
            <li><p>From the past until now (for / since) — <em>I have lived here for five years / since 2020.</em></p></li>
            </ol>
            <p><strong>for</strong> + a length of time (for two hours, for ten years) · <strong>since</strong> + a starting point (since Monday, since 2019)</p>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ I have seen him yesterday. → ✅ I saw him yesterday. — with a finished time, use Past Simple.</p></li>
            <li><p>❌ She have finished. → ✅ She has finished.</p></li>
            <li><p>❌ I live here since 2018. → ✅ I have lived here since 2018.</p></li>
            <li><p>❌ I have went there. → ✅ I have gone / been there.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>have / has + កិរិយាសព្ទទម្រង់ទី៣</strong> ភ្ជាប់អតីតកាលទៅបច្ចុប្បន្ន ដោយមិននិយាយពីពេលវេលាច្បាស់លាស់។</p>
            <p>ប្រើសម្រាប់៖ បទពិសោធន៍ក្នុងជីវិត (ever / never), លទ្ធផលនៅពេលនេះ, ព័ត៌មានថ្មីៗ (just / already / yet), និងពីអតីតកាលរហូតដល់ឥឡូវ (for / since)។</p>
            <p><strong>for</strong> + រយៈពេល · <strong>since</strong> + ចំណុចចាប់ផ្តើម</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ I have seen him yesterday. → ✅ I saw him yesterday. — មានពេលវេលាច្បាស់ ប្រើ Past Simple។</p></li>
            <li><p>❌ I live here since 2018. → ✅ I have lived here since 2018.</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['Have you ever been to Thailand?', 'តើអ្នកធ្លាប់ទៅប្រទេសថៃទេ?'],
        ['I have never eaten frog.', 'ខ្ញុំមិនដែលញ៉ាំកង្កែបទេ។'],
        ['She has just finished her report.', 'នាងទើបតែសរសេររបាយការណ៍ចប់។'],
        ["I have lost my phone. I can't call you.", 'ខ្ញុំបាត់ទូរស័ព្ទហើយ។ ខ្ញុំមិនអាចទូរស័ព្ទទៅអ្នកបានទេ។'],
        ['We have lived in Phnom Penh for ten years.', 'យើងបានរស់នៅភ្នំពេញអស់រយៈពេលដប់ឆ្នាំហើយ។'],
        ['He has worked at the bank since 2021.', 'គាត់បានធ្វើការនៅធនាគារតាំងពីឆ្នាំ២០២១។'],
        ["They haven't arrived yet.", 'ពួកគេមិនទាន់មកដល់នៅឡើយទេ។'],
        ['I have already paid the bill.', 'ខ្ញុំបានបង់វិក្កយបត្ររួចហើយ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Present Perfect',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'My mother ___ to Korea three times.',
                'options' => ['has been' => true, 'have been' => false, 'has went' => false],
                'explanation' => 'My mother = she → has + been.',
                'explanation_km' => 'My mother = she → has + been។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'I have studied English ___ six years.',
                'options' => ['for' => true, 'since' => false, 'from' => false],
                'explanation' => 'A length of time: for.',
                'explanation_km' => 'រយៈពេល៖ for។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'She has worked here ___ January.',
                'options' => ['since' => true, 'for' => false, 'ago' => false],
                'explanation' => 'A starting point: since.',
                'explanation_km' => 'ចំណុចចាប់ផ្តើម៖ since។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Have you finished your homework ___?',
                'options' => ['yet' => true, 'already' => false, 'just' => false],
                'explanation' => 'Questions and negatives: yet (at the end).',
                'explanation_km' => 'សំណួរ និងអវិជ្ជមាន៖ yet (នៅចុងប្រយោគ)។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"I have met him last week." is a correct sentence.',
                'correct' => false,
                'explanation' => 'Last week is a finished time: I met him last week.',
                'explanation_km' => 'Last week ជាពេលវេលាបានចប់៖ I met him last week។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Have you ever seen snow?" is a correct sentence.',
                'correct' => true,
                'explanation' => 'Life experience: Have you ever + past participle?',
                'explanation_km' => 'បទពិសោធន៍ក្នុងជីវិត៖ Have you ever + ទម្រង់ទី៣?',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'They ___ (not / eat) lunch yet.',
                'answers' => ["haven't eaten", 'have not eaten'],
                'explanation' => "Negative: haven't + past participle (eat → eaten).",
                'explanation_km' => "អវិជ្ជមាន៖ haven't + ទម្រង់ទី៣ (eat → eaten)។",
            ],
            [
                'type' => 'find_error',
                'prompt' => 'He has wrote three books.',
                'options' => ['He' => false, 'has' => false, 'wrote' => true, 'three books.' => false],
                'explanation' => 'The past participle of write is written.',
                'explanation_km' => 'ទម្រង់ទី៣នៃ write គឺ written។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['Have you ever been to Japan?'],
                'explanation' => 'Have + you + ever + past participle + place?',
                'explanation_km' => 'Have + you + ever + ទម្រង់ទី៣ + ទីកន្លែង?',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'I ___ my homework. Can I go out now?',
                'options' => ['have finished' => true, 'finish' => false, 'have finish' => false],
                'explanation' => 'A result now: have + past participle.',
                'explanation_km' => 'លទ្ធផលនៅពេលនេះ៖ have + ទម្រង់ទី៣។',
            ],
        ],
    ],
];
