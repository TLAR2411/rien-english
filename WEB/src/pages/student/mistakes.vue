<script setup>
import QuizPlayer from "@/components/learning/student/QuizPlayer.vue";
import QuizResultQuestion from "@/components/learning/student/QuizResultQuestion.vue";
import SiteLoadError from "@/components/site/SiteLoadError.vue";
import { checkMistakes, getMistakes } from "@/services/site";
import { toAnswerList } from "@/utils/quiz";
import { studentDashboardRoute, studentLessonRoute } from "@/utils/studentRoutes";

/**
 * Practice my mistakes (T69): a short round of the quiz questions the student got wrong.
 * Right → the question leaves the list; wrong → it stays for next time.
 * Answers are checked by the API (no correct answers in the browser before that).
 * Steps: intro (how many are left) → round (QuizPlayer) → result.
 */
definePage({
  meta: {
    title: "Practice my mistakes",
    layout: "student",
    requiresAuth: true,
  },
});

const { t, locale } = useI18n({ useScope: "global" });

const step = ref("loading"); // loading | intro | round | result
const count = ref(0);
const questions = ref([]);
const answers = ref({});
const result = ref(null);
const isSubmitting = ref(false);

// QuizPlayer shows a quiz: here it has no lesson, pass score or time limit
const quiz = computed(() => ({ title: t("Practice my mistakes"), questions: questions.value }));
const language = computed(() => (locale.value === "km" ? "km" : "en"));

const load = async () => {
  step.value = "loading";
  try {
    const data = await getMistakes();
    count.value = data.count;
    questions.value = data.questions;
    step.value = "intro";
  } catch {
    step.value = "error"; // no endless spinner: show "Try again"
  }
};
onMounted(load);

const start = () => {
  answers.value = {};
  step.value = "round";
  window.scrollTo({ top: 0 });
};

const submit = async () => {
  if (isSubmitting.value) return;
  isSubmitting.value = true;
  try {
    result.value = await checkMistakes({ answers: toAnswerList(answers.value, questions.value) });
    count.value = result.value.left;
    step.value = "result";
    window.scrollTo({ top: 0 });
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <section class="mistakes">
    <VProgressLinear v-if="step === 'loading'" indeterminate color="primary" />

    <SiteLoadError v-else-if="step === 'error'" @retry="load" />

    <!-- Intro: how many mistakes are left -->
    <div v-else-if="step === 'intro'" class="mistakes__intro">
      <VIcon icon="tabler-arrow-back-up" size="40" class="mistakes__icon" />
      <h1 class="mistakes__title">{{ $t("Practice my mistakes") }}</h1>

      <template v-if="count">
        <p class="mistakes__sub">
          {{ $t("{count} questions you got wrong before. Answer one right and it leaves your list.", { count }) }}
        </p>
        <button type="button" class="site-btn mistakes__btn" @click="start">
          {{ $t("Start · {count} questions", { count: questions.length }) }}
          <VIcon icon="tabler-arrow-right" size="20" />
        </button>
      </template>

      <template v-else>
        <p class="mistakes__sub">
          {{ $t("No mistakes to practice. When you get a quiz question wrong, it comes here so you can try it again.") }}
        </p>
        <RouterLink :to="studentDashboardRoute()" class="site-btn mistakes__btn">{{ $t("Go to Home") }}</RouterLink>
      </template>
    </div>

    <!-- The round -->
    <QuizPlayer
      v-else-if="step === 'round'"
      v-model:answers="answers"
      :quiz="quiz"
      :close-to="studentDashboardRoute()"
      :submitting="isSubmitting"
      @submit="submit"
    />

    <!-- Result -->
    <template v-else-if="step === 'result'">
      <div class="mistakes__intro">
        <p class="mistakes__score">{{ result.score }} / {{ result.total }}</p>
        <h1 class="mistakes__title">{{ $t("{right} of {total} questions right", { right: result.score, total: result.total }) }}</h1>
        <p class="mistakes__sub">
          {{ result.left ? $t("{count} mistakes left in your list.", { count: result.left }) : $t("No mistakes left. Well done!") }}
        </p>
        <button v-if="result.left" type="button" class="site-btn mistakes__btn" @click="load">
          {{ $t("Practice again") }}
          <VIcon icon="tabler-refresh" size="20" />
        </button>
        <RouterLink v-else :to="studentDashboardRoute()" class="site-btn mistakes__btn">{{ $t("Go to Home") }}</RouterLink>
        <RouterLink v-if="result.left" :to="studentDashboardRoute()" class="site-link">{{ $t("Go to Home") }}</RouterLink>
      </div>

      <section class="mistakes__answers" aria-labelledby="mistakes-answers">
        <h2 id="mistakes-answers" class="mistakes__answers-title">{{ $t("Your answers") }}</h2>
        <ol class="mistakes__list">
          <QuizResultQuestion
            v-for="(question, index) in result.questions"
            :key="question.id"
            :question="question"
            :number="index + 1"
            :language="language"
          >
            <RouterLink
              v-if="question.lesson && !question.is_correct"
              :to="studentLessonRoute(question.lesson.slug)"
              class="site-link mistakes__lesson"
            >
              <VIcon icon="tabler-book" size="18" />
              {{ $t("Read the lesson again: {title}", { title: question.lesson.title_en }) }}
            </RouterLink>
          </QuizResultQuestion>
        </ol>
      </section>
    </template>
  </section>
</template>

<style lang="scss" scoped>
.mistakes {
  max-width: 760px;
  margin-inline: auto;
}

.mistakes__intro {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding-block: 32px 24px;
  text-align: center;
}

.mistakes__icon {
  color: var(--brand-blue);
}

.mistakes__title {
  font-size: clamp(26px, 4vw, 32px);
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.mistakes__sub {
  max-width: 460px;
  color: var(--brand-grey);
  font-size: 17px;
  line-height: 1.6;
}

.mistakes__btn {
  min-width: 220px;
  margin-block-start: 8px;
}

.mistakes__score {
  font-size: 56px;
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.1;
}

.mistakes__answers {
  padding-block-start: 16px;
  border-block-start: 1px solid var(--brand-line);
}

.mistakes__answers-title {
  font-size: 18px;
  font-weight: 700;
}

.mistakes__list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.mistakes__lesson {
  margin-block-start: 8px;
}
</style>
