import { QUESTION_TYPES, findOption } from "@/constants/learning";

/** An empty quiz question of a type, ready for QuestionFields (the pop-up and the lesson builder). */
export const emptyQuestion = (type = "multiple_choice") => ({
  type,
  prompt: "",
  explanation: "",
  explanation_km: "",
  points: 1,
  options: findOption(QUESTION_TYPES, type).newOptions(),
});
