import { useQuizDraft } from "@/composables/useQuizDraft";
import { getStudentQuiz, submitQuiz } from "@/services/site";
import { toAnswerList } from "@/utils/quiz";

/**
 * A lesson's quiz inside the lesson page (Practice step): load it (questions
 * without answers), keep the answers as a draft in this browser, and send them.
 * The API grades the answers; `submit()` returns the graded result.
 */
export function useLessonQuiz(slug) {
  const quiz = ref(null);
  const notFound = ref(false);
  const answers = ref({});
  const startedAt = ref(null);
  const isSubmitting = ref(false);

  const draft = useQuizDraft(() => quiz.value?.id);

  const load = async () => {
    quiz.value = null;
    notFound.value = false;
    try {
      quiz.value = await getStudentQuiz(toValue(slug));
      // The draft is saved per quiz id, so read it after the quiz is loaded
      const saved = draft.read();
      answers.value = saved?.answers ?? {};
      startedAt.value = saved?.started_at ?? new Date().toISOString();
    } catch {
      notFound.value = true;
    }
  };

  watch(answers, (value) => quiz.value && draft.write(value, startedAt.value), { deep: true });

  const submit = async () => {
    if (isSubmitting.value) return null;
    isSubmitting.value = true;
    try {
      const result = await submitQuiz(quiz.value.id, {
        answers: toAnswerList(answers.value, quiz.value.questions),
        started_at: startedAt.value,
      });
      draft.clear();
      return result;
    } finally {
      isSubmitting.value = false;
    }
  };

  return { quiz, notFound, answers, startedAt, isSubmitting, load, submit };
}
