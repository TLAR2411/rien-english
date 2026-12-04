<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-real-life',

    'lesson' => [
        'skill' => 'writing',
        'slug' => 'how-to-write-a-short-essay',
        'title_en' => 'How to write a short essay',
        'title_km' => 'របៀបសរសេរអត្ថបទខ្លី',
        'summary' => 'Learn the parts of a short essay, read an example, then write your own opinion essay. A teacher gives you feedback.',
        'sort_order' => 1,

        'content' => <<<'HTML'
            <h2>What is a short essay?</h2>
            <p>A short essay is a few paragraphs about <strong>one topic</strong>. Each paragraph has its own job. If you can write a good paragraph, you can write an essay.</p>
            <h2>The parts of an essay</h2>
            <ol>
            <li><p><strong>Introduction</strong> — 2 or 3 sentences. Start with a general idea, then give your <strong>thesis</strong>: one sentence with your main opinion.</p></li>
            <li><p><strong>Body paragraphs</strong> — usually two. Each one has a topic sentence with <strong>one reason</strong>, then details and examples.</p></li>
            <li><p><strong>Conclusion</strong> — 2 or 3 sentences. Say your opinion again in new words. Do not add new reasons.</p></li>
            </ol>
            <h2>Example</h2>
            <h3>Why students should learn English</h3>
            <p><strong>Introduction.</strong> Today, people all over the world use English to talk to each other. <mark>I believe every student in Cambodia should learn English because it helps them find better jobs and learn more.</mark></p>
            <p><strong>Body paragraph 1.</strong> <mark>The first reason is jobs.</mark> Many companies in Phnom Penh work with other countries. They need staff who can write emails and talk to customers in English. For example, hotels and banks often pay more to people with good English.</p>
            <p><strong>Body paragraph 2.</strong> <mark>The second reason is learning.</mark> Most information on the internet is in English. Students who read English can watch free online classes and read the newest books. This helps them in every subject, not only English.</p>
            <p><strong>Conclusion.</strong> <mark>In conclusion, English opens the door to good jobs and to new knowledge.</mark> If students start early, they will have more chances in the future.</p>
            <p>The highlighted sentences are the most important: the thesis, the topic sentence of each body paragraph, and the conclusion.</p>
            <h2>Useful phrases</h2>
            <ul>
            <li><p>Thesis: <strong>I believe … because … / In my opinion, …</strong></p></li>
            <li><p>Body: <strong>The first reason is … / Another reason is … / For example, …</strong></p></li>
            <li><p>Conclusion: <strong>In conclusion, … / To sum up, …</strong></p></li>
            </ul>
            <h2>How to write it</h2>
            <ol>
            <li><p><strong>Plan (5 minutes):</strong> choose your opinion and write two reasons with one example each.</p></li>
            <li><p><strong>Write:</strong> introduction → body paragraph 1 → body paragraph 2 → conclusion. Leave an empty line between paragraphs.</p></li>
            <li><p><strong>Check:</strong> read it again with the checklist below.</p></li>
            </ol>
            HTML,

        'content_km' => <<<'HTML'
            <h2>អត្ថបទខ្លីជាអ្វី?</h2>
            <p>អត្ថបទខ្លី មានកថាខណ្ឌពីរបី អំពី <strong>ប្រធានបទតែមួយ</strong>។ វាមានបីផ្នែក៖</p>
            <ol>
            <li><p><strong>សេចក្តីផ្តើម (Introduction)</strong> — ចាប់ផ្តើមដោយគំនិតទូទៅ រួចសរសេរ <strong>និក្ខេបបទ (thesis)</strong>៖ ប្រយោគមួយដែលប្រាប់មតិសំខាន់របស់អ្នក។</p></li>
            <li><p><strong>តួសេចក្តី (Body paragraphs)</strong> — ជាធម្មតាពីរកថាខណ្ឌ។ កថាខណ្ឌនីមួយៗមាន <strong>ហេតុផលមួយ</strong> និងឧទាហរណ៍។</p></li>
            <li><p><strong>សេចក្តីសន្និដ្ឋាន (Conclusion)</strong> — និយាយមតិរបស់អ្នកម្តងទៀតដោយពាក្យថ្មី។ កុំបន្ថែមហេតុផលថ្មី។</p></li>
            </ol>
            <p>ទុកបន្ទាត់ទទេមួយ រវាងកថាខណ្ឌនីមួយៗ។</p>
            HTML,

        'writing_prompt' => 'Is it better to live in the city or in the countryside? Write a short essay with an introduction, two body paragraphs, and a conclusion.',

        'checklist' => [
            'My introduction ends with a clear thesis (my opinion).',
            'I have two body paragraphs, each with one reason and an example.',
            'I use phrases like "The first reason is" and "Another reason is".',
            'My conclusion says my opinion again and adds no new reasons.',
            'I leave an empty line between paragraphs.',
            'I check spelling, capital letters and full stops.',
        ],
        'min_words' => 150,
        'max_words' => 250,

        'sample_answer' => <<<'HTML'
            <p>Many young Cambodians move from the countryside to Phnom Penh. However, <mark>I believe it is better to live in the countryside because life there is healthier and cheaper.</mark></p>
            <p><mark>The first reason is health.</mark> In the countryside, the air is clean and there is less traffic. People can grow their own vegetables and walk or ride a bicycle every day. For example, my grandparents in Takeo are over seventy, and they still work in their garden every morning.</p>
            <p><mark>Another reason is money.</mark> Rent and food in the city are very expensive. In the countryside, a family can live in its own house and spend much less on food. This means people can save money for their children's school. They can also help their neighbours and spend more time with their family.</p>
            <p><mark>In conclusion, the countryside gives people a healthier and more affordable life.</mark> The city has more jobs, but I think a calm and simple life is more important.</p>
            HTML,
    ],

    'examples' => [
        ['I believe every student should learn English because it helps them find better jobs.', 'ខ្ញុំជឿថា សិស្សគ្រប់រូបគួររៀនភាសាអង់គ្លេស ព្រោះវាជួយពួកគេរកការងារល្អជាង។'],
        ['The first reason is jobs.', 'ហេតុផលទីមួយគឺការងារ។'],
        ['In conclusion, English opens the door to good jobs and to new knowledge.', 'សរុបមក ភាសាអង់គ្លេសបើកទ្វារទៅរកការងារល្អ និងចំណេះដឹងថ្មី។'],
    ],
];
