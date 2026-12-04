<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'skill' => 'writing',
        'slug' => 'how-to-write-a-paragraph',
        'title_en' => 'How to write a paragraph',
        'title_km' => 'របៀបសរសេរកថាខណ្ឌ',
        'summary' => 'Learn the three parts of a paragraph, read an example, then write your own. A teacher gives you feedback.',
        'sort_order' => 1,

        'content' => <<<'HTML'
            <h2>What is a paragraph?</h2>
            <p>A paragraph is a group of sentences about <strong>one idea</strong>. A good paragraph has <strong>three parts</strong>.</p>
            <h2>The three parts</h2>
            <ol>
            <li><p><strong>Topic sentence</strong> — the first sentence. It tells the reader the main idea.</p></li>
            <li><p><strong>Supporting sentences</strong> — 3 or 4 sentences. They give reasons, examples, or details.</p></li>
            <li><p><strong>Concluding sentence</strong> — the last sentence. It says the main idea again in different words.</p></li>
            </ol>
            <h2>Example</h2>
            <h3>My favourite place</h3>
            <p><mark>My favourite place is the beach in Kep.</mark> First, the beach is very quiet and clean. I can sit under a tree and read a book. Also, the seafood there is delicious. My family always eats fresh crab at the market. Finally, the sunset in Kep is beautiful. The sky turns orange and pink. <mark>For these reasons, Kep is the best place for me to relax.</mark></p>
            <ul>
            <li><p><strong>Topic sentence:</strong> “My favourite place is the beach in Kep.”</p></li>
            <li><p><strong>Supporting sentences:</strong> three reasons — quiet beach, delicious seafood, beautiful sunset — each with a detail.</p></li>
            <li><p><strong>Concluding sentence:</strong> “For these reasons, Kep is the best place for me to relax.”</p></li>
            </ul>
            <h2>Linking words</h2>
            <p>Use these words to join your ideas:</p>
            <ul>
            <li><p>To add a reason: <strong>First, Also, Next, Finally</strong></p></li>
            <li><p>To give an example: <strong>For example, such as</strong></p></li>
            <li><p>To finish: <strong>For these reasons, In short</strong></p></li>
            </ul>
            <h2>How to write it</h2>
            <ol>
            <li><p><strong>Plan:</strong> write your main idea and three reasons as short notes.</p></li>
            <li><p><strong>Write:</strong> topic sentence → three reasons with details → concluding sentence.</p></li>
            <li><p><strong>Check:</strong> read it again. Look at the checklist below.</p></li>
            </ol>
            HTML,

        'content_km' => <<<'HTML'
            <h2>កថាខណ្ឌជាអ្វី?</h2>
            <p>កថាខណ្ឌ គឺជាក្រុមប្រយោគដែលនិយាយអំពី <strong>គំនិតតែមួយ</strong>។ កថាខណ្ឌល្អមាន <strong>បីផ្នែក</strong>៖</p>
            <ol>
            <li><p><strong>ប្រយោគប្រធានបទ (Topic sentence)</strong> — ប្រយោគទីមួយ ប្រាប់គំនិតសំខាន់។</p></li>
            <li><p><strong>ប្រយោគគាំទ្រ (Supporting sentences)</strong> — ៣ ឬ ៤ ប្រយោគ ផ្តល់ហេតុផល ឧទាហរណ៍ ឬព័ត៌មានលម្អិត។</p></li>
            <li><p><strong>ប្រយោគបញ្ចប់ (Concluding sentence)</strong> — ប្រយោគចុងក្រោយ និយាយគំនិតសំខាន់ម្តងទៀតដោយប្រើពាក្យផ្សេង។</p></li>
            </ol>
            <p>អានឧទាហរណ៍ខាងលើ។ ប្រយោគដែលបានគូសពណ៌ គឺប្រយោគប្រធានបទ និងប្រយោគបញ្ចប់។</p>
            HTML,

        'writing_prompt' => 'Write a paragraph about your favourite food. Say what it is and give three reasons why you like it.',

        'checklist' => [
            'My first sentence is a topic sentence: it says my favourite food.',
            'I give three reasons, each with a detail or an example.',
            'I use linking words: First, Also, Finally.',
            'My last sentence is a concluding sentence.',
            'Each sentence starts with a capital letter and ends with a full stop.',
        ],
        'min_words' => 60,
        'max_words' => 120,

        'sample_answer' => <<<'HTML'
            <p><mark>My favourite food is fish amok.</mark> First, it tastes rich and a little sweet because it has coconut milk. Also, it is a traditional Khmer dish, so it makes me feel proud of my country. My grandmother cooks it for every family party. Finally, amok is healthy. It has fish, vegetables, and herbs such as lemongrass. <mark>In short, fish amok is delicious, special, and good for me.</mark></p>
            HTML,
    ],

    'examples' => [
        ['My favourite place is the beach in Kep.', 'កន្លែងដែលខ្ញុំចូលចិត្តបំផុតគឺឆ្នេរកែប។'],
        ['First, the beach is very quiet and clean.', 'ទីមួយ ឆ្នេរនេះស្ងាត់ និងស្អាតណាស់។'],
        ['For these reasons, Kep is the best place for me to relax.', 'ដោយហេតុផលទាំងនេះ កែបជាកន្លែងល្អបំផុតសម្រាប់ខ្ញុំសម្រាក។'],
    ],
];
