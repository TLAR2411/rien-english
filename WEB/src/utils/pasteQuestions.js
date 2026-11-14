import { QUESTION_TYPES, findOption } from "@/constants/learning";
import { WORD_ORDER_PROMPT } from "@/views/admin/learning/lessons/quiz/smartTypes";

/*
 * "Paste many" in the lesson builder's quiz: one question per line.
 * A short tag at the start picks the type (no tag = multiple choice, so old pastes still work):
 *   She ___ in a bank. | work | *works | working        multiple choice (MC: is optional)
 *   TF: She is a teacher. | *True | False                true / false
 *   FILL: She ___ in a bank. | works | is working        fill in the blank (every answer is accepted)
 *   ORDER: She works in a bank.                          word order (the sentence is the answer)
 *   ERROR: She *go to school every day. | goes           find the error (* marks the wrong word)
 * After the question: || reason in English || reason in Khmer (both optional).
 * Error messages are English keys to translate with their params.
 * (Messages write | as {'|'}: vue-i18n reads a plain | as "plural forms".)
 */

export const PASTE_EXAMPLE = [
  "She ___ in a bank. | work | *works | working || He, she, it + verb-s.",
  "TF: She is a teacher. | *True | False",
  "FILL: They ___ coffee every day. | drink",
  "ORDER: She works in a bank.",
  "ERROR: She *go to school every day. | goes || He, she, it + verb-s. || he, she, it + កិរិយាស័ព្ទ + s",
].join("\n");

/** The tags shown in the help, in order. */
export const PASTE_FORMATS = [
  { tag: "", type: "multiple_choice", sample: "She ___ a nurse. | *is | are | am" },
  { tag: "TF:", type: "true_false", sample: "TF: The sun is cold. | True | *False" },
  { tag: "FILL:", type: "fill_blank", sample: "FILL: They ___ students. | are | 're" },
  { tag: "ORDER:", type: "word_order", sample: "ORDER: I like green tea." },
  { tag: "ERROR:", type: "find_error", sample: "ERROR: He *are my brother. | is" },
];

const TAGS = { MC: "multiple_choice", TF: "true_false", FILL: "fill_blank", ORDER: "word_order", ERROR: "find_error" };

// "TF:" / "fill :" at the start of a line. A tag-like word we do not know (e.g. "FIL:") is an error.
const TAG_PATTERN = /^([A-Za-z]{2,6})\s*:\s*/;

const limitsOf = (type) => findOption(QUESTION_TYPES, type).limits;
const split = (text, separator) => text.split(separator).map((part) => part.trim());
const isRight = (answer) => answer.startsWith("*");
const withoutStar = (answer) => answer.replace(/^\*\s*/, "");
const fail = (error, params = {}) => ({ error, params });

/** Checks the number of answers for a type → an error or null. */
const countError = (type, count) => {
  const [min, max] = limitsOf(type);
  if (count < min) return fail("Write at least {min} answers, split with {'|'}.", { min });
  if (count > max) return fail("Use {max} answers or fewer.", { max });
  return null;
};

// ---- One builder per type: (prompt, answers) → { question fields } or { error } ----

const choice = (type) => (prompt, answers) => {
  const error = countError(type, answers.length);
  if (error) return error;
  if (answers.filter(isRight).length !== 1) return fail("Put * before exactly one right answer.");
  return { prompt, options: answers.map((answer) => ({ text: withoutStar(answer), is_correct: isRight(answer) })) };
};

const trueFalse = (prompt, answers) => {
  const words = answers.map((answer) => withoutStar(answer).toLowerCase());
  if (answers.length !== 2 || !words.includes("true") || !words.includes("false"))
    return fail("Write {'|'} True {'|'} False after the sentence.");
  return choice("true_false")(prompt, answers);
};

const fillBlank = (prompt, answers) => {
  if (!prompt.includes("___")) return fail("Write ___ for the blank.");
  const error = countError("fill_blank", answers.length);
  if (error) return error;
  return { prompt, options: answers.map((answer) => ({ text: withoutStar(answer), is_correct: true })) };
};

const wordOrder = (sentence, others) => {
  if (sentence.split(/\s+/).length < 2) return fail("Write a sentence of at least 2 words.");
  const answers = [sentence, ...others.map(withoutStar)];
  const error = countError("word_order", answers.length);
  if (error) return error;
  return { prompt: WORD_ORDER_PROMPT, options: answers.map((text) => ({ text, is_correct: true })) };
};

const findError = (marked, fixes) => {
  const words = marked.split(/\s+/);
  const wrong = words.filter(isRight);
  if (wrong.length !== 1) return fail("Put * before the one wrong word.");
  if (fixes.length > 1) return fail("Write only one right word after {'|'}.");

  // Each word is a part the student can tap
  const options = words.map((word) => ({ text: withoutStar(word), is_correct: isRight(word) })).filter((part) => part.text);
  const [min, max] = limitsOf("find_error");
  if (options.length < min || options.length > max) return fail("Write a sentence of {min} to {max} words.", { min, max });

  return {
    prompt: options.map((part) => part.text).join(" "),
    options,
    fix: fixes[0] ? `${withoutStar(wrong[0])} → ${fixes[0]}` : "",
  };
};

const BUILDERS = {
  multiple_choice: choice("multiple_choice"),
  true_false: trueFalse,
  fill_blank: fillBlank,
  word_order: wordOrder,
  find_error: findError,
};

/** One line → { question } or { error, params }. */
const parseLine = (raw) => {
  const tagMatch = raw.match(TAG_PATTERN);
  const tag = tagMatch?.[1].toUpperCase();
  // Only an all-capitals word is a typo of a tag ("FIL:"); "Note: …" stays a normal question
  const looksLikeTag = tag && tag === tagMatch[1];
  if (looksLikeTag && !TAGS[tag]) return fail("Unknown tag {tag}. Use TF, FILL, ORDER or ERROR.", { tag: `${tag}:` });

  const type = TAGS[tag] ?? "multiple_choice";
  const body = TAGS[tag] ? raw.slice(tagMatch[0].length) : raw;

  const [main, explanation = "", explanationKm = "", ...extra] = split(body, "||");
  if (extra.length) return fail("Use {'|'}{'|'} only twice: English reason, then Khmer reason.");

  const [prompt, ...rest] = split(main, "|");
  if (!prompt) return fail("Write the question first.");
  const answers = rest.filter(Boolean);

  const built = BUILDERS[type](prompt, answers);
  if (built.error) return built;

  const { fix = "", ...fields } = built;
  return {
    question: {
      type,
      ...fields,
      explanation: [fix, explanation].filter(Boolean).join(". "),
      explanation_km: explanationKm,
      points: 1,
    },
  };
};

/** Every non-empty line → { line, question } or { line, error, params } (error = an English message to translate). */
export const parseQuestionLines = (text) =>
  String(text ?? "")
    .split("\n")
    .map((raw, index) => ({ line: index + 1, raw: raw.trim() }))
    .filter(({ raw }) => raw)
    .map(({ line, raw }) => ({ line, ...parseLine(raw) }));
