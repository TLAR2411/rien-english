/*
 * "Make questions from examples" in the lesson builder's quiz.
 * Each example sentence becomes a draft question the teacher checks before adding:
 *   - Fill in the blank: one word becomes ___ and is the answer.
 *   - Word order: the sentence is the answer; students get its words mixed up.
 * The Khmer translation is the Khmer explanation (and the word order hint).
 * Nothing here talks to the API: the drafts are saved only when the teacher adds them.
 */

// Words that are rarely the point of a grammar example (the first other word is blanked)
const SKIP_WORDS = new Set([
  "i", "you", "he", "she", "it", "we", "they", "a", "an", "the",
  "my", "your", "his", "her", "its", "our", "their", "this", "that", "these", "those", "there",
]);

// Punctuation around a word stays in the sentence, not in the answer
const PUNCTUATION = /^[^\p{L}\p{N}']+|[^\p{L}\p{N}']+$/gu;

export const DRAFT_TYPES = ["fill_blank", "word_order"];

/** The words of a sentence (split on spaces). */
export const wordsOf = (sentence) => String(sentence ?? "").trim().split(/\s+/).filter(Boolean);

/** A word without the punctuation around it ("bank." → "bank"). */
export const bareWord = (word) => String(word ?? "").replace(PUNCTUATION, "");

/** The word to blank when the teacher has not picked one: the first word that is not a pronoun or "a / the". */
export const guessBlank = (words) => {
  const index = words.findIndex((word) => bareWord(word) && !SKIP_WORDS.has(bareWord(word).toLowerCase()));
  return index === -1 ? 0 : index;
};

const normal = (text) => String(text ?? "").trim().toLowerCase();

/** The sentence a question was made from: word order → its answer, fill in the blank → its prompt with ___ filled in. */
const sourceSentence = (question) => {
  const answer = question.options?.[0]?.text ?? "";
  if (question.type === "word_order") return normal(answer);
  if (question.type === "fill_blank") return normal(question.prompt.replace("___", answer));
  return null;
};

/**
 * One draft row per example; types take turns (fill, order, fill …) so the quiz is mixed.
 * Examples already used by a question of the quiz are not picked (isUsed).
 */
export const draftsFromExamples = (examples, questions = []) => {
  const used = new Set(questions.map(sourceSentence).filter(Boolean));

  return examples
    .filter((example) => wordsOf(example.sentence).length >= 2)
    .map((example, index) => {
      const words = wordsOf(example.sentence);
      const draft = {
        id: example.id,
        sentence: example.sentence.trim(),
        translationKm: example.translation_km?.trim() ?? "",
        words,
        type: DRAFT_TYPES[index % DRAFT_TYPES.length],
        blank: guessBlank(words),
      };
      const isUsed = used.has(normal(draft.sentence));

      return { ...draft, isUsed, picked: !isUsed };
    });
};

/** A draft → a question the API accepts (same shape as the question form). */
export const toQuestion = (draft) => {
  const base = { type: draft.type, explanation: "", explanation_km: draft.translationKm, points: 1 };

  if (draft.type === "word_order") {
    return {
      ...base,
      prompt: draft.translationKm ? `Put the words in order: ${draft.translationKm}` : "Put the words in order.",
      options: [{ text: draft.sentence, is_correct: true }],
    };
  }

  const word = draft.words[draft.blank];
  const answer = bareWord(word);
  const prompt = draft.words.map((item, index) => (index === draft.blank ? item.replace(answer, "___") : item)).join(" ");

  return { ...base, prompt, options: [{ text: answer, is_correct: true }] };
};
