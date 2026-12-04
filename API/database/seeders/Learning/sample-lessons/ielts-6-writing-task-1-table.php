<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)
// The numbers in the tables are made up for practice — they are not real data.

return [
    'course' => 'ielts-preparation',

    'lesson' => [
        'skill' => 'writing',
        'slug' => 'ielts-writing-task-1-describe-a-table',
        'title_en' => 'IELTS Writing Task 1: Describe a table',
        'title_km' => 'IELTS Writing Task 1៖ ពិពណ៌នាតារាង',
        'summary' => 'Learn the four parts of a Task 1 answer, read a band 7 example, then describe a table yourself. A teacher gives you feedback.',
        'sort_order' => 6,

        'content' => <<<'HTML'
            <h2>What is Task 1?</h2>
            <p>In IELTS Academic Writing Task 1, you see a graph, table, chart or diagram. You write a <strong>report</strong> of at least <strong>150 words</strong> in about <strong>20 minutes</strong>. You describe what the numbers show — you do <strong>not</strong> give your opinion or explain why.</p>
            <h2>The four parts</h2>
            <ol>
            <li><p><strong>Introduction</strong> — one sentence. Say what the table shows, in <strong>your own words</strong>. Do not copy the question.</p></li>
            <li><p><strong>Overview</strong> — 1 or 2 sentences about the <strong>biggest trends</strong>. No numbers here. This is the most important part: without an overview, it is hard to get more than band 5 for Task Achievement.</p></li>
            <li><p><strong>Details 1</strong> — numbers that support the first trend.</p></li>
            <li><p><strong>Details 2</strong> — numbers that support the second trend. Compare them (<em>whereas, while, in contrast</em>).</p></li>
            </ol>
            <h2>Example</h2>
            <p><strong>The question:</strong> The table shows the percentage of workers in one city who used four types of transport to travel to work in 2000 and 2020.</p>
            <table><tbody>
            <tr><th><p>Transport</p></th><th><p>2000</p></th><th><p>2020</p></th></tr>
            <tr><td><p>Motorbike</p></td><td><p>60%</p></td><td><p>45%</p></td></tr>
            <tr><td><p>Car</p></td><td><p>15%</p></td><td><p>35%</p></td></tr>
            <tr><td><p>Bus</p></td><td><p>5%</p></td><td><p>12%</p></td></tr>
            <tr><td><p>Bicycle</p></td><td><p>20%</p></td><td><p>8%</p></td></tr>
            </tbody></table>
            <p><strong>Introduction.</strong> <mark>The table compares how workers in one city travelled to their jobs in 2000 and 2020, using four types of transport.</mark></p>
            <p><strong>Overview.</strong> <mark>Overall, the motorbike was the most popular choice in both years, but car and bus use grew while cycling became much less common.</mark></p>
            <p><strong>Details 1.</strong> In 2000, 60% of workers rode a motorbike, which was three times the figure for bicycles (20%). Only 15% drove a car, and just 5% took the bus.</p>
            <p><strong>Details 2.</strong> By 2020, the proportion of motorbike riders had fallen to 45%, whereas car use had more than doubled to 35%. Bus use also rose, from 5% to 12%. In contrast, the percentage of people who cycled to work dropped sharply to only 8%, making the bicycle the least popular form of transport.</p>
            <p>The highlighted sentences are the introduction and the overview. Notice: the overview has <strong>no numbers</strong>, and the details always give the <strong>year</strong> and the <strong>number</strong>.</p>
            <h2>Useful phrases</h2>
            <ul>
            <li><p>Introduction: <strong>The table compares / shows / gives information about …</strong></p></li>
            <li><p>Overview: <strong>Overall, … / It is clear that …</strong></p></li>
            <li><p>Details: <strong>In 2000, … By 2020, … had risen to … / … more than doubled / … was three times the figure for …</strong></p></li>
            <li><p>Comparing: <strong>whereas … / while … / In contrast, …</strong></p></li>
            </ul>
            <h2>How to write it</h2>
            <ol>
            <li><p><strong>Look (3 minutes):</strong> find the biggest numbers, the smallest numbers and the biggest changes. These are your overview.</p></li>
            <li><p><strong>Write (15 minutes):</strong> introduction → overview → details 1 → details 2. Leave an empty line between paragraphs.</p></li>
            <li><p><strong>Check (2 minutes):</strong> are all the numbers correct? Did you use past tenses for past years? Read the checklist below.</p></li>
            </ol>
            HTML,

        'content_km' => <<<'HTML'
            <h2>Task 1 ជាអ្វី?</h2>
            <p>ក្នុង IELTS Academic Writing Task 1 អ្នកឃើញក្រាហ្វ តារាង ឬដ្យាក្រាម។ អ្នកសរសេររបាយការណ៍យ៉ាងតិច <strong>150 ពាក្យ</strong> ក្នុងរយៈពេលប្រហែល <strong>20 នាទី</strong>។ ពិពណ៌នាតែអ្វីដែលលេខបង្ហាញ — <strong>កុំ</strong> ផ្តល់មតិ ឬពន្យល់មូលហេតុ។</p>
            <ol>
            <li><p><strong>សេចក្តីផ្តើម</strong> — ប្រយោគមួយ។ និយាយថាតារាងបង្ហាញអ្វី ដោយប្រើពាក្យរបស់អ្នកផ្ទាល់។</p></li>
            <li><p><strong>ទិដ្ឋភាពរួម (Overview)</strong> — និន្នាការធំៗ <strong>គ្មានលេខ</strong>។ នេះជាផ្នែកសំខាន់បំផុត។</p></li>
            <li><p><strong>ព័ត៌មានលម្អិត ១ និង ២</strong> — ផ្តល់លេខដើម្បីគាំទ្រនិន្នាការ ហើយប្រៀបធៀប (<em>whereas, while, in contrast</em>)។</p></li>
            </ol>
            <p>ទុកបន្ទាត់ទទេមួយ រវាងកថាខណ្ឌនីមួយៗ។</p>
            HTML,

        'writing_prompt' => <<<'TEXT'
            The table shows the average number of hours per week that students at one university spent on four activities in 2015 and 2025.

            Studying: 20 hours (2015), 18 hours (2025)
            Social media: 6 hours (2015), 15 hours (2025)
            Part-time work: 8 hours (2015), 10 hours (2025)
            Sport: 5 hours (2015), 3 hours (2025)

            Summarise the information by selecting and reporting the main features, and make comparisons where relevant. Write at least 150 words.
            TEXT,

        'checklist' => [
            'My first sentence says what the table shows in my own words.',
            'I wrote an overview with the main trends and no numbers.',
            'My detail paragraphs give the numbers and the years.',
            'I compare the figures (whereas, while, in contrast).',
            'I use different trend words (rose, fell sharply, more than doubled).',
            'I do not give my opinion or reasons.',
        ],
        'min_words' => 150,
        'max_words' => 220,

        'sample_answer' => <<<'HTML'
            <p><mark>The table compares the average number of hours that students at one university spent each week on four activities in 2015 and 2025.</mark></p>
            <p><mark>Overall, students spent far more time on social media in 2025, while the time they gave to studying and sport went down.</mark> However, studying remained the main activity in both years.</p>
            <p>In 2015, students studied for 20 hours a week, which was more than the other three activities together. They spent 8 hours on part-time work, 6 hours on social media and only 5 hours on sport.</p>
            <p>Ten years later, the biggest change was in social media use, which rose dramatically from 6 to 15 hours a week. In other words, it more than doubled and became almost as large as study time. Time spent on part-time work also increased slightly, to 10 hours. In contrast, study time fell from 20 to 18 hours, and sport dropped to just 3 hours a week, the lowest figure in the table.</p>
            HTML,
    ],

    'examples' => [
        ['The table compares how workers in one city travelled to their jobs in 2000 and 2020.', 'តារាងប្រៀបធៀបពីរបៀបដែលកម្មករក្នុងទីក្រុងមួយធ្វើដំណើរទៅកន្លែងធ្វើការ ក្នុងឆ្នាំ២០០០ និង២០២០។'],
        ['Overall, the motorbike was the most popular choice in both years.', 'ជារួម ម៉ូតូជាជម្រើសដែលពេញនិយមបំផុតក្នុងឆ្នាំទាំងពីរ។'],
        ['By 2020, car use had more than doubled to 35%.', 'នៅឆ្នាំ២០២០ ការប្រើរថយន្តបានកើនឡើងជាងទ្វេដង ដល់ 35%។'],
    ],
];
