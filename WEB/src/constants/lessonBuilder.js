/*
 * The lesson builder (admin): which steps each kind of lesson has.
 * Steps are grouped in 3 parts that never change: Teach → Practice → Publish.
 * A new step for a skill goes inside one of the parts (change it here only).
 *
 * Step keys: the builder opens the step's screen (views/admin/learning/lessons/builder/steps).
 */

export const BUILDER_PARTS = [
  { key: "teach", title: "Teach" },
  { key: "practice", title: "Practice" },
  { key: "publish", title: "Publish" },
];

/** Every step: its name in the step list, and what it is for (shown under the title). */
export const BUILDER_STEPS = {
  text: { title: "Lesson text", hint: "The explanation in sections, English and Khmer side by side." },
  examples: { title: "Examples", hint: "8–10 short sentences with Khmer. The sound is made for you." },
  words: { title: "Words", hint: "New words with their meaning and Khmer." },
  audio: { title: "Audio & transcript", hint: "The recording (mp3) and every word of it." },
  sample: { title: "Sample answer", hint: "A model answer. Students see it after they send their own writing." },
  quiz: { title: "Quiz", hint: "Questions about the lesson. Each one needs a short reason." },
  writing: { title: "Writing task", hint: "The topic, the word target and a checklist for students." },
  publish: { title: "Check & publish", hint: "What is ready, what is missing — then publish." },
};

/** Steps of each skill in the Teach and Practice parts (Publish is always "publish"). */
const STEPS_BY_SKILL = {
  grammar: { teach: ["text", "examples"], practice: ["quiz"] },
  vocabulary: { teach: ["text", "words", "examples"], practice: ["quiz"] },
  reading: { teach: ["text", "words"], practice: ["quiz"] },
  listening: { teach: ["text", "audio", "words"], practice: ["quiz"] },
  writing: { teach: ["text", "sample"], practice: ["writing"] },
};

/** Steps that may stay empty (shown as "optional"; they do not count as missing). */
const OPTIONAL_BY_SKILL = {
  // Vocabulary: the matching game is made from the words, so a quiz is extra
  vocabulary: ["examples", "quiz"],
};

/** The 3 parts of a skill with their steps: [{ key, title, steps: [{ key, title, hint, optional }] }] */
export const builderParts = (skill) => {
  const steps = STEPS_BY_SKILL[skill] ?? STEPS_BY_SKILL.grammar;
  const optional = OPTIONAL_BY_SKILL[skill] ?? [];
  const keys = { teach: steps.teach, practice: steps.practice, publish: ["publish"] };

  return BUILDER_PARTS.map((part) => ({
    ...part,
    steps: keys[part.key].map((key) => ({ key, ...BUILDER_STEPS[key], optional: optional.includes(key) })),
  }));
};

/** The same steps in one list, in order. */
export const builderSteps = (skill) => builderParts(skill).flatMap((part) => part.steps);

/** How many examples / words / questions make a step "done" (fewer = started). */
export const BUILDER_TARGETS = {
  examples: 8,
  words: 5,
  questions: 10,
};

/** The Start screen's lesson kinds: what each one is, in a few words. */
export const SKILL_HINTS = {
  grammar: "A rule, examples and a quiz",
  vocabulary: "New words and a matching game",
  reading: "A short text and questions",
  listening: "Audio, transcript and questions",
  writing: "A topic; a teacher gives feedback",
};
