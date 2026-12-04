<script setup>
import LessonCard from "@/components/site/LessonCard.vue";
import SiteLoadError from "@/components/site/SiteLoadError.vue";
import { SKILLS } from "@/constants/learning";
import { useLessonList } from "@/composables/useLessonList";
import { useAuthStore } from "@/stores/authStore";
import { homeRoute, lessonsRoute, signUpRoute } from "@/utils/siteRoutes";

/**
 * Public lesson list (no login). Filters and pages: composables/useLessonList.js
 * (the student system has its own list page: pages/student/lessons/index.vue).
 */
definePage({
  meta: {
    title: "Lessons",
    layout: "public",
    public: true,
    seo: true, // Google may list this page (src/utils/seo.js)
  },
});

const { filters, setFilters, levels, lessons, meta, isLoading, hasError, reload, searchText, applySearch, hasFilters, clearFilters, levelName, goToPage } =
  useLessonList(lessonsRoute);

// Grey cards shown while the first lessons load
const SKELETON_CARDS = 6;

const { locale } = useI18n({ useScope: "global" });
const isKhmer = computed(() => locale.value === "km");

// "All skills" tab + one tab per skill
const SKILL_TABS = [{ value: null, title: "All skills", title_km: "ទាំងអស់", icon: "tabler-star" }, ...SKILLS];

// Visitors see "Sign up" links; logged-in students don't
const auth = useAuthStore();
const isGuest = computed(() => !(auth.isAuthenticated && auth.user));
</script>

<template>
  <div class="lessons-page">
    <!-- Top band: title, search, skill tabs -->
    <section class="lessons-hero">
      <div class="site-container">
        <nav class="lessons-crumbs" :aria-label="$t('Breadcrumb')">
          <RouterLink :to="homeRoute()">{{ $t("Home") }}</RouterLink>
          <span aria-hidden="true">/</span>
          <span aria-current="page">{{ $t("Lessons") }}</span>
        </nav>

        <div class="lessons-hero__row">
          <header class="lessons-hero__text">
            <h1 class="lessons-hero__title">
              {{ $t("Lessons") }}
              <span class="lessons-hero__other" :class="{ 'site-km': !isKhmer }">{{ isKhmer ? "Lessons" : "មេរៀន" }}</span>
            </h1>
            <i18n-t
              v-if="isGuest"
              keypath="Read any lesson for free. {signUp} to take the quizzes and save your progress."
              tag="p"
              class="lessons-hero__lead"
              scope="global"
            >
              <template #signUp>
                <RouterLink :to="signUpRoute()" class="lessons-hero__signup">{{ $t("Sign up") }}</RouterLink>
              </template>
            </i18n-t>
            <p v-else class="lessons-hero__lead">{{ $t("Read any lesson for free. Take the quiz at the end of each lesson.") }}</p>
          </header>

          <label class="lessons-search">
            <VIcon icon="tabler-search" size="18" class="lessons-search__icon" />
            <input
              v-model="searchText"
              type="search"
              class="lessons-search__input"
              :placeholder="$t('Search lessons, e.g. family')"
              :aria-label="$t('Search lessons')"
              @input="applySearch"
            >
          </label>
        </div>

        <!-- Skill tabs -->
        <nav class="lessons-tabs" :aria-label="$t('Skill')">
          <button
            v-for="tab in SKILL_TABS"
            :key="tab.value ?? 'all'"
            type="button"
            class="lessons-tabs__tab"
            :class="[{ 'is-on': filters.skill === tab.value }, tab.value ? `skill-tone skill-tone--${tab.value}` : 'lessons-tabs__tab--all']"
            :aria-pressed="filters.skill === tab.value"
            @click="setFilters({ skill: tab.value })"
          >
            <span class="skill-icon skill-icon--small"><VIcon :icon="tab.icon" size="16" /></span>
            <span class="lessons-tabs__text">
              <span class="lessons-tabs__name">{{ $t(tab.title) }}</span>
              <span v-if="!isKhmer" class="lessons-tabs__km site-km">{{ tab.title_km }}</span>
            </span>
          </button>
        </nav>
      </div>
    </section>

    <div class="site-container lessons-body">
      <!-- Level chips + count -->
      <div class="lessons-tools">
        <div v-if="levels.length" class="lessons-levels" role="group" :aria-label="$t('Level')">
          <button
            v-for="level in [{ id: 'all', code: null }, ...levels]"
            :key="level.id"
            type="button"
            class="lessons-levels__chip"
            :class="{ 'is-on': filters.level === level.code }"
            :aria-pressed="filters.level === level.code"
            @click="setFilters({ level: level.code })"
          >
            <span class="lessons-levels__code">{{ level.code ?? $t("All") }}</span>
            <span class="lessons-levels__name">{{ level.code ? levelName(level) : $t("Every level") }}</span>
          </button>
        </div>

        <p v-if="lessons.length" class="lessons-count">
          {{ $t("{count} lessons", { count: meta?.total ?? lessons.length }, meta?.total ?? lessons.length) }}
        </p>
      </div>

      <!-- Result -->
      <div class="lessons-result" :class="{ 'lessons-result--loading': isLoading && lessons.length }" aria-live="polite">
        <template v-if="lessons.length">
          <div class="lessons-grid">
            <LessonCard v-for="lesson in lessons" :key="lesson.id" :lesson="lesson" />
          </div>

          <nav v-if="meta && meta.last_page > 1" class="lessons-pages" :aria-label="$t('Pages')">
            <button type="button" class="site-link lessons-pages__btn" :disabled="meta.current_page <= 1" @click="goToPage(meta.current_page - 1)">
              <VIcon icon="tabler-arrow-left" size="18" />
              {{ $t("Previous") }}
            </button>
            <span class="lessons-pages__info">
              {{ $t("Page {page} of {pages}", { page: meta.current_page, pages: meta.last_page }) }}
            </span>
            <button type="button" class="site-link lessons-pages__btn" :disabled="meta.current_page >= meta.last_page" @click="goToPage(meta.current_page + 1)">
              {{ $t("Next") }}
              <VIcon icon="tabler-arrow-right" size="18" />
            </button>
          </nav>
        </template>

        <SiteLoadError v-else-if="hasError" :loading="isLoading" @retry="reload" />

        <div v-else-if="isLoading" class="lessons-grid" :aria-label="$t('Loading')" aria-busy="true">
          <div v-for="n in SKELETON_CARDS" :key="n" class="lessons-skeleton">
            <span class="lessons-skeleton__top">
              <span class="site-skeleton lessons-skeleton__icon" />
              <span class="site-skeleton lessons-skeleton__tag" />
            </span>
            <span class="site-skeleton lessons-skeleton__title" />
            <span class="site-skeleton lessons-skeleton__line" />
            <span class="site-skeleton lessons-skeleton__line lessons-skeleton__line--short" />
          </div>
        </div>

        <div v-else class="lessons-empty">
          <p class="lessons-empty__title">{{ hasFilters ? $t("No lessons found.") : $t("No lessons yet. Please come back soon.") }}</p>
          <button v-if="hasFilters" type="button" class="site-link lessons-empty__clear" @click="clearFilters">
            {{ $t("Show all lessons") }}
          </button>
        </div>
      </div>

      <!-- Sign up box (visitors only) -->
      <aside v-if="isGuest" class="lessons-cta">
        <div>
          <h2 class="lessons-cta__title">{{ $t("Check what you learned") }}</h2>
          <p class="lessons-cta__text">{{ $t("Make a free account to take every quiz and keep track of your progress.") }}</p>
        </div>
        <RouterLink :to="signUpRoute()" class="lessons-cta__btn">{{ $t("Sign up free") }}</RouterLink>
      </aside>
    </div>
  </div>
</template>

<style lang="scss" scoped>
// ── Top band ──
.lessons-hero {
  position: relative;
  padding-block-start: clamp(20px, 3vw, 32px);
  border-block-end: 1px solid var(--brand-line);
  background-color: #f7f8fb;
  background-image: radial-gradient(var(--brand-line) 1px, transparent 1px);
  background-size: 22px 22px;
}

.lessons-crumbs {
  display: flex;
  gap: 6px;
  color: var(--brand-grey);
  font-size: 14px;

  a {
    text-decoration: none;

    &:hover {
      color: var(--brand-blue);
    }
  }

  [aria-current] {
    color: var(--brand-ink);
    font-weight: 500;
  }
}

.lessons-hero__row {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px 32px;
  margin-block: clamp(16px, 2.5vw, 24px) clamp(20px, 3vw, 28px);
}

.lessons-hero__text {
  flex: 1 1 420px;
  min-width: 0;
}

.lessons-hero__title {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 4px 12px;
  font-size: clamp(34px, 5vw, 48px);
  font-weight: 800;
  line-height: 1.1;
  letter-spacing: -0.035em;
}

.lessons-hero__other {
  color: var(--brand-blue);
  font-size: 0.55em;
  font-weight: 600;
  letter-spacing: 0;
}

.lessons-hero__lead {
  margin-block-start: 10px !important;
  color: var(--brand-grey);
  font-size: 17px;
}

.lessons-hero__signup {
  color: var(--brand-blue) !important;
  font-weight: 600;
  text-decoration: none;

  &:hover {
    text-decoration: underline;
  }
}

.lessons-search {
  display: flex;
  flex: 0 1 320px;
  align-items: center;
  gap: 10px;
  min-height: 48px;
  padding-inline: 16px;
  border: 1px solid var(--brand-line);
  border-radius: 999px;
  background: #fff;
  cursor: text;
  transition: border-color 0.15s;

  &:focus-within {
    border-color: var(--brand-blue);
    outline: 2px solid var(--brand-blue-soft);
  }

  @media (max-width: 599px) {
    flex-basis: 100%;
  }
}

.lessons-search__icon {
  color: var(--brand-grey);
}

.lessons-search__input {
  flex: 1 1 auto;
  min-width: 0;
  height: 46px;
  border: 0;
  background: none;
  color: var(--brand-ink);
  font: inherit;
  font-size: 16px; // 16px stops phones from zooming in
  outline: none;
}

// ── Skill tabs: sit on the bottom line of the band ──
.lessons-tabs {
  display: flex;
  gap: 4px;
  margin-block-end: -1px;
  overflow-x: auto;
  scrollbar-width: none;

  &::-webkit-scrollbar {
    display: none;
  }

  // Phones: the tabs scroll sideways from edge to edge
  @media (max-width: 599px) {
    margin-inline: -20px;
    padding-inline: 20px;
  }
}

.lessons-tabs__tab {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  gap: 10px;
  min-height: 52px;
  padding: 8px 16px 8px 12px;
  border: 1px solid transparent;
  border-block-end: 0;
  border-radius: 12px 12px 0 0;
  background: none;
  color: var(--brand-grey);
  font: inherit;
  text-align: start;
  cursor: pointer;
  transition: color 0.15s, background-color 0.15s;

  &--all {
    --skill: var(--brand-ink);
    --skill-soft: var(--brand-bg-alt);
  }

  &:hover {
    color: var(--brand-ink);
  }

  // the chosen tab joins the white page below it
  &.is-on {
    border-color: var(--brand-line);
    background: #fff;
    box-shadow: inset 0 -2px 0 var(--brand-blue);
    color: var(--brand-ink);
  }
}

.lessons-tabs__text {
  display: flex;
  flex-direction: column;
  line-height: 1.25;
}

.lessons-tabs__name {
  font-size: 15px;
  font-weight: 600;
}

.lessons-tabs__km {
  font-size: 11px;
  line-height: 1.4;
}

// ── Levels + count ──
.lessons-body {
  padding-block: 24px clamp(48px, 6vw, 72px);
}

.lessons-tools {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px 24px;
  margin-block-end: 20px;
}

.lessons-levels {
  display: flex;
  gap: 8px;
  max-width: 100%;
  overflow-x: auto;
  scrollbar-width: none;

  &::-webkit-scrollbar {
    display: none;
  }
}

.lessons-levels__chip {
  display: inline-flex;
  flex: 0 0 auto;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-width: 72px;
  min-height: 48px;
  padding: 4px 12px;
  border: 1px solid var(--brand-line);
  border-radius: 12px;
  background: #fff;
  color: var(--brand-ink);
  font: inherit;
  line-height: 1.25;
  cursor: pointer;
  transition: border-color 0.15s, background-color 0.15s;

  &:hover {
    border-color: var(--brand-ink);
  }

  &.is-on {
    border-color: var(--brand-ink);
    background: var(--brand-ink);
    color: #fff;

    .lessons-levels__name {
      color: rgba(255, 255, 255, 0.8);
    }
  }
}

.lessons-levels__code {
  font-size: 15px;
  font-weight: 700;
}

.lessons-levels__name {
  color: var(--brand-grey);
  font-size: 11px;
  white-space: nowrap;
}

.lessons-count {
  color: var(--brand-ink);
  font-size: 14px;
  font-weight: 600;
}

.lessons-result {
  transition: opacity 0.15s;

  &--loading {
    opacity: 0.5;
  }
}

.lessons-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
  gap: 18px;
}

// Loading placeholder: the same size as a lesson card
.lessons-skeleton {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-height: 210px;
  padding: 20px 22px;
  border: 1px solid var(--brand-line);
  border-radius: var(--brand-radius);
}

.lessons-skeleton__top {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-block-end: 4px;
}

.lessons-skeleton__icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
}

.lessons-skeleton__tag {
  width: 72px;
  height: 16px;
}

.lessons-skeleton__title {
  width: 70%;
  height: 22px;
}

.lessons-skeleton__line {
  width: 100%;
  height: 14px;

  &--short {
    width: 55%;
  }
}

.lessons-pages {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-block-start: 40px;
}

.lessons-pages__btn {
  padding: 0;
  border: 0;
  background: none;
  font: inherit;
  cursor: pointer;

  &:disabled {
    visibility: hidden;
  }
}

.lessons-pages__info {
  color: var(--brand-grey);
  font-size: 15px;
}

.lessons-empty {
  padding: 64px 24px;
  border-radius: var(--brand-radius);
  background: var(--brand-bg-alt);
  text-align: center;
}

.lessons-empty__title {
  font-size: 19px;
  font-weight: 600;
}

.lessons-empty__clear {
  margin-block-start: 8px;
  padding: 0;
  border: 0;
  background: none;
  font: inherit;
  cursor: pointer;
}

// ── Sign up box: plain blue, white button ──
.lessons-cta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 20px 32px;
  margin-block-start: clamp(36px, 5vw, 56px);
  padding: clamp(24px, 3.5vw, 36px);
  border-radius: 20px;
  background: var(--brand-blue);
  color: #fff;
}

.lessons-cta__title {
  color: #fff !important;
  font-size: clamp(22px, 2.6vw, 26px);
  font-weight: 700;
  letter-spacing: -0.02em;
}

.lessons-cta__text {
  margin-block-start: 6px !important;
  color: rgba(255, 255, 255, 0.85);
}

.lessons-cta__btn {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  min-height: 48px;
  padding: 0 26px;
  border-radius: 999px;
  background: #fff;
  color: var(--brand-blue) !important;
  font-weight: 600;
  text-decoration: none;
  transition: background-color 0.15s;

  &:hover {
    background: var(--brand-blue-soft);
  }

  @media (max-width: 599px) {
    width: 100%;
  }
}
</style>
