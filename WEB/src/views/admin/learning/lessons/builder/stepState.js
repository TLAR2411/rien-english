import {
  RECOMMENDED_EXAMPLES,
  RECOMMENDED_QUESTIONS,
  RECOMMENDED_VOCABULARY_WORDS,
  RECOMMENDED_WORDS,
} from "@/constants/learning";

/*
 * How far each step of the lesson builder is: "done" (✓), "part" (started)
 * or "todo" (empty). `lesson` = the builder's form + the counts from the API
 * (examples_count, words_count, questions_count).
 */

const hasText = (html) => Boolean(String(html ?? "").replace(/<[^>]+>/g, "").trim());

const byCount = (count, min) => (count >= min ? "done" : count > 0 ? "part" : "todo");

/** "Started" counts as done only when both halves are there (e.g. English and Khmer). */
const both = (a, b) => (a && b ? "done" : a || b ? "part" : "todo");

export const STEP_STATE = {
  text: (lesson) => both(hasText(lesson.content), hasText(lesson.content_km)),
  examples: (lesson) => byCount(lesson.examples_count ?? 0, RECOMMENDED_EXAMPLES.min),
  words: (lesson) =>
    byCount(
      lesson.words_count ?? 0,
      (lesson.skill === "vocabulary" ? RECOMMENDED_VOCABULARY_WORDS : RECOMMENDED_WORDS).min,
    ),
  audio: (lesson) => both(Boolean(lesson.audio_url), hasText(lesson.transcript)),
  sample: (lesson) => (hasText(lesson.sample_answer) ? "done" : "todo"),
  quiz: (lesson) => byCount(lesson.questions_count ?? 0, RECOMMENDED_QUESTIONS.min),
  writing: (lesson) => both(Boolean(lesson.writing_prompt?.trim()), (lesson.checklist ?? []).some((item) => item.trim())),
  publish: (lesson) => (lesson.status === "published" ? "done" : "todo"),
};

export const stepState = (key, lesson) => STEP_STATE[key]?.(lesson) ?? "todo";
