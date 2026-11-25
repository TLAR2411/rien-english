<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)
// The sample audio (sample-media/ielts-sports-centre.m4a) was made with computer voices
// (British + Australian) — replace it with a real recording before launch.

return [
    'course' => 'ielts-preparation',

    'audio' => 'ielts-sports-centre.m4a',

    'lesson' => [
        'skill' => 'listening',
        'slug' => 'ielts-listening-form-completion',
        'title_en' => 'IELTS Listening Part 1: Filling in a form',
        'title_km' => 'IELTS Listening ផ្នែកទី១៖ ការបំពេញទម្រង់',
        'summary' => 'Listen to a student joining a sports centre and fill in the form: names, numbers, dates and prices.',
        'sort_order' => 3,

        'content' => <<<'HTML'
            <h2>Before you listen</h2>
            <p>In <strong>Listening Part 1</strong> you hear two people talking about something in everyday life, for example booking a room or joining a club. You fill in a <strong>form</strong> or <strong>notes</strong> with the information you hear.</p>
            <p>Today, Sophie phones the <strong>City Sports Centre</strong> because she wants to become a member.</p>
            <h3>Tips for Part 1</h3>
            <ul>
            <li><p><strong>Read the form first.</strong> Guess what kind of answer goes in each gap: a name, a number, a day, a price?</p></li>
            <li><p><strong>Listen for spelling.</strong> Names and streets are often spelled letter by letter. One wrong letter = a wrong answer.</p></li>
            <li><p><strong>Watch for changes.</strong> Speakers often say one thing and then change their mind: <em>"Tuesday… oh wait, Thursday."</em> The second answer is the right one.</p></li>
            <li><p><strong>Write numbers as numbers</strong> (24, not twenty-four). It is faster and you make fewer mistakes.</p></li>
            </ul>
            <h2>How to listen</h2>
            <ol>
            <li><p>Read the questions in the quiz first. In the real test, you hear the recording <strong>only once</strong>.</p></li>
            <li><p>Listen one time and do the quiz.</p></li>
            <li><p>Then read the transcript and listen again. Find where each answer is.</p></li>
            </ol>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការណែនាំ</h2>
            <p>ក្នុង <strong>Listening ផ្នែកទី១</strong> អ្នកស្តាប់មនុស្សពីរនាក់និយាយគ្នាអំពីជីវិតប្រចាំថ្ងៃ ហើយបំពេញទម្រង់ដោយព័ត៌មានដែលអ្នកឮ។ ថ្ងៃនេះ សូហ្វីទូរស័ព្ទទៅមជ្ឈមណ្ឌលកីឡា ព្រោះនាងចង់ក្លាយជាសមាជិក។</p>
            <ul>
            <li><p>អានទម្រង់មុនសិន ហើយទាយថាចន្លោះនីមួយៗត្រូវការអ្វី៖ ឈ្មោះ លេខ ថ្ងៃ ឬតម្លៃ?</p></li>
            <li><p>ស្តាប់ការប្រកបឈ្មោះឱ្យបានច្បាស់។ ខុសអក្សរតែមួយ ក៏ចម្លើយខុសដែរ។</p></li>
            <li><p>ប្រយ័ត្ន! អ្នកនិយាយតែងប្តូរចិត្ត។ ចម្លើយចុងក្រោយទើបត្រឹមត្រូវ។</p></li>
            <li><p>ក្នុងការប្រឡងពិត អ្នកស្តាប់ <strong>តែម្តងប៉ុណ្ណោះ</strong>។</p></li>
            </ul>
            HTML,

        'transcript' => <<<'HTML'
            <p><strong>Receptionist:</strong> Good morning, City Sports Centre. How can I help you?</p>
            <p><strong>Sophie:</strong> Hi. I'd like to become a member, please. I'm a student at the university.</p>
            <p><strong>Receptionist:</strong> Great. So that's a student membership. Can I start with your name?</p>
            <p><strong>Sophie:</strong> Yes, it's Sophie Harlow.</p>
            <p><strong>Receptionist:</strong> Could you spell your surname for me?</p>
            <p><strong>Sophie:</strong> Sure. It's H-A-R-L-O-W.</p>
            <p><strong>Receptionist:</strong> Thank you. And what's your date of birth?</p>
            <p><strong>Sophie:</strong> The fourteenth of March, two thousand and five.</p>
            <p><strong>Receptionist:</strong> And your address?</p>
            <p><strong>Sophie:</strong> I live at 27 Fenwick Road. That's F-E-N-W-I-C-K.</p>
            <p><strong>Receptionist:</strong> Lovely. And a phone number?</p>
            <p><strong>Sophie:</strong> My mobile is 07945 318 260.</p>
            <p><strong>Receptionist:</strong> Thanks. Now, which activity are you most interested in? We have tennis, yoga and swimming.</p>
            <p><strong>Sophie:</strong> I played tennis at school, but these days I mainly want to go swimming.</p>
            <p><strong>Receptionist:</strong> No problem. Our swimming classes for beginners are on Tuesday evenings, and the class for stronger swimmers is on Thursday.</p>
            <p><strong>Sophie:</strong> Hmm, I think Tuesday would be best. Oh, wait. I have a lecture on Tuesday evenings. So Thursday, please. I'm a fairly good swimmer anyway.</p>
            <p><strong>Receptionist:</strong> Thursday it is. Now, the full price is £32 a month, but with a student card you only pay £24.</p>
            <p><strong>Sophie:</strong> That's great. Do I need to bring anything when I come in?</p>
            <p><strong>Receptionist:</strong> Just your student card, so we can check it, and one photo for your membership card.</p>
            <p><strong>Sophie:</strong> OK. Thanks very much.</p>
            HTML,
    ],

    'words' => [
        ['member', 'a person who belongs to a club or group', 'សមាជិក', "I'd like to become a member."],
        ['membership', 'being a member of a club', 'សមាជិកភាព', 'That is a student membership.'],
        ['surname', 'your family name', 'នាមត្រកូល', 'Could you spell your surname?'],
        ['date of birth', 'the day, month and year you were born', 'ថ្ងៃខែឆ្នាំកំណើត', 'What is your date of birth?'],
        ['lecture', 'a talk to students at a university', 'ការបង្រៀននៅសាកលវិទ្យាល័យ', 'I have a lecture on Tuesday evenings.'],
        ['full price', 'the normal price, with no discount', 'តម្លៃពេញ', 'The full price is £32 a month.'],
    ],

    'examples' => [
        ['Could you spell your surname for me?', 'តើអ្នកអាចប្រកបនាមត្រកូលរបស់អ្នកឱ្យខ្ញុំបានទេ?'],
        ['I think Tuesday would be best. Oh, wait. Thursday, please.', 'ខ្ញុំគិតថាថ្ងៃអង្គារល្អជាង។ អូ ចាំបន្តិច។ ថ្ងៃព្រហស្បតិ៍វិញ។'],
        ['With a student card you only pay £24.', 'បើមានកាតសិស្ស អ្នកបង់តែ £24 ប៉ុណ្ណោះ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Joining the sports centre',
        'questions' => [
            [
                'type' => 'fill_blank',
                'prompt' => 'Surname: ___',
                'answers' => ['Harlow'],
                'explanation' => 'Sophie spells it: H-A-R-L-O-W.',
                'explanation_km' => 'សូហ្វីប្រកបថា៖ H-A-R-L-O-W។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Date of birth: 14th ___ 2005',
                'answers' => ['March'],
                'explanation' => '"The fourteenth of March, two thousand and five."',
                'explanation_km' => '«The fourteenth of March…» — ថ្ងៃទី១៤ ខែមីនា។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Address: 27 ___ Road',
                'answers' => ['Fenwick'],
                'explanation' => 'She spells the street: F-E-N-W-I-C-K.',
                'explanation_km' => 'នាងប្រកបឈ្មោះផ្លូវ៖ F-E-N-W-I-C-K។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Mobile number: ___',
                'answers' => ['07945 318 260', '07945318260', '07945 318260'],
                'explanation' => '"Oh" means zero: 07945 318 260.',
                'explanation_km' => '«Oh» មានន័យថា សូន្យ (0)៖ 07945 318 260។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Main activity: ___',
                'answers' => ['swimming'],
                'explanation' => 'She played tennis at school, but now she "mainly wants to go swimming".',
                'explanation_km' => 'នាងធ្លាប់លេងតិន្នីស ប៉ុន្តែឥឡូវនាងចង់ហែលទឹកជាចម្បង។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Class day: ___',
                'answers' => ['Thursday'],
                'explanation' => 'She says Tuesday first, then changes to Thursday because she has a lecture on Tuesdays.',
                'explanation_km' => 'នាងនិយាយថ្ងៃអង្គារមុន រួចប្តូរទៅថ្ងៃព្រហស្បតិ៍ ព្រោះនាងមានការបង្រៀននៅថ្ងៃអង្គារ។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Monthly fee with a student card: £___',
                'answers' => ['24'],
                'explanation' => '£32 is the full price. With a student card she pays £24.',
                'explanation_km' => '£32 ជាតម្លៃពេញ។ បើមានកាតសិស្ស នាងបង់ £24។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Bring: student card and one ___',
                'answers' => ['photo', 'photograph'],
                'explanation' => '"Just your student card… and one photo for your membership card."',
                'explanation_km' => '«Just your student card… and one photo…» — កាតសិស្ស និងរូបថតមួយសន្លឹក។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Why can\'t Sophie go to the class on Tuesday?',
                'options' => ['She has a lecture.' => true, 'She works in the evening.' => false, 'The class is full.' => false],
                'explanation' => '"I have a lecture on Tuesday evenings."',
                'explanation_km' => '«I have a lecture on Tuesday evenings.» — នាងមានការបង្រៀននៅល្ងាចថ្ងៃអង្គារ។',
            ],
            [
                'type' => 'true_false',
                'prompt' => 'Sophie is a beginner swimmer.',
                'correct' => false,
                'explanation' => 'She says: "I\'m a fairly good swimmer anyway." The Thursday class is for stronger swimmers.',
                'explanation_km' => 'នាងនិយាយថា នាងហែលទឹកពូកែល្មម។ ថ្នាក់ថ្ងៃព្រហស្បតិ៍សម្រាប់អ្នកហែលពូកែ។',
            ],
        ],
    ],
];
