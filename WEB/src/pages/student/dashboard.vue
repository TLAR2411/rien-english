<script setup>
import TypingFightCard from "@/components/games/typing-fight/TypingFightCard.vue";
import { SKILLS, findOption } from "@/constants/learning";
import { getLearningPath, getStudentDashboard } from "@/services/site";
import { useAuthStore } from "@/stores/authStore";
import { mistakesRoute, placementRoute, studentLessonRoute, studentLessonsRoute, wordReviewRoute } from "@/utils/studentRoutes";

/**
 * The Home tab, a "today" screen (T100, bold look): today's goal ring + the
 * streak and the last 7 days, one big "Continue" (the lesson to do now),
 * "Practice my mistakes" and "Review words" (when there are some), the Typing
 * Fight game, and the next 2 lessons. New students who have not taken the
 * placement test are invited to find their level first.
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

// Today's goal as a ring (SVG circle, radius 31)
const RING = 2 * Math.PI * 31;
const ringDash = computed(() => `${(RING * goalPercent.value) / 100} ${RING}`);

// The last 7 days (from the server, oldest first): a small letter for each day
const week = computed(() =>
  (streak.value.week ?? []).map((day, index, days) => ({
    ...day,
    isToday: index === days.length - 1,
    letter: new Date(`${day.date}T12:00:00`).toLocaleDateString(isKhmer.value ? "km-KH" : "en-GB", { weekday: "narrow" }),
  })),
);
</script>

<template>
  <section class="home">
    <header class="home__head">
      <h1 class="home__hello">
        {{ $t("Hello") }}<template v-if="name">, {{ name }}</template>
      </h1>
      <p class="home__sub">{{ $t("Let's keep learning.") }}</p>
    </header>

    <VProgressLinear v-if="isLoading" indeterminate color="primary" />

    <template v-else>
      <!-- New student: find the level first -->
      <RouterLink v-if="data && !data.placement_taken" :to="placementRoute()" class="card card--link home-place">
        <span class="home-icon home-icon--orange"><VIcon icon="tabler-target-arrow" size="24" /></span>
        <span class="home-place__text">
          <span class="home-place__title">{{ $t("Find your level") }}</span>
          <span class="home-place__sub">{{ $t("A short test, so your lessons start at the right level.") }}</span>
        </span>
        <VIcon icon="tabler-chevron-right" size="22" />
      </RouterLink>

      <div class="home__grid">
        <!-- Today: goal ring, streak, last 7 days -->
        <section class="today" aria-labelledby="home-today">
          <div class="today__top">
            <div class="today__ring" role="progressbar" :aria-valuenow="goalPercent" aria-valuemin="0" aria-valuemax="100" :aria-label="$t('Today\'s goal · lessons')">
              <svg viewBox="0 0 78 78" aria-hidden="true">
                <circle cx="39" cy="39" r="31" class="today__ring-bg" />
                <circle cx="39" cy="39" r="31" class="today__ring-fill" :stroke-dasharray="ringDash" />
              </svg>
              <span>{{ today.done }}/{{ today.goal }}</span>
            </div>
            <div class="today__text">
              <p id="home-today" class="today__label">{{ $t("Today's goal · lessons") }}</p>
              <p class="today__streak">
                <VIcon icon="tabler-flame" size="26" class="today__flame" :class="{ 'today__flame--off': !streak.current }" />
                {{ $t("{count} days", { count: streak.current }) }}
              </p>
              <p class="today__caption">
                {{ streak.today_done ? $t("Streak · you learned today") : $t("Streak · learn today to keep it") }}
              </p>
            </div>
          </div>

          <ol v-if="week.length" class="week">
            <li v-for="day in week" :key="day.date" class="week__day">
              <span
                class="week__dot"
                :class="{ 'week__dot--on': day.active, 'week__dot--today': day.isToday && !day.active }"
              >
                <VIcon v-if="day.active" icon="tabler-check" size="16" />
              </span>
              <span class="week__name">{{ day.isToday ? $t("Today") : day.letter }}</span>
              <span class="visually-hidden">{{ day.active ? $t("Done") : "" }}</span>
            </li>
          </ol>
        </section>

        <!-- Continue: the one main button -->
        <section v-if="current" class="card continue" aria-labelledby="home-continue">
          <div class="continue__top">
            <span class="continue__label">{{ $t("Continue · Lesson {n}", { n: currentIndex + 1 }) }}</span>
            <span class="pill pill--blue">{{ path.level.code }}</span>
            <span class="pill">{{ $t(skillTitle(current.skill)) }}</span>
          </div>
          <h2 id="home-continue" class="continue__title">{{ current.title_en }}</h2>
          <p v-if="isKhmer && current.title_km" class="continue__km site-km">{{ current.title_km }}</p>
          <div class="continue__progress">
            <span class="continue__bar" role="progressbar" :aria-valuenow="path.done" aria-valuemin="0" :aria-valuemax="path.total">
              <span :style="{ width: `${path.total ? (path.done / path.total) * 100 : 0}%` }" />
            </span>
            <span class="continue__count">{{ path.done }} / {{ path.total }}</span>
          </div>
          <RouterLink :to="studentLessonRoute(current.slug)" class="site-btn continue__btn">
            {{ $t("Continue") }}
            <VIcon icon="tabler-player-play-filled" size="18" />
          </RouterLink>
        </section>

        <section v-else-if="lessons.length" class="card continue">
          <h2 class="continue__title">{{ $t("You finished every lesson in this level. Well done!") }}</h2>
          <p class="continue__km">{{ $t("More lessons are coming soon.") }}</p>
          <RouterLink :to="studentLessonsRoute()" class="site-btn continue__btn">{{ $t("See all lessons") }}</RouterLink>
        </section>
      </div>

      <!-- Practice: mistakes and words (only when there are some) -->
      <div v-if="data?.mistakes || data?.words_due" class="practice">
        <RouterLink v-if="data?.mistakes" :to="mistakesRoute()" class="card card--link practice__card">
          <span class="practice__top">
            <span class="home-icon home-icon--orange"><VIcon icon="tabler-arrow-back-up" size="24" /></span>
            <span class="practice__count">{{ data.mistakes }}</span>
          </span>
          <span class="practice__title">{{ $t("Practice my mistakes") }}</span>
          <span class="practice__sub">{{ $t("{count} questions to try again", { count: data.mistakes }) }}</span>
        </RouterLink>
        <RouterLink v-if="data?.words_due" :to="wordReviewRoute()" class="card card--link practice__card">
          <span class="practice__top">
            <span class="home-icon home-icon--blue"><VIcon icon="tabler-cards" size="24" /></span>
            <span class="practice__count">{{ data.words_due }}</span>
          </span>
          <span class="practice__title">{{ $t("Review words") }}</span>
          <span class="practice__sub">{{ $t("{count} words to review today", { count: data.words_due }) }}</span>
        </RouterLink>
      </div>

      <!-- Typing Fight game (Admin → Settings can turn it off) -->
      <TypingFightCard v-if="data?.typing_fight" :best="data.typing_fight" />

      <!-- The next 2 lessons -->
      <section v-if="upNext.length" class="next" aria-labelledby="home-next">
        <h2 id="home-next" class="next__title">{{ $t("Up next") }}</h2>
        <ul class="card next__list">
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
// Bold look (T100): paper, black outlines, hard shadows, blue + orange only.
// Sizes and colors from assets/styles/site-bold.scss.

.home {
  display: flex;
  flex-direction: column;
  gap: 20px;
  max-width: 960px;
  margin-inline: auto;
}

.home__hello {
  font-size: clamp(28px, 4vw, 38px);
  font-weight: 800;
  line-height: 1.15;
  letter-spacing: -0.03em;
}

.home__sub {
  margin-block-start: 2px !important;
  color: var(--brand-grey);
  font-size: 17px;
}

// Two columns on a computer: today + continue side by side
.home__grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 20px;

  @media (max-width: 767px) {
    grid-template-columns: minmax(0, 1fr);
  }
}

// Shared: white card with outline + hard shadow
.card {
  border: var(--bold-line);
  border-radius: 20px;
  background: #fff;
  box-shadow: var(--bold-shadow);
  color: var(--brand-ink);
  text-decoration: none;

  &--link {
    transition: transform 0.15s, box-shadow 0.15s;

    &:hover {
      transform: translate(-3px, -3px);
      box-shadow: 7px 7px 0 var(--brand-ink);
    }

    &:active {
      transform: translate(2px, 2px);
      box-shadow: 2px 2px 0 var(--brand-ink);
    }
  }
}

.home-icon {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 46px;
  height: 46px;
  border: var(--bold-line);
  border-radius: 12px;

  &--orange {
    background: var(--brand-orange);
    color: var(--brand-ink);
  }

  &--blue {
    background: var(--brand-blue);
    color: #fff;
  }
}

.pill {
  padding: 2px 8px;
  border: 1.5px solid var(--brand-ink);
  border-radius: 8px;
  font-size: 12px;
  font-weight: 700;
  line-height: 1.5;

  &--blue {
    background: var(--brand-blue);
    color: #fff;
    font-weight: 800;
  }
}

// Find your level
.home-place {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px;
}

.home-place__text {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-width: 0;
}

.home-place__title {
  font-size: 17px;
  font-weight: 800;
}

.home-place__sub {
  color: var(--brand-grey);
  font-size: 14px;
}

// ── Today ──
.today {
  padding: 20px;
  border: 2.5px solid var(--brand-ink);
  border-radius: 22px;
  background: var(--brand-blue);
  box-shadow: 6px 6px 0 var(--brand-ink);
  color: #fff;
}

.today__top {
  display: flex;
  align-items: center;
  gap: 18px;
}

.today__ring {
  position: relative;
  flex: 0 0 auto;
  width: 84px;
  height: 84px;

  svg {
    width: 100%;
    height: 100%;
    transform: rotate(-90deg);
  }

  circle {
    fill: none;
    stroke-width: 10;
  }

  span {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 800;
  }
}

.today__ring-bg {
  stroke: rgba(255, 255, 255, 0.25);
}

.today__ring-fill {
  stroke: var(--brand-orange);
  stroke-linecap: round;
  transition: stroke-dasharray 0.6s ease;
}

.today__label {
  color: #ffd2ae;
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.today__streak {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-block-start: 2px !important;
  font-size: 24px;
  font-weight: 800;
}

.today__flame {
  color: var(--brand-orange);

  &--off {
    color: rgba(255, 255, 255, 0.5);
  }
}

.today__caption {
  color: #e4e9fb;
  font-size: 14px;
  line-height: 1.4;
}

.week {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 6px;
  margin: 18px 0 0;
  padding: 0;
  list-style: none;
}

.week__day {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  min-width: 0;
  font-size: 11px;
  font-weight: 700;
}

.week__dot {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: 2px dashed rgba(255, 255, 255, 0.6);
  border-radius: 50%;

  &--on {
    border: 2px solid var(--brand-ink);
    background: var(--brand-orange);
    color: var(--brand-ink);
  }

  &--today {
    border: 2.5px solid var(--brand-ink);
    background: #fff;
    box-shadow: 0 0 0 3px var(--brand-orange);
  }
}

.week__name {
  overflow: hidden;
  max-width: 100%;
  text-overflow: ellipsis;
  white-space: nowrap;
}

// ── Continue ──
.continue {
  display: flex;
  flex-direction: column;
  padding: 20px;
}

.continue__top {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px 8px;
}

.continue__label {
  flex: 1 1 auto;
  color: var(--brand-orange-text);
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.continue__title {
  margin-block-start: 10px !important;
  font-size: 24px;
  font-weight: 800;
  line-height: 1.2;
  letter-spacing: -0.02em;
}

.continue__km {
  color: var(--brand-grey);
  font-size: 15px;
}

.continue__progress {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-block-start: 14px;
}

.continue__bar {
  flex: 1 1 auto;
  height: 12px;
  overflow: hidden;
  border: var(--bold-line);
  border-radius: 999px;
  background: var(--brand-bg-alt);

  span {
    display: block;
    height: 100%;
    background: var(--brand-blue);
  }
}

.continue__count {
  font-size: 13px;
  font-weight: 800;
}

.continue__btn {
  width: 100%;
  min-height: 54px;
  margin-block-start: auto;
  font-size: 18px;
}

.continue__progress + .continue__btn,
.continue__km + .continue__btn {
  margin-block-start: 18px;
}

// ── Practice ──
.practice {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;

  // only one card: full width
  > :only-child {
    grid-column: 1 / -1;
  }
}

.practice__card {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 16px;
}

.practice__top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-block-end: 2px;
}

.practice__count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 30px;
  height: 30px;
  padding: 0 8px;
  border-radius: 999px;
  background: var(--brand-ink);
  color: #fff;
  font-size: 14px;
  font-weight: 800;
}

.practice__title {
  font-size: 16px;
  font-weight: 800;
  line-height: 1.25;
}

.practice__sub {
  color: var(--brand-grey);
  font-size: 13px;
  line-height: 1.4;
}

// ── Up next ──
.next__title {
  margin-block-end: 10px !important;
  font-size: 20px;
  font-weight: 800;
}

.next__list {
  overflow: hidden;
  margin: 0;
  padding: 0;
  list-style: none;

  li + li .next__row {
    border-block-start: 1.5px solid var(--brand-ink);
  }
}

.next__row {
  display: flex;
  align-items: center;
  gap: 14px;
  min-height: 64px;
  padding: 10px 16px;
  color: var(--brand-ink);
  text-decoration: none;
  transition: background-color 0.15s;

  &:hover {
    background: var(--brand-orange-soft);
  }
}

.next__number {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border: 2px dashed var(--brand-ink);
  border-radius: 50%;
  font-weight: 800;
}

.next__text {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-width: 0;
}

.next__name {
  font-weight: 700;
  line-height: 1.3;
}

.next__skill {
  color: var(--brand-grey);
  font-size: 14px;
}

// Read by screen readers only
.visually-hidden {
  position: absolute;
  overflow: hidden;
  clip-path: inset(50%);
  inline-size: 1px;
  block-size: 1px;
  white-space: nowrap;
}

@media (prefers-reduced-motion: reduce) {
  .card--link {
    transition: none;

    &:hover,
    &:active {
      transform: none;
    }
  }

  .today__ring-fill {
    transition: none;
  }
}
</style>
