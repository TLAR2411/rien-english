/*
 * Question types that fill in their answers by themselves (QuestionFields.vue):
 * - Find the error: the sentence is split into one part per word; the teacher taps the wrong one.
 * - Word order: the sentence the teacher writes is the answer. Students see the prompt above the
 *   mixed-up words, so the prompt is only a hint (default WORD_ORDER_PROMPT) — never the sentence.
 */

export const WORD_ORDER_PROMPT = "Put the words in order.";

/** The question as the API wants it: points as a number, a word order prompt when the hint is empty. */
export const toSave = (question) => ({
  ...question,
  prompt: question.prompt.trim() || (question.type === "word_order" ? WORD_ORDER_PROMPT : ""),
  points: Number(question.points) || 1,
});

const wordsOf =(sentence) => String(sentence ?? "").trim().split(/\s+/).filter(Boolean);

/**
 * The sentence → its parts, keeping the wrong word marked when it is still there
 * (same place first, else the first part with the same text).
 */
export const partsOf = (sentence, oldParts = []) => {
  const words = wordsOf(sentence);
  const oldIndex = oldParts.findIndex((part) => part.is_correct);
  const oldText = oldParts[oldIndex]?.text;
  const wrong = words[oldIndex] === oldText ? oldIndex : words.indexOf(oldText);

  return words.map((text, index) => ({ text, is_correct: index === wrong }));
};
