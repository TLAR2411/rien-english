import { useLearningSounds } from "@/composables/useLearningSounds";
import { useQuizDraft } from "@/composables/useQuizDraft";
import { checkQuizAnswer, getStudentQuiz, submitQuiz } from "@/services/site";
import { toAnswerList } from "@/utils/quiz";

/**
 * A lesson's quiz inside the lesson page (Practice step): load it (questions
 * without answers), keep the answers as a draft in this browser, and send them.
 * The API grades the answers; `submit()` returns the graded result.
 *
 * Check each answer (T89, when `checkEach` is on): `check(questionId)` sends one answer
 * and keeps the result in `checks` ({ [questionId]: result }). The server keeps the first
 * check of a question, so a checked answer cannot change (a reload shows it again).
 * A new check plays a short right / wrong sound (T90; Me → Sounds turns it off).
 */
export function useLessonQuiz(slug) {
  const quiz = ref(null);
  const notFound = ref(false);
  const answers = ref({});
  const startedAt = ref(null);
  const isSubmitting = ref(false);
  const checks = ref({});
  const checkingId = ref(null);

  const draft = useQuizDraft(() => quiz.value?.id);
  const sounds = useLearningSounds();
  const checkEach = computed(() => Boolean(quiz.value?.check_each));

  /** The checked answers win over the draft (the server scores them). */
  const applyCheck = (result) => {
    checks.value = { ...checks.value, [result.id]: result };
    answers.value = { ...answers.value, [result.id]: result.your_answer };
  };

  const load = async () => {
    quiz.value = null;
    notFound.value = false;
    checks.value = {};
    try {
      quiz.value = await getStudentQuiz(toValue(slug));
      // The draft is saved per quiz id, so read it after the quiz is loaded
      const saved = draft.read();
      answers.value = saved?.answers ?? {};
      startedAt.value = saved?.started_at ?? new Date().toISOString();
      (quiz.value.checks ?? []).forEach(applyCheck);
    } catch {
      notFound.value = true;
    }
  };

  watch(answers, (value) => quiz.value && draft.write(value, startedAt.value), { deep: true });

  const check = async (questionId) => {
    if (checkingId.value || checks.value[questionId]) return;
    checkingId.value = questionId;
    try {
      const result = await checkQuizAnswer(quiz.value.id, { question_id: questionId, answer: answers.value[questionId] });
      applyCheck(result);
      sounds.play(result.is_correct ? "right" : "wrong");
    } catch (error) {
      // Turned off in Admin while the student was answering: go on the old way (all answers at the end)
      if (error?.response?.status === 403) quiz.value = { ...quiz.value, check_each: false };
    } finally {
      checkingId.value = null;
    }
  };

  const submit = async () => {
    if (isSubmitting.value) return null;
    isSubmitting.value = true;
    try {
      const result = await submitQuiz(quiz.value.id, {
        answers: toAnswerList(answers.value, quiz.value.questions),
        started_at: startedAt.value,
      });
      draft.clear();
      checks.value = {};
      return result;
    } finally {
      isSubmitting.value = false;
    }
  };

  return { quiz, notFound, answers, startedAt, isSubmitting, checkEach, checks, checkingId, load, check, submit };
}
