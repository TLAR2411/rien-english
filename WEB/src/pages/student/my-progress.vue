<script setup>
import WritingStatusChip from "@/components/learning/WritingStatusChip.vue";
import { SKILLS, findOption } from "@/constants/learning";
import { getAchievements, getMyProgress, getMyWritings } from "@/services/site";
import { useStudentLevelStore } from "@/stores/studentLevelStore";
import { formatLearningDate } from "@/utils/learningDate";
import {
  certificateRoute,
  myQuizzesRoute,
  myWritingRoute,
  quizResultRoute,
  studentLessonRoute,
  writingRoute,
} from "@/utils/studentRoutes";

/**
 * The Progress tab — one page for everything the student has done:
 * level progress (and certificates), this week's streak, quiz scores (and
 * lessons to review), writing with the teacher's feedback, and badges.
 * "See all" opens the full lists (My Quizzes, My Writing).
 */
definePage({
  meta: {
    title: "Progress",
    layout: "student",
    requiresAuth: true,
  },
});

const { locale } = useI18n({ useScope: "global" });
const levelStore = useStudentLevelStore();

const achievements = ref(null);
const progress = ref(null);
const writings = ref([]);
const isLoading = ref(true);

onMounted(async () => {
  try {
    const [a, p, w] = await Promise.all([getAchievements(), getMyProgress(), getMyWritings({ page: 1 })]);
    achievements.value = a;
    progress.value = p;
    writings.value = (w?.data ?? []).slice(0, 3);
  } finally {
    isLoading.value = false;
  }
});

const SHOWN_QUIZZES = 5;

const streak = computed(() => achievements.value?.streak ?? { current: 0, best: 0, week: [] });
const badges = computed(() => achievements.value?.badges ?? []);
const certificates = computed(() => (achievements.value?.levels ?? []).filter((row) => row.certificate));
const quizzes = computed(() => (progress.value?.quizzes ?? []).slice(0, SHOWN_QUIZZES));
const quizCount = computed(() => progress.value?.quizzes?.length ?? 0);
const toReview = computed(() => progress.value?.to_review ?? []);

// The level to show: the student's level, else the first one not finished, else the first one
const levelRow = computed(() => {
  const rows = (achievements.value?.levels ?? []).filter((row) => row.total);
  return rows.find((row) => row.level.id === levelStore.levelId) ?? rows.find((row) => row.done < row.total) ?? rows[0] ?? null;
});
const levelPercent = computed(() => (levelRow.value?.total ? Math.round((levelRow.value.done / levelRow.value.total) * 100) : 0));

const isKhmer = computed(() => locale.value === "km");
const levelName = (level) => (isKhmer.value && level?.name_km ? level.name_km : level?.name);
const skillTitle = (skill) => findOption(SKILLS, skill)?.title ?? skill;
const date = (value) => formatLearningDate(value, locale.value);
// Short day name under each of the last 7 days (Mon, Tue … / ច, អ …)
const dayName = (value) =>
  new Intl.DateTimeFormat(isKhmer.value ? "km-KH" : "en-GB", { weekday: "short" }).format(new Date(`${value}T12:00:00`));
</script>

<template>
  <section class="progress-page">
    <header>
      <h1 class="progress-page__title">{{ $t("Progress") }}</h1>
    </header>

    <VProgressLinear v-if="isLoading" indeterminate color="primary" />

    <template v-else>
      <!-- Level -->
      <section v-if="levelRow" class="box">
        <span class="box__title">
          {{ $t("Level {code}", { code: levelRow.level.code }) }} · {{ levelName(levelRow.level) }}
        </span>
        <span class="bar" role="progressbar" :aria-valuenow="levelPercent" aria-valuemin="0" aria-valuemax="100">
          <span :style="{ width: `${levelPercent}%` }" />
        </span>
        <span class="box__sub">
          {{ $t("{done} of {total} lessons done", { done: levelRow.done, total: levelRow.total }) }}
          <template v-if="!levelRow.certificate">
            · {{ $t("Finish them all to get your {code} certificate.", { code: levelRow.level.code }) }}
          </template>
        </span>
        <RouterLink v-if="levelRow.certificate" :to="certificateRoute(levelRow.certificate.code)" class="site-link">
          <VIcon icon="tabler-certificate" size="18" />
          {{ $t("See your certificate") }}
        </RouterLink>
      </section>

      <!-- This week -->
      <section class="group" aria-labelledby="progress-week">
        <div class="group__head">
          <h2 id="progress-week" class="group__title">{{ $t("This week") }}</h2>
          <span class="streak-count">
            <VIcon icon="tabler-flame" size="18" />
            {{ $t("{count}-day streak", { count: streak.current }) }}
          </span>
        </div>
        <ol class="week" :aria-label="$t('The last 7 days')">
          <li v-for="(day, index) in streak.week" :key="day.date" class="week__day">
            <span
              class="week__dot"
              :class="{ 'week__dot--on': day.active, 'week__dot--today': index === streak.week.length - 1 && !day.active }"
            >
              <VIcon v-if="day.active" icon="tabler-check" size="16" />
            </span>
            <span class="week__name" :class="{ 'week__name--today': index === streak.week.length - 1 }">
              {{ index === streak.week.length - 1 ? $t("Today") : dayName(day.date) }}
            </span>
          </li>
        </ol>
        <p class="group__note">
          {{ streak.today_done ? $t("You learned today. Well done!") : $t("Learn something today to keep it going.") }}
          · {{ $t("Best: {count} days", { count: streak.best }) }}
        </p>
      </section>

      <!-- Quiz scores -->
      <section class="group" aria-labelledby="progress-quizzes">
        <div class="group__head">
          <h2 id="progress-quizzes" class="group__title">{{ $t("Quiz scores") }}</h2>
          <RouterLink v-if="quizCount" :to="myQuizzesRoute()" class="group__more">{{ $t("See all") }}</RouterLink>
        </div>
        <ul v-if="quizzes.length" class="rows">
          <li v-for="row in quizzes" :key="row.quiz_id">
            <RouterLink :to="quizResultRoute(row.last_attempt_id)" class="row">
              <span class="row__text">
                <span class="row__name">{{ row.lesson?.title_en ?? row.quiz_title }}</span>
                <span class="row__sub">
                  <template v-if="row.lesson">{{ $t(skillTitle(row.lesson.skill)) }} · </template>
                  {{ $t("{count} tries", { count: row.attempts }, row.attempts) }}
                </span>
              </span>
              <span class="row__end">
                <span class="row__score">{{ row.best_percent }}%</span>
                <span class="row__state" :class="row.passed ? 'row__state--pass' : 'row__state--again'">
                  {{ row.passed ? $t("Passed") : $t("Not passed yet") }}
                </span>
              </span>
            </RouterLink>
          </li>
        </ul>
        <p v-else class="group__note">{{ $t("No quizzes yet. Finish a lesson's practice and your score shows here.") }}</p>

        <div v-if="toReview.length" class="review">
          <span class="review__title">{{ $t("Read these again") }}</span>
          <RouterLink
            v-for="row in toReview"
            :key="row.quiz_id"
            :to="studentLessonRoute(row.lesson.slug)"
            class="review__chip"
          >
            {{ row.lesson.title_en }}
          </RouterLink>
        </div>
      </section>

      <!-- Writing -->
      <section class="group" aria-labelledby="progress-writing">
        <div class="group__head">
          <h2 id="progress-writing" class="group__title">{{ $t("Writing") }}</h2>
          <RouterLink v-if="writings.length" :to="myWritingRoute()" class="group__more">{{ $t("See all") }}</RouterLink>
        </div>
        <ul v-if="writings.length" class="rows">
          <li v-for="item in writings" :key="item.id">
            <RouterLink :to="writingRoute(item.id)" class="row">
              <span class="row__text">
                <span class="row__name">{{ item.lesson?.title_en }}</span>
                <span class="row__sub">{{ date(item.created_at) }}</span>
              </span>
              <WritingStatusChip :status="item.status" :score="item.score" />
            </RouterLink>
          </li>
        </ul>
        <p v-else class="group__note">{{ $t("No writing yet. In a writing lesson, a teacher reads your work and replies here.") }}</p>
      </section>

      <!-- Badges and certificates -->
      <section class="group" aria-labelledby="progress-badges">
        <h2 id="progress-badges" class="group__title">{{ $t("Badges") }}</h2>
        <ul class="badges">
          <li v-for="badge in badges" :key="badge.lessons" class="badge" :class="{ 'badge--earned': badge.earned }">
            <span class="badge__icon">
              <VIcon :icon="badge.earned ? 'tabler-medal' : 'tabler-lock'" size="24" />
            </span>
            <span class="badge__name">{{ $t("{count} lessons", { count: badge.lessons }, badge.lessons) }}</span>
          </li>
        </ul>
        <ul v-if="certificates.length" class="rows">
          <li v-for="row in certificates" :key="row.level.id">
            <RouterLink :to="certificateRoute(row.certificate.code)" class="row">
              <span class="row__text">
                <span class="row__name">{{ $t("Level {code} certificate", { code: row.level.code }) }}</span>
                <span class="row__sub">{{ date(row.certificate.issued_at) }}</span>
              </span>
              <VIcon icon="tabler-certificate" size="22" class="row__icon" />
            </RouterLink>
          </li>
        </ul>
      </section>
    </template>
  </section>
</template>

<style lang="scss" scoped>
.progress-page {
  display: flex;
  flex-direction: column;
  gap: 28px;
  max-width: 640px;
  margin-inline: auto;
}

.progress-page__title {
  font-size: clamp(28px, 4vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
}

.box {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
  padding: 16px;
  border-radius: 16px;
  background: var(--brand-bg-alt);
}

.box__title {
  font-size: 17px;
  font-weight: 700;
}

.box__sub {
  color: var(--brand-grey);
  font-size: 14px;
}

.bar {
  display: block;
  width: 100%;
  height: 6px;
  overflow: hidden;
  border-radius: 3px;
  background: var(--brand-line);

  span {
    display: block;
    height: 100%;
    border-radius: 3px;
    background: var(--brand-blue);
  }
}

.group {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.group__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
}

.group__title {
  font-size: 18px;
  font-weight: 700;
}

.group__more {
  color: var(--brand-blue) !important;
  font-size: 15px;
  font-weight: 500;
  text-decoration: none;
}

.group__note {
  color: var(--brand-grey);
  font-size: 15px;
}

.streak-count {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: #b45309;
  font-size: 14px;
  font-weight: 600;
}

.week {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 4px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.week__day {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
}

.week__dot {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: var(--brand-bg-alt);

  &--on {
    background: var(--brand-amber);
    color: #fff;
  }

  &--today {
    border: 2px dashed var(--brand-amber);
    background: #fff;
  }
}

.week__name {
  color: var(--brand-grey);
  font-size: 12px;

  &--today {
    color: var(--brand-ink);
    font-weight: 600;
  }
}

.rows {
  margin: 0;
  padding: 0;
  list-style: none;
}

.row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-height: 60px;
  padding-block: 8px;
  border-block-end: 1px solid var(--brand-line);
  color: var(--brand-ink) !important;
  text-decoration: none;

  &:hover .row__name {
    color: var(--brand-blue);
  }
}

.row__text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.row__name {
  overflow: hidden;
  font-size: 16px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
  transition: color 0.15s;
}

.row__sub {
  color: var(--brand-grey);
  font-size: 14px;
}

.row__end {
  display: flex;
  flex: 0 0 auto;
  flex-direction: column;
  align-items: flex-end;
}

.row__score {
  font-size: 17px;
  font-weight: 700;
}

.row__state {
  font-size: 13px;
  font-weight: 600;

  &--pass {
    color: #15803d;
  }

  &--again {
    color: #b45309;
  }
}

.row__icon {
  color: var(--brand-green);
}

.review {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding: 12px 14px;
  border-radius: 12px;
  background: #fef3c7;
}

.review__title {
  width: 100%;
  color: #92400e;
  font-size: 14px;
  font-weight: 600;
}

.review__chip {
  padding: 4px 12px;
  border-radius: 999px;
  background: #fff;
  color: var(--brand-ink) !important;
  font-size: 14px;
  font-weight: 500;
  text-decoration: none;
}

.badges {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.badge {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  width: 76px;
  text-align: center;
}

.badge__icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: var(--brand-bg-alt);
  color: var(--brand-grey);
}

.badge--earned .badge__icon {
  background: #fef3c7;
  color: #b45309;
}

.badge__name {
  color: var(--brand-grey);
  font-size: 13px;
}

.badge--earned .badge__name {
  color: var(--brand-ink);
  font-weight: 500;
}
</style>
