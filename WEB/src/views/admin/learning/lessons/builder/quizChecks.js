import { QUESTION_TYPES, RECOMMENDED_QUESTIONS, findOption } from "@/constants/learning";

/*
 * Quiz checks on the Check & Publish step: warnings only, they never block publishing.
 * `questions` = the quiz's questions from the admin API ({ type, explanation, explanation_km }).
 * Each check → { key, text, params } (text = an English message to translate with its params).
 * No questions → no checks (the empty quiz shows in "Needs work" / "Optional").
 */

const hasExplanation = (question) => Boolean(question.explanation?.trim() || question.explanation_km?.trim());

export const quizChecks = (questions = []) => {
  if (!questions.length) return [];
  const checks = [];

  if (questions.length < RECOMMENDED_QUESTIONS.min)
    checks.push({
      key: "few",
      text: "Only {count} questions. {min} or more is best.",
      params: { count: questions.length, min: RECOMMENDED_QUESTIONS.min },
    });

  const types = new Set(questions.map((question) => question.type));
  if (questions.length > 1 && types.size === 1)
    checks.push({
      key: "same-type",
      text: "All questions are “{type}”. Mix in other types.",
      params: { type: findOption(QUESTION_TYPES, questions[0].type)?.title ?? questions[0].type }, // translate it too
    });

  const unexplained = questions.filter((question) => !hasExplanation(question)).length;
  if (unexplained)
    checks.push({
      key: "no-explanation",
      text: unexplained === questions.length ? "No question has an explanation yet." : "{count} questions have no explanation.",
      params: { count: unexplained },
    });

  return checks;
};
