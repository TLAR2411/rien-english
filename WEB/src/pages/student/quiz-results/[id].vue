<script setup>
import QuizResultQuestion from "@/components/learning/student/QuizResultQuestion.vue";
import { getQuizResult } from "@/services/site";
import { formatLearningDate } from "@/utils/learningDate";
import { pageTitle } from "@/utils/seo";
import {
  mistakesRoute,
  myQuizzesRoute,
  studentLessonRoute,
  studentQuizRoute,
} from "@/utils/studentRoutes";

/**
 * A quiz result (right after submit, or opened from My Quizzes), bold look (T102):
 * stars that pop in, "Passed!" / "Not passed yet", score tiles, a link to
 * "Practice my mistakes", then every question with the student's answer, the
 * correct answer and the explanation. Retry / Next lesson stay at the bottom.
 * Focus page: no tabs, so the student looks at the result.
 */
definePage({
  meta: {
    title: "Quiz result",
    layout: "student",
    requiresAuth: true,
    focus: true,
  },
});

const route = useRoute();
const { locale } = useI18n({ useScope: "global" });

const result = ref(null);
const notFound = ref(false);

const load = async () => {
  result.value = null;
  notFound.value = false;
  try {
    result.value = await getQuizResult(route.params.id);
    document.title = pageTitle(result.value.title);
  } catch {
    notFound.value = true;
  }
};
watch(() => route.params.id, load, { immediate: true });

const language = ref(locale.value === "km" ? "km" : "en");
const hasKhmer = computed(() =>
  result.value?.questions.some((question) => question.explanation_km),
);
const date = computed(() =>
  formatLearningDate(result.value?.finished_at, locale.value),
);
const rightCount = computed(
  () =>
    result.value?.questions.filter((question) => question.is_correct).length ??
    0,
);
const wrongCount = computed(() => (result.value?.questions.length ?? 0) - rightCount.value);
</script>

<template>
  <section class="quiz-result" :class="{ 'quiz-result--passed': result?.passed }">
    <RouterLink :to="myQuizzesRoute()" class="quiz-result__back">
      <VIcon icon="tabler-arrow-left" size="18" />
      {{ $t("My Quizzes") }}
    </RouterLink>

    <template v-if="result">
      <!-- Score -->
      <section class="score">
        <!-- Confetti (decoration, only when passed) -->
        <div v-if="result.passed" class="score__confetti" aria-hidden="true">
          <i v-for="n in 8" :key="n" />
        </div>

        <p class="score__lesson">{{ result.lesson?.title_en }}</p>

        <div class="score__stars" role="img" :aria-label="$t('{count} of 3 stars', { count: result.stars })">
          <VIcon
            v-for="n in 3"
            :key="n"
            :icon="n <= result.stars ? 'tabler-star-filled' : 'tabler-star'"
            class="score__star"
            :class="{ 'score__star--on': n <= result.stars, 'score__star--big': n === 2 }"
            :style="{ animationDelay: `${0.15 + n * 0.18}s` }"
          />
        </div>

        <h1 class="score__title">{{ result.passed ? $t("Passed") : $t("Not passed yet") }}</h1>
        <p class="score__sub">{{ result.title }} · {{ date }}</p>

        <div class="tiles">
          <div class="tile tile--blue">
            <span class="tile__value">{{ rightCount }}/{{ result.questions.length }}</span>
            <span class="tile__label">{{ $t("Correct") }}</span>
          </div>
          <div class="tile">
            <span class="tile__value">{{ result.percent }}%</span>
            <span class="tile__label">{{ $t("Pass score {score}%", { score: result.pass_score }) }}</span>
          </div>
          <div class="tile tile--orange">
            <span class="tile__value">{{ result.score }}/{{ result.total }}</span>
            <span class="tile__label">{{ $t("Points") }}</span>
          </div>
        </div>

        <p v-if="!result.passed" class="score__need">
          {{ $t("Not passed yet — you need {score}%", { score: result.pass_score }) }}
        </p>
      </section>

      <!-- Wrong answers go to "Practice my mistakes" -->
      <RouterLink v-if="wrongCount" :to="mistakesRoute()" class="mistakes">
        <span class="mistakes__icon"><VIcon icon="tabler-arrow-back-up" size="24" /></span>
        <span class="mistakes__text">
          <span class="mistakes__title">{{ $t("Learn from your mistakes") }}</span>
          <span class="mistakes__sub">{{ $t("Wrong answers are saved in “Practice my mistakes”.") }}</span>
        </span>
        <VIcon icon="tabler-chevron-right" size="22" />
      </RouterLink>

      <!-- Every question -->
      <section class="answers" aria-labelledby="quiz-answers">
        <h2 id="quiz-answers" class="answers__title">{{ $t("Your answers") }}</h2>
        <ol class="quiz-result__questions">
          <QuizResultQuestion
            v-for="(question, index) in result.questions"
            :key="question.id"
            :question="question"
            :number="index + 1"
            :language="language"
          />
        </ol>
      </section>

      <!-- Actions: at the bottom of the screen on phones -->
      <div v-if="result.lesson" class="actions">
        <RouterLink :to="studentQuizRoute(result.lesson.slug)" class="actions__btn actions__btn--retry">
          <VIcon icon="tabler-refresh" size="18" />
          {{ $t("Retry") }}
        </RouterLink>
        <RouterLink
          v-if="result.next_lesson"
          :to="studentLessonRoute(result.next_lesson.slug)"
          class="site-btn actions__btn"
        >
          {{ $t("Next lesson") }}
          <VIcon icon="tabler-arrow-right" size="18" />
        </RouterLink>
        <RouterLink v-else :to="studentLessonRoute(result.lesson.slug)" class="site-btn actions__btn">
          {{ $t("Back to the lesson") }}
        </RouterLink>
      </div>
    </template>

    <section v-else-if="notFound" class="score">
      <h1 class="score__title">{{ $t("Result not found") }}</h1>
      <RouterLink :to="myQuizzesRoute()" class="site-btn quiz-result__missing">{{ $t("My Quizzes") }}</RouterLink>
    </section>

    <VProgressLinear v-else indeterminate color="primary" />
  </section>
</template>

<style lang="scss" scoped>
// Bold look (T102): paper, black outlines, hard shadows, blue + orange only.

.quiz-result {
  display: flex;
  flex-direction: column;
  gap: 20px;
  max-width: 760px;
  margin-inline: auto;
}

.quiz-result__back {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 6px;
  min-height: 44px;
  color: var(--brand-ink) !important;
  font-weight: 700;
  text-decoration: none;
}

.quiz-result__missing {
  margin-block-start: 20px;
}

// ── Score ──
.score {
  position: relative;
  padding: clamp(24px, 4vw, 36px) clamp(16px, 3vw, 32px);
  overflow: hidden;
  border: 2.5px solid var(--brand-ink);
  border-radius: 24px;
  background: #fff;
  box-shadow: var(--bold-shadow-big);
  text-align: center;
}

.score__confetti i {
  position: absolute;
  width: 12px;
  height: 12px;
  border: 1.5px solid var(--brand-ink);
  background: var(--brand-orange);
  animation: confetti-fall 0.9s ease-out both;

  &:nth-child(even) {
    background: var(--brand-blue);
  }

  &:nth-child(3n) {
    border-radius: 50%;
  }

  &:nth-child(1) {
    inset-block-start: 14px;
    inset-inline-start: 6%;
    transform: rotate(41deg);
    animation-delay: 0.05s;
  }

  &:nth-child(2) {
    inset-block-start: 70px;
    inset-inline-start: 14%;
    transform: rotate(82deg);
    animation-delay: 0.10s;
  }

  &:nth-child(3) {
    inset-block-start: 26px;
    inset-inline-start: 24%;
    transform: rotate(123deg);
    animation-delay: 0.15s;
  }

  &:nth-child(4) {
    inset-block-start: 52px;
    inset-inline-start: 78%;
    transform: rotate(164deg);
    animation-delay: 0.20s;
  }

  &:nth-child(5) {
    inset-block-start: 12px;
    inset-inline-start: 88%;
    transform: rotate(205deg);
    animation-delay: 0.25s;
  }

  &:nth-child(6) {
    inset-block-start: 84px;
    inset-inline-start: 92%;
    transform: rotate(246deg);
    animation-delay: 0.30s;
  }

  &:nth-child(7) {
    inset-block-start: 40px;
    inset-inline-start: 66%;
    transform: rotate(287deg);
    animation-delay: 0.35s;
  }

  &:nth-child(8) {
    inset-block-start: 90px;
    inset-inline-start: 34%;
    transform: rotate(328deg);
    animation-delay: 0.40s;
  }
}

.score__lesson {
  position: relative;
  color: var(--brand-grey);
  font-size: 14px;
  font-weight: 600;
}

.score__stars {
  position: relative;
  display: flex;
  align-items: flex-end;
  justify-content: center;
  gap: 4px;
  margin-block-start: 12px;
}

.score__star {
  color: var(--brand-line);
  font-size: 54px;
  animation: star-pop 0.5s cubic-bezier(0.34, 1.6, 0.64, 1) both;

  &--big {
    margin-block-end: 12px;
    font-size: 70px;
  }

  &--on {
    color: var(--brand-orange);
    filter: drop-shadow(2px 2px 0 var(--brand-ink));
  }
}

.score__title {
  position: relative;
  margin-block-start: 8px !important;
  font-size: clamp(34px, 6vw, 46px);
  font-weight: 800;
  line-height: 1.1;
  letter-spacing: -0.04em;
}

.site--km .score__title {
  letter-spacing: 0;
  line-height: 1.35;
}

.score__sub {
  position: relative;
  margin-block-start: 4px !important;
  color: var(--brand-grey);
  font-size: 15px;
}

.tiles {
  position: relative;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  max-width: 520px;
  margin: 22px auto 0;
}

.tile {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 12px 6px;
  border: var(--bold-line);
  border-radius: 16px;
  background: #fff;
  box-shadow: 3px 3px 0 var(--brand-ink);

  &--blue {
    background: var(--brand-blue);
    color: #fff;
  }

  &--orange {
    background: var(--brand-orange);
  }
}

.tile__value {
  font-size: clamp(22px, 4vw, 28px);
  font-weight: 800;
  line-height: 1.2;
}

.tile__label {
  font-size: 12px;
  font-weight: 700;
  line-height: 1.3;
}

.score__need {
  position: relative;
  margin-block-start: 16px !important;
  color: var(--brand-orange-text);
  font-weight: 700;
}

// ── Mistakes link ──
.mistakes {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px;
  border: var(--bold-line);
  border-radius: 20px;
  background: var(--brand-ink);
  box-shadow: 5px 5px 0 var(--brand-orange);
  color: var(--brand-bg) !important;
  text-decoration: none;
  transition: transform 0.15s;

  &:hover {
    transform: translate(-2px, -2px);
  }
}

.mistakes__icon {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 46px;
  height: 46px;
  border-radius: 12px;
  background: var(--brand-orange);
  color: var(--brand-ink);
}

.mistakes__text {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-width: 0;
}

.mistakes__title {
  font-size: 17px;
  font-weight: 800;
}

.mistakes__sub {
  color: #cfc8bb;
  font-size: 14px;
}

// ── Answers ──
.answers {
  padding: clamp(16px, 3vw, 24px);
  border: var(--bold-line);
  border-radius: 20px;
  background: #fff;
  box-shadow: var(--bold-shadow);
}

.answers__title {
  margin-block-end: 8px !important;
  font-size: 20px;
  font-weight: 800;
}

.quiz-result__questions {
  margin: 0;
  padding: 0;
  list-style: none;
}

// ── Actions ──
.actions {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
  gap: 12px;

  // Phones: stay at the bottom of the screen
  @media (max-width: 767px) {
    position: sticky;
    z-index: 5;
    inset-block-end: 0;
    margin-inline: -16px;
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
    border-block-start: var(--bold-line);
    background: var(--brand-bg);
  }
}

.actions__btn {
  min-height: 54px;
  font-size: 17px;

  &--retry {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    border: var(--bold-line);
    border-radius: 14px;
    background: #fff;
    box-shadow: 3px 3px 0 var(--brand-ink);
    color: var(--brand-ink) !important;
    font-weight: 800;
    text-decoration: none;
  }
}

@keyframes star-pop {
  from {
    opacity: 0;
    transform: scale(0) rotate(-25deg);
  }
}

@keyframes confetti-fall {
  from {
    opacity: 0;
    transform: translateY(-30px) rotate(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .score__star,
  .score__confetti i {
    animation: none;
  }

  .mistakes:hover {
    transform: none;
  }
}
</style>
