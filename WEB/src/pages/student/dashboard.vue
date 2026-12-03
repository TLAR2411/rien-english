<script setup>
import TypingFightCard from "@/components/games/typing-fight/TypingFightCard.vue";
import { SKILLS, findOption } from "@/constants/learning";
import { getLearningPath, getStudentDashboard } from "@/services/site";
import { useAuthStore } from "@/stores/authStore";
import { mistakesRoute, placementRoute, studentLessonRoute, studentLessonsRoute, wordReviewRoute } from "@/utils/studentRoutes";

/**
 * The Home tab: one big "Continue" (the lesson to do now), the streak,
 * today's goal, "Review words" and "Practice my mistakes" (when there are some), the Typing Fight game, and the next
 * 2 lessons. New students who have not taken the placement test are invited
 * to find their level first.
 */
definePage({
  meta: {
    title: "Home",
    layout: "student",
    requiresAuth: true,
  },
});

const auth = useAuthStore();
const { locale } = useI18n({ useScope: "global" });

const data = ref(null);
const path = ref(null);
const isLoading = ref(true);

onMounted(async () => {
  try {
    const [dashboard, learning] = await Promise.all([getStudentDashboard(), getLearningPath()]);
    data.value = dashboard;
    path.value = learning;
  } finally {
    isLoading.value = false;
  }
});

const isKhmer = computed(() => locale.value === "km");
const name = computed(() => auth.user?.name_en || auth.user?.name_kh || "");
const skillTitle = (value) => findOption(SKILLS, value)?.title ?? value;

// The lesson to do now and the 2 after it, from the Learn path
const lessons = computed(() => path.value?.lessons ?? []);
const currentIndex = computed(() => lessons.value.findIndex((lesson) => lesson.state === "current"));
const current = computed(() => lessons.value[currentIndex.value] ?? null);
const upNext = computed(() =>
  currentIndex.value < 0
    ? []
    : lessons.value
        .map((lesson, index) => ({ ...lesson, number: index + 1 }))
        .filter((lesson) => lesson.state === "todo" && lesson.number > currentIndex.value + 1)
        .slice(0, 2),
);

const streak = computed(() => data.value?.streak ?? { current: 0, today_done: false });
const today = computed(() => data.value?.today ?? { done: 0, goal: 1 });
const goalPercent = computed(() => Math.min(100, Math.round((today.value.done / Math.max(1, today.value.goal)) * 100)));
</script>

<template>
  <section class="home">
    <header>
      <h1 class="home__hello">
        {{ $t("Hello") }}<template v-if="name">, {{ name }}</template>
      </h1>
      <p class="home__sub">{{ $t("Let's keep learning.") }}</p>
    </header>

    <VProgressLinear v-if="isLoading" indeterminate color="primary" />

    <template v-else>
      <!-- New student: find the level first -->
      <RouterLink v-if="data && !data.placement_taken" :to="placementRoute()" class="home-link home-link--blue">
        <VIcon icon="tabler-target-arrow" size="26" class="home-link__icon" />
        <span class="home-link__text">
          <span class="home-link__title">{{ $t("Find your level") }}</span>
          <span class="home-link__sub">{{ $t("A short test, so your lessons start at the right level.") }}</span>
        </span>
        <VIcon icon="tabler-chevron-right" size="20" />
      </RouterLink>

      <!-- Continue: the one main button -->
      <section v-if="current" class="continue" aria-labelledby="home-continue">
        <p class="continue__label">{{ $t("Continue · Lesson {n}", { n: currentIndex + 1 }) }}</p>
        <div>
          <h2 id="home-continue" class="continue__title">{{ current.title_en }}</h2>
          <p v-if="isKhmer && current.title_km" class="continue__km site-km">{{ current.title_km }}</p>
          <p class="continue__meta">{{ $t(skillTitle(current.skill)) }} · {{ $t("Level {code}", { code: path.level.code }) }}</p>
        </div>
        <RouterLink :to="studentLessonRoute(current.slug)" class="site-btn continue__btn">
          {{ $t("Continue") }}
          <VIcon icon="tabler-arrow-right" size="20" />
        </RouterLink>
      </section>

      <section v-else-if="lessons.length" class="continue">
        <h2 class="continue__title">{{ $t("You finished every lesson in this level. Well done!") }}</h2>
        <p class="continue__meta">{{ $t("More lessons are coming soon.") }}</p>
        <RouterLink :to="studentLessonsRoute()" class="site-btn continue__btn">{{ $t("See all lessons") }}</RouterLink>
      </section>

      <!-- Streak and today's goal -->
      <div class="tiles">
        <div class="tile">
          <VIcon icon="tabler-flame" size="24" class="tile__flame" :class="{ 'tile__flame--off': !streak.current }" />
          <span class="tile__value">{{ $t("{count} days", { count: streak.current }) }}</span>
          <span class="tile__caption">
            {{ streak.today_done ? $t("Streak · you learned today") : $t("Streak · learn today to keep it") }}
          </span>
        </div>
        <div class="tile">
          <VIcon icon="tabler-target" size="24" class="tile__goal" />
          <span class="tile__value">{{ today.done }} / {{ today.goal }}</span>
          <span class="tile__caption">{{ $t("Today's goal · lessons") }}</span>
          <span class="tile__bar" role="progressbar" :aria-valuenow="goalPercent" aria-valuemin="0" aria-valuemax="100">
            <span :style="{ width: `${goalPercent}%` }" />
          </span>
        </div>
      </div>

      <!-- Review words: saved words due today -->
      <RouterLink v-if="data?.words_due" :to="wordReviewRoute()" class="home-link">
        <VIcon icon="tabler-cards" size="26" class="home-link__icon" />
        <span class="home-link__text">
          <span class="home-link__title">{{ $t("Review words") }}</span>
          <span class="home-link__sub">{{ $t("{count} words to review today", { count: data.words_due }) }}</span>
        </span>
        <VIcon icon="tabler-chevron-right" size="20" />
      </RouterLink>

      <!-- Practice my mistakes: quiz questions answered wrong before -->
      <RouterLink v-if="data?.mistakes" :to="mistakesRoute()" class="home-link">
        <VIcon icon="tabler-arrow-back-up" size="26" class="home-link__icon" />
        <span class="home-link__text">
          <span class="home-link__title">{{ $t("Practice my mistakes") }}</span>
          <span class="home-link__sub">{{ $t("{count} questions to try again", { count: data.mistakes }) }}</span>
        </span>
        <VIcon icon="tabler-chevron-right" size="20" />
      </RouterLink>

      <!-- Typing Fight game (Admin → Settings can turn it off) -->
      <TypingFightCard v-if="data?.typing_fight" :best="data.typing_fight" />

      <!-- The next 2 lessons -->
      <section v-if="upNext.length" class="next" aria-labelledby="home-next">
        <h2 id="home-next" class="next__title">{{ $t("Up next") }}</h2>
        <ul class="next__list">
          <li v-for="lesson in upNext" :key="lesson.id">
            <RouterLink :to="studentLessonRoute(lesson.slug)" class="next__row">
              <span class="next__number">{{ lesson.number }}</span>
              <span class="next__text">
                <span class="next__name">{{ lesson.title_en }}</span>
                <span class="next__skill">{{ $t(skillTitle(lesson.skill)) }}</span>
              </span>
              <VIcon icon="tabler-chevron-right" size="20" class="next__chevron" />
            </RouterLink>
          </li>
        </ul>
      </section>
    </template>
  </section>
</template>

<style lang="scss" scoped>
.home {
  display: flex;
  flex-direction: column;
  gap: 20px;
  max-width: 640px;
  margin-inline: auto;
}

.home__hello {
  font-size: clamp(28px, 4vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.home__sub {
  margin-block-start: 4px !important;
  color: var(--brand-grey);
}

.home-link {
  display: flex;
  align-items: center;
  gap: 14px;
  min-height: 64px;
  padding: 12px 16px;
  border: 1.5px solid var(--brand-line);
  border-radius: 16px;
  color: var(--brand-ink) !important;
  text-decoration: none;

  &--blue {
    border-color: #bfd0fa;
  }

  &:hover .home-link__title {
    color: var(--brand-blue);
  }
}

.home-link__icon {
  color: var(--brand-blue);
}

.home-link__text {
  display: flex;
  flex: 1;
  flex-direction: column;
}

.home-link__title {
  font-weight: 600;
  transition: color 0.15s;
}

.home-link__sub {
  color: var(--brand-grey);
  font-size: 14px;
}

.continue {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 20px;
  border-radius: 20px;
  background: var(--brand-blue-soft);
}

.continue__label {
  color: var(--brand-blue-dark);
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.continue__title {
  font-size: 24px;
  font-weight: 700;
  letter-spacing: -0.01em;
  line-height: 1.25;
}

.continue__km {
  color: #3a3a3c;
}

.continue__meta {
  margin-block-start: 2px !important;
  color: var(--brand-grey);
  font-size: 15px;
}

.continue__btn {
  min-height: 52px;
  border-radius: 14px;
}

.tiles {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.tile {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 16px;
  border-radius: 16px;
  background: var(--brand-bg-alt);
}

.tile__flame {
  color: var(--brand-amber);

  &--off {
    color: var(--brand-grey);
  }
}

.tile__goal {
  color: var(--brand-blue);
}

.tile__value {
  margin-block-start: 4px;
  font-size: 22px;
  font-weight: 700;
}

.tile__caption {
  color: var(--brand-grey);
  font-size: 14px;
  line-height: 1.4;
}

.tile__bar {
  display: block;
  height: 6px;
  margin-block-start: 6px;
  overflow: hidden;
  border-radius: 3px;
  background: var(--brand-line);

  span {
    display: block;
    height: 100%;
    background: var(--brand-blue);
  }
}

.next__title {
  margin-block-end: 4px !important;
  font-size: 18px;
  font-weight: 700;
}

.next__list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.next__row {
  display: flex;
  align-items: center;
  gap: 14px;
  min-height: 64px;
  border-block-end: 1px solid var(--brand-line);
  color: var(--brand-ink) !important;
  text-decoration: none;

  &:hover .next__name {
    color: var(--brand-blue);
  }
}

.next__number {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: 2px solid var(--brand-line);
  border-radius: 50%;
  color: var(--brand-grey);
  font-size: 14px;
  font-weight: 600;
}

.next__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.next__name {
  font-weight: 600;
  transition: color 0.15s;
}

.next__skill {
  color: var(--brand-grey);
  font-size: 14px;
}

.next__chevron {
  color: var(--brand-grey);
}
</style>
