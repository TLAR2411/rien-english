<script setup>
import { SKILLS, findOption } from "@/constants/learning";
import { getLearningPath, searchLessons } from "@/services/site";
import { meRoute, studentLessonRoute } from "@/utils/studentRoutes";

/**
 * The Learn tab: the lessons of one level as a winding map (T101, bold look),
 * in learning order — ✓ done (with the best quiz score), ▶ the lesson to do now
 * (big orange circle, "Start"), then the next ones (numbered; any lesson can
 * be opened, nothing is locked), and the level certificate at the end.
 * The student's level by default; ?level=A2 shows another level that has lessons.
 *
 * T92: skill buttons filter the path (?skill=listening; lesson numbers stay the same), and the
 * search box (?q=…, 2 letters or more) finds lessons of every level instead of showing the path.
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
// Winding map: each step moves left or right (times --map-step in the CSS)
const MAP_WAVE = [0, -1, -1.4, -1, 0, 1, 1.4, 1];
const mapOffset = (index) => MAP_WAVE[index % MAP_WAVE.length];

const percent = computed(() => (path.value?.total ? Math.round((path.value.done / path.value.total) * 100) : 0));

// ---- Skill buttons + search (T92). Kept in the address, so "Back" returns to the same list ----
const setQuery = (patch) =>
  router.replace({
    query: Object.fromEntries(Object.entries({ ...route.query, ...patch }).filter(([, value]) => value)),
  });
const showLevel = (code) => setQuery({ level: code });

const skill = computed(() => (findOption(SKILLS, route.query.skill) ? route.query.skill : null));
const setSkill = (value) => setQuery({ skill: value ?? undefined });

// Phones: the row of skill buttons slides so the chosen one is fully in view
const skillsEl = ref(null);
watch(
  skill,
  async () => {
    await nextTick();
    skillsEl.value?.querySelector(".is-on")?.scrollIntoView({ behavior: "smooth", inline: "center", block: "nearest" });
  },
  { immediate: true },
);

// The path with its real lesson numbers, then only the chosen skill
const lessons = computed(() =>
  (path.value?.lessons ?? [])
    .map((lesson, index) => ({ ...lesson, number: index + 1 }))
    .filter((lesson) => !skill.value || lesson.skill === skill.value),
);

// Search: typed text goes to the address after a short pause
const MIN_SEARCH = 2;
const searchText = ref(String(route.query.q ?? ""));
let typingTimer = null;
watch(searchText, (text) => {
  clearTimeout(typingTimer);
  typingTimer = setTimeout(() => setQuery({ q: text.trim() || undefined }), 300);
});
onBeforeUnmount(() => clearTimeout(typingTimer));
const clearSearch = () => {
  clearTimeout(typingTimer);
  searchText.value = "";
  setQuery({ q: undefined });
};

const query = computed(() => String(route.query.q ?? "").trim());
const isSearching = computed(() => query.value.length >= MIN_SEARCH);
const found = ref(null); // { lessons, more }
const isFinding = ref(false);
const findFailed = ref(false);
let searchRun = 0;

watch(
  [query, skill],
  async ([text, chosen]) => {
    if (text.length < MIN_SEARCH) {
      found.value = null;
      return;
    }
    const run = ++searchRun; // only the newest answer is shown
    isFinding.value = true;
    findFailed.value = false;
    try {
      const result = await searchLessons({ search: text, ...(chosen ? { skill: chosen } : {}) });
      if (run === searchRun) found.value = result;
    } catch {
      if (run === searchRun) findFailed.value = true;
    } finally {
      if (run === searchRun) isFinding.value = false;
    }
  },
  { immediate: true },
);
</script>

<template>
  <section class="learn">
    <header>
      <h1 class="learn__title">{{ $t("Learn") }}</h1>
    </header>

    <!-- Search + skill buttons (T92) -->
    <div class="learn__find">
      <label class="learn-search">
        <VIcon icon="tabler-search" size="20" class="learn-search__icon" />
        <input
          v-model="searchText"
          type="search"
          class="learn-search__input"
          :placeholder="$t('Search lessons')"
          :aria-label="$t('Search lessons')"
          enterkeyhint="search"
          autocomplete="off"
        />
        <button v-if="searchText" type="button" class="learn-search__clear" :aria-label="$t('Clear search')" @click="clearSearch">
          <VIcon icon="tabler-x" size="18" />
        </button>
      </label>

      <nav ref="skillsEl" class="learn__skills" :aria-label="$t('Skills')">
        <button
          type="button"
          class="learn__skill"
          :class="{ 'is-on': !skill }"
          :aria-pressed="!skill"
          @click="setSkill(null)"
        >
          {{ $t("All") }}
        </button>
        <button
          v-for="item in SKILLS"
          :key="item.value"
          type="button"
          class="learn__skill"
          :class="{ 'is-on': skill === item.value }"
          :aria-pressed="skill === item.value"
          @click="setSkill(item.value)"
        >
          <VIcon :icon="item.icon" size="16" />
          {{ $t(item.title) }}
        </button>
      </nav>
    </div>

    <!-- Search results: lessons of every level -->
    <section v-if="isSearching" class="found" :aria-busy="isFinding" aria-live="polite">
      <VProgressLinear v-if="isFinding && !found" indeterminate color="primary" />
      <p v-else-if="findFailed" class="learn__note">{{ $t("Could not search. Please try again.") }}</p>
      <template v-else-if="found">
        <p class="found__count">
          {{
            found.lessons.length
              ? $t("{count} lessons found", { count: found.lessons.length }, found.lessons.length)
              : $t("No lessons found for “{text}”.", { text: query })
          }}
        </p>
        <ul v-if="found.lessons.length" class="found__list" :class="{ 'path--loading': isFinding }">
          <li v-for="lesson in found.lessons" :key="lesson.id">
            <RouterLink :to="studentLessonRoute(lesson.slug)" class="found__row">
              <span class="found__level">{{ lesson.level?.code }}</span>
              <span class="path__text">
                <span class="path__name">{{ lesson.title_en }}</span>
                <span v-if="isKhmer && lesson.title_km" class="path__km site-km">{{ lesson.title_km }}</span>
                <span class="path__meta">
                  {{ $t(skillTitle(lesson.skill)) }}
                  <template v-if="lesson.best_percent !== null"> · {{ lesson.best_percent }}%</template>
                </span>
              </span>
              <VIcon v-if="lesson.completed_at" icon="tabler-circle-check-filled" size="22" class="found__done" :aria-label="$t('Done')" />
              <VIcon v-else icon="tabler-chevron-right" size="20" class="path__chevron" />
            </RouterLink>
          </li>
        </ul>
        <p v-if="found.more" class="learn__note">{{ $t("Showing the first 30. Type more words to find your lesson.") }}</p>
        <button v-if="!found.lessons.length" type="button" class="site-link found__clear" @click="clearSearch">
          {{ $t("Show all lessons") }}
        </button>
      </template>
    </section>

    <VProgressLinear v-else-if="isLoading && !path" indeterminate color="primary" />

    <template v-else-if="path?.level">
      <!-- The level and how far along it the student is -->
      <section class="learn__level">
        <div class="learn__level-row">
          <div>
            <p class="learn__level-code">{{ $t("Level {code}", { code: path.level.code }) }}</p>
            <p class="learn__level-name">{{ levelName(path.level) }}</p>
          </div>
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

      <!-- The map: one circle per lesson, winding left and right -->
      <ol class="map" :class="{ 'path--loading': isLoading }">
        <li
          v-for="(lesson, index) in lessons"
          :key="lesson.id"
          class="map__step"
          :class="`map__step--${lesson.state}`"
          :style="{ '--x': mapOffset(index) }"
        >
          <RouterLink :to="studentLessonRoute(lesson.slug)" class="map__link">
            <span v-if="lesson.state === 'current'" class="map__start" aria-hidden="true">{{ $t("Start") }}</span>
            <span class="map__dot" aria-hidden="true">
              <VIcon v-if="lesson.state === 'done'" icon="tabler-check" size="30" />
              <VIcon v-else-if="lesson.state === 'current'" icon="tabler-player-play-filled" size="34" />
              <template v-else>{{ lesson.number }}</template>
            </span>
            <span class="map__name">
              <span v-if="lesson.state === 'current'" class="visually-hidden">{{ $t("Now · Lesson {n}", { n: lesson.number }) }}:</span>
              {{ lesson.title_en }}
            </span>
            <span v-if="isKhmer && lesson.title_km" class="map__km site-km">{{ lesson.title_km }}</span>
            <span class="map__meta">
              {{ $t(skillTitle(lesson.skill)) }}
              <template v-if="lesson.best_percent !== null"> · {{ lesson.best_percent }}%</template>
            </span>
            <span v-if="lesson.state === 'done'" class="visually-hidden">{{ $t("Done") }}</span>
          </RouterLink>
        </li>

        <!-- The prize at the end of the level -->
        <li v-if="!skill && lessons.length" class="map__step map__step--prize" :style="{ '--x': mapOffset(lessons.length) }">
          <span class="map__link">
            <span class="map__dot" aria-hidden="true"><VIcon icon="tabler-certificate" size="34" /></span>
            <span class="map__name">{{ $t("Certificate") }} · {{ path.level.code }}</span>
          </span>
        </li>
      </ol>

      <p v-if="skill && !lessons.length" class="learn__note">
        {{ $t("No {skill} lessons in this level yet.", { skill: $t(skillTitle(skill)) }) }}
      </p>
      <p v-else-if="path.done === path.total" class="learn__note">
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
  font-size: clamp(28px, 4vw, 38px);
  font-weight: 800;
  letter-spacing: -0.03em;
}

// The level: a blue banner
.learn__level {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 18px;
  border: 2.5px solid var(--brand-ink);
  border-radius: 20px;
  background: var(--brand-blue);
  box-shadow: 5px 5px 0 var(--brand-ink);
  color: #fff;
}

.learn__level-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.learn__level-code {
  color: #ffd2ae;
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.learn__level-name {
  font-size: 21px;
  font-weight: 800;
  line-height: 1.25;
}

.learn__change {
  display: inline-flex;
  align-items: center;
  min-height: 40px;
  padding: 0 14px;
  border: var(--bold-line);
  border-radius: 12px;
  background: var(--brand-bg);
  color: var(--brand-ink) !important;
  font-size: 14px;
  font-weight: 800;
  text-decoration: none;
}

.learn__bar {
  display: block;
  height: 12px;
  overflow: hidden;
  border: var(--bold-line);
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.3);

  span {
    display: block;
    height: 100%;
    background: var(--brand-orange);
    transition: width 0.3s;
  }
}

.learn__count {
  color: #e4e9fb;
  font-size: 14px;
  font-weight: 600;
}

.learn__levels {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.learn__level-chip {
  min-width: 56px;
  min-height: 44px;
  padding: 0 14px;
  border: var(--bold-line);
  border-radius: 12px;
  background: #fff;
  color: var(--brand-ink);
  font: inherit;
  font-size: 15px;
  font-weight: 800;
  cursor: pointer;

  &.is-on {
    background: var(--brand-ink);
    box-shadow: 3px 3px 0 var(--brand-orange);
    color: #fff;
  }
}

// ── Search + skill buttons (T92) ──
.learn__find {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
}

.learn-search {
  position: relative;
  display: flex;
  align-items: center;
}

.learn-search__icon {
  position: absolute;
  inset-inline-start: 14px;
  color: var(--brand-grey);
  pointer-events: none;
}

.learn-search__input {
  width: 100%;
  min-height: 48px;
  padding: 0 44px;
  border: var(--bold-line);
  border-radius: 14px;
  background: #fff;
  box-shadow: 3px 3px 0 var(--brand-ink);
  color: var(--brand-ink);
  font: inherit;
  font-size: 16px; // 16px: phones do not zoom in when it gets focus
  transition:
    border-color 0.15s,
    background-color 0.15s;

  &::placeholder {
    color: var(--brand-grey);
  }

  &:focus {
    box-shadow: 3px 3px 0 var(--brand-blue);
    outline: none;
  }

  // The browser's own clear button: we have ours
  &::-webkit-search-cancel-button {
    appearance: none;
  }
}

.learn-search__clear {
  position: absolute;
  inset-inline-end: 4px;
  display: grid;
  place-items: center;
  width: 40px;
  height: 40px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--brand-grey);
  cursor: pointer;

  &:hover {
    color: var(--brand-ink);
  }
}

// One line of buttons; on a phone it slides sideways (the page itself never does)
.learn__skills {
  display: flex;
  gap: 8px;
  margin-inline: -16px;
  padding: 2px 16px;
  overflow-x: auto;
  scrollbar-width: none;

  &::-webkit-scrollbar {
    display: none;
  }

  @media (min-width: 768px) {
    flex-wrap: wrap;
    margin-inline: 0;
    padding-inline: 0;
  }
}

.learn__skill {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 6px;
  min-height: 42px;
  padding: 0 14px;
  border: var(--bold-line);
  border-radius: 12px;
  background: #fff;
  color: var(--brand-ink);
  font: inherit;
  font-size: 15px;
  font-weight: 700;
  white-space: nowrap;
  cursor: pointer;

  .v-icon {
    color: var(--brand-grey);
  }

  &.is-on {
    background: var(--brand-orange);
    box-shadow: 2px 2px 0 var(--brand-ink);
    color: var(--brand-ink);

    .v-icon {
      color: var(--brand-ink);
    }
  }

  &:focus-visible {
    outline: 2px solid var(--brand-blue);
    outline-offset: 2px;
  }
}

// ── Search results ──
.found {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.found__count {
  color: var(--brand-grey);
  font-size: 14px;
}

.found__list {
  margin: 0;
  padding: 0;
  list-style: none;
  transition: opacity 0.15s;

  li + li {
    border-block-start: 1px solid var(--brand-line);
  }
}

.found__row {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 64px;
  padding-block: 8px;
  color: var(--brand-ink) !important;
  text-decoration: none;

  &:hover .path__name {
    color: var(--brand-blue);
  }
}

.found__level {
  display: grid;
  flex: none;
  place-items: center;
  width: 40px;
  height: 40px;
  border-radius: 12px;
  background: var(--brand-blue-soft);
  color: var(--brand-blue);
  font-size: 14px;
  font-weight: 700;
}

.found__done {
  flex: none;
  color: var(--brand-green);
}

.found__clear {
  align-self: center;
  border: 0;
  background: none;
  font: inherit;
  cursor: pointer;
}

// Search results fade while a new answer loads
.path--loading {
  opacity: 0.6;
}

// ── The map (T101): circles winding left and right ──
.map {
  --map-step: 56px;

  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 14px;
  margin: 8px 0 0;
  padding: 0;
  list-style: none;
  transition: opacity 0.15s;

  @media (min-width: 600px) {
    --map-step: 88px;
  }
}

.map__step {
  width: 168px;
  transform: translateX(calc(var(--x, 0) * var(--map-step)));
}

.map__link {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  color: var(--brand-ink) !important;
  text-align: center;
  text-decoration: none;

  &:is(a):hover .map__dot {
    transform: translate(-2px, -2px);
    box-shadow: 6px 6px 0 var(--brand-ink);
  }
}

.map__dot {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 72px;
  height: 72px;
  margin-block-end: 6px;
  border: 2.5px dashed var(--brand-ink);
  border-radius: 50%;
  background: var(--brand-bg);
  color: var(--brand-ink);
  font-size: 22px;
  font-weight: 800;
  transition: transform 0.15s, box-shadow 0.15s;
}

.map__step--done .map__dot {
  border-style: solid;
  background: #fff;
  box-shadow: 4px 4px 0 var(--brand-ink);
  color: var(--brand-green-text);
}

.map__step--current .map__dot {
  width: 96px;
  height: 96px;
  border: 3px solid var(--brand-ink);
  background: var(--brand-orange);
  box-shadow: 5px 5px 0 var(--brand-ink), 0 0 0 9px rgba(255, 138, 61, 0.3);
}

.map__step--current .map__link:hover .map__dot {
  box-shadow: 7px 7px 0 var(--brand-ink), 0 0 0 9px rgba(255, 138, 61, 0.3);
}

.map__step--prize .map__dot {
  width: 84px;
  height: 84px;
  border: 2.5px solid var(--brand-ink);
  border-radius: 22px;
  background: var(--brand-ink);
  color: var(--brand-orange);
  transform: rotate(-6deg);
}

// "Start" bubble above the lesson to do now
.map__start {
  position: relative;
  margin-block-end: 10px;
  padding: 4px 12px;
  border-radius: 10px;
  background: var(--brand-ink);
  color: #fff;
  font-size: 13px;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  animation: map-bob 1.6s ease-in-out infinite;

  &::after {
    position: absolute;
    inset-block-start: 100%;
    inset-inline-start: 50%;
    border: 6px solid transparent;
    border-block-start-color: var(--brand-ink);
    content: "";
    transform: translateX(-50%);
  }
}

.map__name {
  font-size: 15px;
  font-weight: 700;
  line-height: 1.3;
}

.map__step--current .map__name {
  font-size: 17px;
  font-weight: 800;
}

.map__km {
  color: var(--brand-grey);
  font-size: 13px;
  line-height: 1.4;
}

.map__meta {
  color: var(--brand-grey);
  font-size: 12px;
  font-weight: 600;
}

@keyframes map-bob {
  50% {
    transform: translateY(-4px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .map__start {
    animation: none;
  }

  .map__dot {
    transition: none;
  }

  .map__link:is(a):hover .map__dot {
    transform: none;
  }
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

.path__km {
  color: #3a3a3c;
  font-size: 15px;
}

.path__meta {
  color: var(--brand-grey);
  font-size: 14px;
}

.path__chevron {
  flex: 0 0 auto;
  color: var(--brand-grey);
}

.learn__note {
  color: var(--brand-grey);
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
