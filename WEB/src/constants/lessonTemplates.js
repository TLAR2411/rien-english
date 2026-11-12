/*
 * Lesson templates: Grammar (PLAN.md → Appendix A), Reading (T31), Listening (T32),
 * Writing (T33), Vocabulary (T35).
 * The editor shows the sections as a guide and can insert the starting text.
 * Change the wording here; it is used for every new lesson of that skill.
 *
 * `heading` — the section's heading in the lesson text (used to tick it off
 *             in the guide). Sections without one are filled in elsewhere.
 * `field`   — a lesson field that ticks the section off once it is filled in.
 * `where`   — where the teacher fills it in (shown in the guide).
 */
export const GRAMMAR_SECTIONS = [
  { title: "Title and level", hint: "English + Khmer title, and the course (level)", where: "Details" },
  { title: "Explanation", hint: "Simple English + Khmer explanation", heading: "Explanation" },
  { title: "Form", hint: "Table: positive / negative / question (+ short answers)", heading: "Form" },
  { title: "When to use", hint: "3–5 uses, each with an example", heading: "When to use" },
  { title: "Examples", hint: "8–10 sentences with Khmer translation and audio", where: "Examples" },
  { title: "Common mistakes", hint: "❌ wrong → ✅ correct, with a short reason", heading: "Common mistakes" },
  { title: "Quiz", hint: "10–15 questions, mixed types, each with an explanation", where: "Quiz" },
];

const table = (head, rows) =>
  `<table><tbody><tr>${head.map((cell) => `<th><p>${cell}</p></th>`).join("")}</tr>${rows
    .map((row) => `<tr>${row.map((cell) => `<td><p>${cell}</p></td>`).join("")}</tr>`)
    .join("")}</tbody></table>`;

// Starting text for the English lesson body
export const GRAMMAR_TEMPLATE_EN = [
  "<h2>Explanation</h2>",
  "<p>Explain the grammar in simple English (2–4 short sentences).</p>",
  "<h2>Form</h2>",
  table(
    ["", "Example"],
    [
      ["Positive", "I …"],
      ["Negative", "I … not …"],
      ["Question", "… I …?"],
      ["Short answers", "Yes, I … / No, I …"],
    ],
  ),
  "<h2>When to use</h2>",
  "<ol><li><p>Use 1 — <em>example sentence</em></p></li><li><p>Use 2 — <em>example sentence</em></p></li><li><p>Use 3 — <em>example sentence</em></p></li></ol>",
  "<h2>Common mistakes</h2>",
  "<ul><li><p>❌ wrong sentence → ✅ correct sentence — short reason</p></li></ul>",
].join("");

// Starting text for the Khmer explanation
export const GRAMMAR_TEMPLATE_KM = [
  "<h2>ការពន្យល់</h2>",
  "<p>ពន្យល់វេយ្យាករណ៍នេះជាភាសាខ្មែរ ឲ្យខ្លី និងងាយយល់។</p>",
  "<h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>",
  "<ul><li><p>❌ … → ✅ … — មូលហេតុ</p></li></ul>",
].join("");

// ---- Reading lesson: a short text, its new words, and questions about it ----
export const READING_SECTIONS = [
  { title: "Title and level", hint: "English + Khmer title, and the course (level)", where: "Details" },
  { title: "Before you read", hint: "1–2 sentences: what the text is about, what to look for", heading: "Before you read" },
  { title: "Read the text", hint: "The passage: short paragraphs, simple words for the level (A1 ≈ 100–200 words)", heading: "Read the text" },
  { title: "Words to know", hint: "5–10 new words from the text, with meaning and Khmer", where: "Words" },
  { title: "Quiz", hint: "5–10 questions about the text, each with an explanation", where: "Quiz" },
];

export const READING_TEMPLATE_EN = [
  "<h2>Before you read</h2>",
  "<p>Say in one or two sentences what the text is about.</p>",
  "<h2>Read the text</h2>",
  "<p>First paragraph of the text…</p>",
  "<p>Second paragraph…</p>",
].join("");

export const READING_TEMPLATE_KM = [
  "<h2>ការណែនាំ</h2>",
  "<p>អានអត្ថបទជាភាសាអង់គ្លេសម្តងពីរដង។ ព្យាយាមយល់អត្ថន័យទូទៅសិន មុននឹងមើលពាក្យថ្មី។ បន្ទាប់មកធ្វើលំហាត់ដើម្បីពិនិត្យថាអ្នកយល់។</p>",
].join("");

// ---- Listening lesson: audio, its transcript, and questions about it ----
export const LISTENING_SECTIONS = [
  { title: "Title and level", hint: "English + Khmer title, and the course (level)", where: "Details" },
  { title: "Before you listen", hint: "Who is talking, where, and what to listen for", heading: "Before you listen" },
  { title: "Audio", hint: "mp3, clear voices, 30 seconds – 3 minutes. Needed to publish.", field: "audio_url", where: "Details" },
  { title: "Transcript", hint: "Every word of the audio. Students open it after listening.", field: "transcript", where: "Transcript" },
  { title: "Words to know", hint: "5–10 new words from the audio, with meaning and Khmer", where: "Words" },
  { title: "Quiz", hint: "5–10 questions about the audio, each with an explanation", where: "Quiz" },
];

export const LISTENING_TEMPLATE_EN = [
  "<h2>Before you listen</h2>",
  "<p>Say who is talking and where. Give one or two things to listen for.</p>",
  "<h2>How to listen</h2>",
  "<ol><li><p>Listen one time. Do not read the transcript yet.</p></li><li><p>Listen again at <strong>0.75x</strong> speed.</p></li><li><p>Do the quiz. Then read the transcript and listen one more time.</p></li></ol>",
].join("");

export const LISTENING_TEMPLATE_KM = [
  "<h2>ការណែនាំ</h2>",
  "<ol><li><p>ស្តាប់ម្តងសិន។ កុំទាន់អានអត្ថបទ។</p></li><li><p>ស្តាប់ម្តងទៀតក្នុងល្បឿន <strong>0.75x</strong>។</p></li><li><p>ធ្វើលំហាត់។ បន្ទាប់មកអានអត្ថបទ ហើយស្តាប់ម្តងទៀត។</p></li></ol>",
].join("");

// ---- Writing lesson: teach how to write, show an example, then give a topic ----
// The lesson text teaches; the topic, checklist, word target and sample answer have their own fields.
export const WRITING_SECTIONS = [
  { title: "Title and level", hint: "English + Khmer title, and the course (level)", where: "Details" },
  { title: "What is it?", hint: "What a paragraph / an essay is, in 1–2 sentences", heading: "What is a paragraph?" },
  { title: "The parts", hint: "Topic sentence, supporting sentences, concluding sentence (or introduction, body, conclusion)", heading: "The three parts" },
  { title: "Example", hint: "A full example. Highlight the key sentences and name each part.", heading: "Example" },
  { title: "Linking words", hint: "First, Also, For example, Finally, In conclusion", heading: "Linking words" },
  { title: "How to write it", hint: "Plan → write → check", heading: "How to write it" },
  { title: "Your topic", hint: "What students write about", field: "writing_prompt", where: "Writing task" },
  { title: "Checklist", hint: "3–6 things to check before sending", field: "checklist", where: "Writing task" },
  { title: "Word target", hint: "e.g. 50–100 words for A1", field: "min_words", where: "Writing task" },
  { title: "Sample answer", hint: "A model answer on the topic. Students see it after they send theirs.", field: "sample_answer", where: "Sample answer" },
];

export const WRITING_TEMPLATE_EN = [
  "<h2>What is a paragraph?</h2>",
  "<p>A paragraph is a group of sentences about <strong>one idea</strong>. A good paragraph has <strong>three parts</strong>.</p>",
  "<h2>The three parts</h2>",
  "<ol>",
  "<li><p><strong>Topic sentence</strong> — the first sentence. It tells the main idea.</p></li>",
  "<li><p><strong>Supporting sentences</strong> — 3 or 4 sentences with reasons, examples, or details.</p></li>",
  "<li><p><strong>Concluding sentence</strong> — the last sentence. It says the main idea again.</p></li>",
  "</ol>",
  "<h2>Example</h2>",
  "<h3>Example title</h3>",
  "<p><mark>Topic sentence.</mark> First, … Also, … Finally, … <mark>Concluding sentence.</mark></p>",
  "<ul>",
  "<li><p><strong>Topic sentence:</strong> “…”</p></li>",
  "<li><p><strong>Supporting sentences:</strong> three reasons — …</p></li>",
  "<li><p><strong>Concluding sentence:</strong> “…”</p></li>",
  "</ul>",
  "<h2>Linking words</h2>",
  "<ul><li><p>To add a reason: <strong>First, Also, Finally</strong></p></li><li><p>To give an example: <strong>For example</strong></p></li><li><p>To finish: <strong>In short, In conclusion</strong></p></li></ul>",
  "<h2>How to write it</h2>",
  "<ol><li><p><strong>Plan:</strong> your main idea and three reasons as short notes.</p></li><li><p><strong>Write:</strong> topic sentence → reasons with details → concluding sentence.</p></li><li><p><strong>Check:</strong> read it again with the checklist.</p></li></ol>",
].join("");

export const WRITING_TEMPLATE_KM = [
  "<h2>កថាខណ្ឌជាអ្វី?</h2>",
  "<p>ពន្យល់ជាភាសាខ្មែរ៖ ផ្នែកនីមួយៗ (ប្រយោគប្រធានបទ ប្រយោគគាំទ្រ ប្រយោគបញ្ចប់) និងរបៀបសរសេរ។</p>",
].join("");

// ---- Vocabulary lesson: words (flashcards + matching game), notes, and a quiz ----
export const VOCABULARY_SECTIONS = [
  { title: "Title and level", hint: "English + Khmer title, and the course (level)", where: "Details" },
  { title: "Words", hint: "8–15 words: simple English meaning, Khmer, an example, audio if you have it", where: "Words" },
  { title: "Good to know", hint: "Short notes: differences from Khmer, word families, common mistakes", heading: "Good to know" },
  { title: "Quiz", hint: "Optional: 5–10 questions. The matching game is made from the words.", where: "Quiz" },
];

export const VOCABULARY_TEMPLATE_EN = [
  "<p>Learn the words with the <strong>flashcards</strong>: tap a card to see the meaning. Then play the <strong>matching game</strong>.</p>",
  "<h2>Good to know</h2>",
  "<ul><li><p>A short note about the words…</p></li></ul>",
].join("");

export const VOCABULARY_TEMPLATE_KM = [
  "<h2>ចំណាំ</h2>",
  "<ul><li><p>ពន្យល់ចំណុចសំខាន់ៗអំពីពាក្យទាំងនេះជាភាសាខ្មែរ…</p></li></ul>",
].join("");

// Guide + starting text for each skill that has a template (other skills: no guide yet)
export const LESSON_GUIDES = {
  grammar: {
    title: "Grammar lesson guide",
    insert: "Insert grammar template",
    sections: GRAMMAR_SECTIONS,
    en: GRAMMAR_TEMPLATE_EN,
    km: GRAMMAR_TEMPLATE_KM,
  },
  reading: {
    title: "Reading lesson guide",
    insert: "Insert reading template",
    sections: READING_SECTIONS,
    en: READING_TEMPLATE_EN,
    km: READING_TEMPLATE_KM,
  },
  writing: {
    title: "Writing lesson guide",
    insert: "Insert writing template",
    sections: WRITING_SECTIONS,
    en: WRITING_TEMPLATE_EN,
    km: WRITING_TEMPLATE_KM,
  },
  vocabulary: {
    title: "Vocabulary lesson guide",
    insert: "Insert vocabulary template",
    sections: VOCABULARY_SECTIONS,
    en: VOCABULARY_TEMPLATE_EN,
    km: VOCABULARY_TEMPLATE_KM,
  },
  listening: {
    title: "Listening lesson guide",
    insert: "Insert listening template",
    sections: LISTENING_SECTIONS,
    en: LISTENING_TEMPLATE_EN,
    km: LISTENING_TEMPLATE_KM,
  },
};

/** Section headings found in the HTML, to tick them off in the guide. */
export const headingsIn = (html) =>
  [...String(html || "").matchAll(/<h[23][^>]*>(.*?)<\/h[23]>/gi)].map((match) =>
    match[1].replace(/<[^>]+>/g, "").trim().toLowerCase(),
  );
