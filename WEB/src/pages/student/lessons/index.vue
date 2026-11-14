<script setup>
import { SKILLS, findOption } from "@/constants/learning";
import { getLearningPath } from "@/services/site";
import { meRoute, studentLessonRoute } from "@/utils/studentRoutes";

/**
 * The Learn tab: the lessons of one level as a path, in learning order —
 * ✓ done (with the best quiz score), ▶ the lesson to do now (big card with
 * "Continue"), then the next ones (numbered; any lesson can be opened).
 * The student's level by default; ?level=A2 shows another level that has lessons.
 */
definePage({
  meta: {
    title: "Learn",
    layout: "student",
    requiresAuth: true,
  },
});

const route = useRoute();
const router = useRouter();
const { locale } = useI18n({ useScope: "global" });

const path = ref(null);
const isLoading = ref(true);

const load = async () => {
  isLoading.value = true;
  try {
    path.value = await getLearningPath(route.query.level || null);
  } catch {
    path.value = null;
  } finally {
    isLoading.value = false;
  }
};
watch(() => route.query.level, load, { immediate: true });

const isKhmer = computed(() => locale.value === "km");
const levelName = (level) => (isKhmer.value && level?.name_km ? level.name_km : level?.name);
const skillTitle = (value) => findOption(SKILLS, value)?.title ?? value;
const percent = computed(() => (path.value?.total ? Math.round((path.value.done / path.value.total) * 100) : 0));
const showLevel = (code) => router.replace({ query: { level: code } });
</script>

<template>
  <section class="learn">
    <header>
      <h1 class="learn__title">{{ $t("Learn") }}</h1>
    </header>

    <VProgressLinear v-if="isLoading && !path" indeterminate color="primary" />

    <template v-else-if="path?.level">
      <!-- The level and how far along it the student is -->
      <section class="learn__level">
        <div class="learn__level-row">
          <span class="learn__level-name">{{ $t("Level {code}", { code: path.level.code }) }} · {{ levelName(path.level) }}</span>
          <RouterLink :to="meRoute()" class="learn__change">{{ $t("Change") }}</RouterLink>
        </div>
        <span class="learn__bar" role="progressbar" :aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100">
          <span :style="{ width: `${percent}%` }" />
        </span>
        <span class="learn__count">{{ $t("{done} of {total} lessons done", { done: path.done, total: path.total }) }}</span>
      </section>

      <!-- Other levels that have lessons -->
      <nav v-if="path.levels.length > 1" class="learn__levels" :aria-label="$t('Other levels')">
        <button
          v-for="level in path.levels"
          :key="level.id"
          type="button"
          class="learn__level-chip"
          :class="{ 'is-on': level.id === path.level.id }"
          :aria-pressed="level.id === path.level.id"
          @click="showLevel(level.code)"
        >
          {{ level.code }}
        </button>
      </nav>

      <!-- The path -->
      <ol class="path" :class="{ 'path--loading': isLoading }">
        <li v-for="(lesson, index) in path.lessons" :key="lesson.id" class="path__item" :class="`path__item--${lesson.state}`">
          <span class="path__dot" aria-hidden="true">
            <VIcon v-if="lesson.state === 'done'" icon="tabler-check" size="20" />
            <VIcon v-else-if="lesson.state === 'current'" icon="tabler-player-play-filled" size="16" />
            <template v-else>{{ index + 1 }}</template>
          </span>

          <!-- The lesson to do now: a big card -->
          <RouterLink v-if="lesson.state === 'current'" :to="studentLessonRoute(lesson.slug)" class="path__current">
            <span class="path__now">{{ $t("Now · Lesson {n}", { n: index + 1 }) }}</span>
            <span class="path__text">
              <span class="path__name">{{ lesson.title_en }}</span>
              <span v-if="isKhmer && lesson.title_km" class="path__km site-km">{{ lesson.title_km }}</span>
              <span class="path__meta">{{ $t(skillTitle(lesson.skill)) }}</span>
            </span>
            <span class="site-btn path__go">
              {{ $t("Start lesson") }}
              <VIcon icon="tabler-arrow-right" size="18" />
            </span>
          </RouterLink>

          <RouterLink v-else :to="studentLessonRoute(lesson.slug)" class="path__row">
            <span class="path__text">
              <span class="path__name">{{ lesson.title_en }}</span>
              <span class="path__meta">
                {{ $t(skillTitle(lesson.skill)) }}
                <template v-if="lesson.best_percent !== null"> · {{ lesson.best_percent }}%</template>
              </span>
              <span class="visually-hidden">{{ lesson.state === "done" ? $t("Done") : "" }}</span>
            </span>
            <VIcon icon="tabler-chevron-right" size="20" class="path__chevron" />
          </RouterLink>
        </li>
      </ol>

      <p v-if="path.done === path.total" class="learn__note">
        {{ $t("You finished every lesson in this level. Well done!") }}
      </p>
      <p v-else class="learn__note">{{ $t("More lessons are coming soon.") }}</p>
    </template>

    <p v-else class="learn__note">{{ $t("No lessons yet. Please come back soon.") }}</p>
  </section>
</template>

<style lang="scss" scoped>
.learn {
  display: flex;
  flex-direction: column;
  gap: 20px;
  max-width: 640px;
  margin-inline: auto;
}

.learn__title {
  font-size: clamp(28px, 4vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
}

.learn__level {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 16px;
  border-radius: 16px;
  background: var(--rien-bg-alt);
}

.learn__level-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
}

.learn__level-name {
  font-size: 17px;
  font-weight: 700;
}

.learn__change {
  color: var(--rien-blue) !important;
  font-size: 15px;
  font-weight: 500;
  text-decoration: none;
}

.learn__bar {
  display: block;
  height: 6px;
  overflow: hidden;
  border-radius: 3px;
  background: var(--rien-line);

  span {
    display: block;
    height: 100%;
    border-radius: 3px;
    background: var(--rien-blue);
    transition: width 0.3s;
  }
}

.learn__count {
  color: var(--rien-grey);
  font-size: 14px;
}

.learn__levels {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.learn__level-chip {
  min-width: 56px;
  min-height: 40px;
  padding: 0 14px;
  border: 1.5px solid var(--rien-line);
  border-radius: 999px;
  background: #fff;
  color: var(--rien-ink);
  font: inherit;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;

  &.is-on {
    border-color: var(--rien-blue);
    background: var(--rien-blue-soft);
    color: var(--rien-blue);
  }
}

// ── The path: dots joined by a line ──
.path {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin: 0;
  padding: 0;
  list-style: none;
  transition: opacity 0.15s;

  &::before {
    position: absolute;
    inset-block: 28px;
    inset-inline-start: 17px;
    width: 2px;
    background: var(--rien-line);
    content: "";
  }

  &--loading {
    opacity: 0.5;
  }
}

.path__item {
  position: relative;
  display: flex;
  align-items: center;
  gap: 14px;
}

.path__dot {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border: 2px solid var(--rien-line);
  border-radius: 50%;
  background: #fff;
  color: var(--rien-grey);
  font-size: 14px;
  font-weight: 600;
}

.path__item--done .path__dot {
  border-color: var(--rien-green);
  background: var(--rien-green);
  color: #fff;
}

.path__item--current {
  align-items: flex-start;
  padding-block: 4px;

  .path__dot {
    margin-block-start: 18px;
    border-color: var(--rien-blue);
    background: var(--rien-blue);
    color: #fff;
    box-shadow: 0 0 0 5px var(--rien-blue-soft);
  }
}

.path__row {
  display: flex;
  flex: 1;
  align-items: center;
  gap: 12px;
  min-width: 0;
  min-height: 64px;
  color: var(--rien-ink) !important;
  text-decoration: none;

  &:hover .path__name {
    color: var(--rien-blue);
  }
}

.path__current {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
  padding: 16px;
  border-radius: 16px;
  background: var(--rien-blue-soft);
  color: var(--rien-ink) !important;
  text-decoration: none;
}

.path__now {
  color: var(--rien-blue-dark);
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.path__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.path__name {
  font-size: 16px;
  font-weight: 600;
  line-height: 1.4;
  transition: color 0.15s;
}

.path__current .path__name {
  font-size: 18px;
  font-weight: 700;
}

.path__km {
  color: #3a3a3c;
  font-size: 15px;
}

.path__meta {
  color: var(--rien-grey);
  font-size: 14px;
}

.path__go {
  min-height: 48px;
  border-radius: 12px;
}

.path__chevron {
  flex: 0 0 auto;
  color: var(--rien-grey);
}

.learn__note {
  color: var(--rien-grey);
  font-size: 14px;
  text-align: center;
}

.visually-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
  white-space: nowrap;
}
</style>
