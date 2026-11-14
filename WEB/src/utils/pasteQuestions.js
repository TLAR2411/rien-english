import { QUESTION_TYPES, findOption } from "@/constants/learning";

/*
 * "Paste many" in the lesson builder's quiz: one multiple-choice question per line.
 *   She ___ in a bank. | work | *works | working || He, she, it + verb-s.
 * Answers are split with |, * marks the right one, || starts the reason (optional).
 * (Messages write | as {'|'}: vue-i18n reads a plain | as "plural forms".)
 */

const [MIN_ANSWERS, MAX_ANSWERS] = findOption(QUESTION_TYPES, "multiple_choice").limits;

export const PASTE_EXAMPLE = [
  "She ___ in a bank. | work | *works | working || He, she, it + verb-s.",
  "They ___ coffee every day. | *drink | drinks | drinking",
].join("\n");

/** Every non-empty line → { line, question } or { line, error } (error = an English message to translate). */
export const parseQuestionLines = (text) =>
  String(text ?? "")
    .split("\n")
    .map((raw, index) => ({ line: index + 1, raw: raw.trim() }))
    .filter(({ raw }) => raw)
    .map(({ line, raw }) => {
      const [main, explanation = ""] = raw.split("||").map((part) => part.trim());
      const [prompt, ...answers] = main.split("|").map((part) => part.trim()).filter(Boolean);
      const right = answers.filter((answer) => answer.startsWith("*")).length;

      if (!prompt || answers.length < MIN_ANSWERS)
        return { line, error: "Write the question and at least {min} answers, split with {'|'}." };
      if (answers.length > MAX_ANSWERS) return { line, error: "Use {max} answers or fewer." };
      if (right !== 1) return { line, error: "Put * before exactly one right answer." };

      return {
        line,
        question: {
          type: "multiple_choice",
          prompt,
          explanation,
          explanation_km: "",
          points: 1,
          options: answers.map((answer) => ({ text: answer.replace(/^\*\s*/, ""), is_correct: answer.startsWith("*") })),
        },
      };
    });

export const PASTE_LIMITS = { min: MIN_ANSWERS, max: MAX_ANSWERS };
