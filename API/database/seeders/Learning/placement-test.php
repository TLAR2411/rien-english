<?php

/*
| Placement test questions (T38), easy to hard: level code => questions.
| Same question format as the sample lessons (see SampleLessonSeeder):
|   multiple_choice / find_error → 'options' => ['text' => is correct?]
|   true_false                   → 'correct' => true | false
|   fill_blank / word_order      → 'answers' => ['accepted answer', …]
| An English teacher should check these before launch.
*/

return [
    'A1' => [
        ['type' => 'multiple_choice', 'prompt' => 'I ___ a student.', 'options' => ['am' => true, 'is' => false, 'are' => false, 'be' => false]],
        ['type' => 'multiple_choice', 'prompt' => 'She ___ two brothers.', 'options' => ['have' => false, 'has' => true, 'is' => false, 'having' => false]],
        ['type' => 'fill_blank', 'prompt' => 'I eat ___ apple every day.', 'answers' => ['an']],
        ['type' => 'multiple_choice', 'prompt' => '___ do you live? — In Phnom Penh.', 'options' => ['What' => false, 'Who' => false, 'Where' => true, 'When' => false]],
        ['type' => 'true_false', 'prompt' => '"They is my friends." is a correct sentence.', 'correct' => false],
        ['type' => 'word_order', 'prompt' => 'Put the words in order.', 'answers' => ['I get up at six o\'clock.']],
        ['type' => 'multiple_choice', 'prompt' => 'There ___ three books on the table.', 'options' => ['is' => false, 'am' => false, 'be' => false, 'are' => true]],
    ],
    'A2' => [
        ['type' => 'multiple_choice', 'prompt' => 'Yesterday I ___ to the market.', 'options' => ['go' => false, 'went' => true, 'goes' => false, 'going' => false]],
        ['type' => 'fill_blank', 'prompt' => 'My sister is ___ than me. (tall)', 'answers' => ['taller']],
        ['type' => 'multiple_choice', 'prompt' => 'Look outside! It ___.', 'options' => ['rains' => false, 'rain' => false, 'is raining' => true, 'rained' => false]],
        ['type' => 'find_error', 'prompt' => 'He don\'t like coffee.', 'options' => ['He' => false, 'don\'t' => true, 'like' => false, 'coffee.' => false]],
        ['type' => 'multiple_choice', 'prompt' => 'How ___ water do you drink every day?', 'options' => ['many' => false, 'much' => true, 'long' => false, 'often' => false]],
        ['type' => 'multiple_choice', 'prompt' => 'We are going ___ visit our grandmother tomorrow.', 'options' => ['for' => false, 'at' => false, 'to' => true, 'in' => false]],
        ['type' => 'word_order', 'prompt' => 'Put the words in order.', 'answers' => ['Did you watch the film last night?']],
    ],
    'B1' => [
        ['type' => 'multiple_choice', 'prompt' => 'I have lived in this city ___ 2015.', 'options' => ['for' => false, 'since' => true, 'from' => false, 'in' => false]],
        ['type' => 'multiple_choice', 'prompt' => 'If it rains tomorrow, we ___ at home.', 'options' => ['will stay' => true, 'stayed' => false, 'would stay' => false, 'are staying' => false]],
        ['type' => 'fill_blank', 'prompt' => 'This temple ___ built more than 800 years ago.', 'answers' => ['was']],
        ['type' => 'find_error', 'prompt' => 'She has been working here since three years.', 'options' => ['She' => false, 'has been working' => false, 'here' => false, 'since' => true, 'three years.' => false]],
        ['type' => 'multiple_choice', 'prompt' => 'He asked me where I ___.', 'options' => ['live' => false, 'lived' => true, 'am living' => false, 'do live' => false]],
        ['type' => 'multiple_choice', 'prompt' => 'You ___ wear a helmet on a motorbike. It is the law.', 'options' => ['might' => false, 'could' => false, 'must' => true, 'would' => false]],
    ],
];
