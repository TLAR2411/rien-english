<script setup>
import { SKILLS, findOption } from "@/constants/learning";
import HelloBubble from "@/components/site/HelloBubble.vue";
import SiteLoadError from "@/components/site/SiteLoadError.vue";
import { getSiteHome } from "@/services/site";
import { lessonRoute, lessonsRoute, signUpRoute, typingFightGuestRoute } from "@/utils/siteRoutes";

/**
 * Public landing page (no login), bold look (T99, PLAN.md Appendix C):
 * welcome + a small question to try → choose a skill → level path →
 * latest lessons → Typing Fight → how it works → sign up + a real quiz question.
 */
definePage({
  meta: {
    layout: "public",
    public: true,
    seo: true, // Google may list this page (src/utils/seo.js)
  },
});

const { locale } = useI18n({ useScope: "global" });

// null while loading. On failure `loadError` is true and the page shows
// "couldn't load" + Try again (not the "no lessons yet" message).
const home = ref(null);
const isLoading = ref(true);
const loadError = ref(false);

const loadHome = async () => {
  isLoading.value = true;
  loadError.value = false;
  try {
    home.value = await getSiteHome();
  } catch {
    loadError.value = true;
  } finally {
    isLoading.value = false;
  }
};
onMounted(loadHome);

// Grey placeholders while loading
const SKELETON_LEVELS = 5;
const SKELETON_LESSONS = 4;

// Skill cards under the welcome; skills without lessons yet are shown as "soon"
const skills = computed(() =>
  SKILLS.map((skill) => ({
    ...skill,
    count: home.value?.skills?.find((item) => item.value === skill.value)?.lessons_count ?? 0,
  })),
);

const skillTitle = (value) => findOption(SKILLS, value)?.title ?? value;
// English mode shows no Khmer text; Khmer mode shows both
const isKhmer = computed(() => locale.value === "km");
const levelName = (level) => (locale.value === "km" && level.name_km ? level.name_km : level.name);

// Welcome headline (T93): the tagline big in the site language (second part on
// its own line, underlined), the other language small under it. The word
// "hello" is a chat bubble (HelloBubble), like the bubbles in the logo.
const { parts: taglineParts, full: tagline, hello: taglineHello } = useTagline();
const heroTitle = computed(() => taglineParts(locale.value));
const heroHello = computed(() => taglineHello(locale.value));
const heroSubline = computed(() => tagline(isKhmer.value ? "en" : "km"));

// Sample question: the visitor may pick an answer; checking it needs an account
// (quizzes are graded on the server only).
const picked = ref(null);

// Skill cards: the name in the other language under the title
const skillSubtitle = (skill) => (isKhmer.value ? skill.title : skill.title_km);

// Real number of published lessons (no made-up numbers)
const totalLessons = computed(() => skills.value.reduce((sum, skill) => sum + skill.count, 0));

// "Try it now" card in the welcome: a fixed practice question (not from a quiz,
// so it may check itself in the browser). Real quizzes are graded on the server.
const DEMO_OPTIONS = ["am", "is", "are"];
const DEMO_ANSWER = "is";
const demoPick = ref(null);
const demoRight = computed(() => demoPick.value === DEMO_ANSWER);
const demoOptionClass = (word) => ({
  "try__option--right": demoPick.value && word === DEMO_ANSWER,
  "try__option--wrong": demoPick.value === word && word !== DEMO_ANSWER,
});

// Level path: the first level with lessons is "Start here"
const firstOpenLevel = computed(() => home.value?.levels?.find((level) => level.lessons_count)?.id);

// How it works: 3 short steps
const HOW_STEPS = [
  { title: "Learn it in Khmer", text: "One clear rule per lesson, explained in your language." },
  { title: "Listen and practice", text: "Hear real sentences and tap to answer. Mistakes are fine." },
  { title: "Take the quiz", text: "Pass the quiz, keep your streak and move up a level." },
];
</script>

<template>
  <div class="landing">
    <!-- 1. Welcome: headline on the left, a question to try on the right -->
    <section class="landing-hero">
      <div class="site-container landing-hero__inner">
        <div class="landing-hero__text">
          <p class="landing-badge">
            <span class="landing-badge__free">{{ $t("FREE") }}</span>
            {{ $t("Lessons explained in Khmer") }}
          </p>

          <!-- The tagline (PLAN.md Appendix C — Brand): big in the site language,
               the other language small under it -->
          <h1
            class="landing-hero__title"
            :class="{ 'landing-hero__title--km': isKhmer }"
            :lang="isKhmer ? 'km' : 'en'"
          >
            <template v-if="heroHello">
              {{ heroHello.before }}<HelloBubble :word="heroHello.word" />{{ heroHello.after }}
            </template>
            <template v-else>{{ heroTitle[0] }}</template><br>
            <span class="landing-hero__mark">
              {{ heroTitle[1] }}
              <svg viewBox="0 0 300 14" preserveAspectRatio="none" aria-hidden="true">
                <path d="M3 10 C 70 4, 170 2, 297 7" />
              </svg>
            </span>
          </h1>
          <p
            class="landing-hero__sub"
            :class="{ 'site-km': !isKhmer }"
            :lang="isKhmer ? 'en' : 'km'"
          >
            {{ heroSubline }}
          </p>

          <p class="site-lead landing-hero__lead">
            {{ $t("Short lessons in grammar, reading, listening, writing and vocabulary — with every rule explained in Khmer. Read any lesson, no account needed.") }}
          </p>

          <div class="landing-hero__actions">
            <RouterLink :to="lessonsRoute()" class="site-btn">
              {{ $t("Start learning") }}
              <VIcon icon="tabler-arrow-right" size="18" />
            </RouterLink>
            <RouterLink :to="signUpRoute()" class="site-link">{{ $t("Create free account to save progress") }}</RouterLink>
          </div>

          <ul class="landing-ticks">
            <li><VIcon icon="tabler-check" size="16" />{{ $t("100% free") }}</li>
            <li v-if="totalLessons">
              <VIcon icon="tabler-check" size="16" />{{ $t("{count} lessons", { count: totalLessons }, totalLessons) }}
            </li>
            <li><VIcon icon="tabler-check" size="16" />{{ $t("Khmer explanations") }}</li>
          </ul>
        </div>

        <!-- Try it now: one small question that checks itself -->
        <div class="try">
          <div class="try__streak" aria-hidden="true">
            <VIcon icon="tabler-flame" size="22" />
            <span>
              {{ $t("Keep a daily streak") }}
              <small>{{ $t("Learn a little every day") }}</small>
            </span>
          </div>

          <div class="try__card">
            <p class="try__label">{{ $t("Try it now · no sign-up") }}</p>
            <div class="try__bar" aria-hidden="true">
              <span :style="{ width: demoRight ? '100%' : demoPick ? '60%' : '35%' }" />
            </div>

            <div class="try__tip">
              <p class="try__tip-label">Grammar tip · <span class="site-km">គន្លឹះ</span></p>
              <p class="site-km" lang="km">ពាក្យ <b>is</b> ប្រើជាមួយ he, she, it</p>
            </div>

            <p class="try__ask">{{ $t("Fill in the blank") }}</p>
            <p class="try__sentence" lang="en">
              She <span class="try__blank">{{ demoRight ? DEMO_ANSWER : "?" }}</span> a teacher.
            </p>
            <p class="try__km site-km" lang="km">នាងជាគ្រូបង្រៀន។</p>

            <div class="try__options" role="group" :aria-label="$t('Fill in the blank')">
              <button
                v-for="word in DEMO_OPTIONS"
                :key="word"
                type="button"
                class="try__option"
                :class="demoOptionClass(word)"
                :aria-pressed="demoPick === word"
                @click="demoPick = word"
              >
                {{ word }}
              </button>
            </div>

            <div aria-live="polite">
              <Transition name="site-fade" mode="out-in">
                <div v-if="demoRight" key="right" class="try__result try__result--right">
                  <span>
                    <b>{{ $t("Correct!") }}</b>
                    <small class="site-km" lang="km">She → is</small>
                  </span>
                  <RouterLink :to="lessonsRoute({ skill: 'grammar' })" class="try__next">
                    {{ $t("Next: read the lesson") }}
                    <VIcon icon="tabler-arrow-right" size="16" />
                  </RouterLink>
                </div>
                <div v-else-if="demoPick" key="wrong" class="try__result try__result--wrong">
                  <span>
                    <b>{{ $t("Almost! Try again.") }}</b>
                    <small class="site-km" lang="km">ចាំថា៖ I am · You are · She is</small>
                  </span>
                </div>
              </Transition>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 2. Choose a skill -->
    <section class="landing-section">
      <div class="site-container">
        <div class="landing-head landing-head--row">
          <div>
            <p class="landing-eyebrow">{{ $t("Start anywhere") }}</p>
            <h2 class="landing-head__title">{{ $t("Choose a skill") }}</h2>
          </div>
          <p class="landing-head__lead landing-head__side">{{ $t("Each skill has short lessons and a quiz.") }}</p>
        </div>
        <ul class="skills">
          <li v-for="skill in skills" :key="skill.value">
            <component
              :is="skill.count ? 'RouterLink' : 'div'"
              :to="skill.count ? lessonsRoute({ skill: skill.value }) : undefined"
              class="skills__card skill-tone"
              :class="[`skill-tone--${skill.value}`, { 'skills__card--soon': home && !skill.count }]"
            >
              <span class="skill-icon skills__icon"><VIcon :icon="skill.icon" size="24" /></span>
              <span class="skills__text">
                <span class="skills__name">{{ $t(skill.title) }}</span>
                <span class="skills__sub" :class="{ 'site-km': !isKhmer }">{{ skillSubtitle(skill) }}</span>
              </span>
              <span v-if="isLoading && !home" class="site-skeleton skills__skeleton" />
              <span v-else-if="skill.count" class="skills__count">
                {{ $t("{count} lessons", { count: skill.count }, skill.count) }}
                <VIcon icon="tabler-arrow-right" size="16" />
              </span>
              <span v-else-if="home" class="skills__count skills__count--soon">{{ $t("Coming soon") }}</span>
            </component>
          </li>
        </ul>
      </div>
    </section>

    <!-- 3. Level path: A1 → C1 on a blue panel -->
    <section class="landing-section">
      <div class="site-container">
        <div class="path-panel">
          <div class="landing-head landing-head--row">
            <div>
              <p class="landing-eyebrow landing-eyebrow--light">{{ $t("Your learning path") }}</p>
              <h2 class="landing-head__title">{{ $t("Learn step by step") }}</h2>
            </div>
            <p class="landing-head__lead landing-head__side">{{ $t("New to English? Start at A1. Move up one level at a time.") }}</p>
          </div>

          <ol v-if="isLoading && !home" class="path" aria-busy="true" :aria-label="$t('Loading')">
            <li v-for="n in SKELETON_LEVELS" :key="n" class="path__step">
              <span class="path__link">
                <span class="path__dot path__dot--skeleton" />
                <span class="path__skeleton-line" />
              </span>
            </li>
          </ol>
          <ol v-else-if="home?.levels?.length" class="path">
            <li v-for="level in home.levels" :key="level.id" class="path__step">
              <RouterLink :to="lessonsRoute({ level: level.code })" class="path__link">
                <span
                  class="path__dot"
                  :class="{
                    'path__dot--open': level.lessons_count,
                    'path__dot--start': level.id === firstOpenLevel,
                  }"
                >{{ level.code }}</span>
                <span class="path__name">{{ levelName(level) }}</span>
                <span
                  class="path__tag"
                  :class="{
                    'path__tag--start': level.id === firstOpenLevel,
                    'path__tag--soon': !level.lessons_count,
                  }"
                >
                  {{
                    level.id === firstOpenLevel
                      ? $t("Start here")
                      : level.lessons_count
                        ? $t("{count} lessons", { count: level.lessons_count }, level.lessons_count)
                        : $t("Coming soon")
                  }}
                </span>
              </RouterLink>
            </li>
          </ol>
        </div>
      </div>
    </section>

    <!-- 4. Latest lessons -->
    <section class="landing-section">
      <div class="site-container">
        <div class="landing-head landing-head--row">
          <h2 class="landing-head__title">{{ $t("Latest lessons") }}</h2>
          <RouterLink v-if="home?.latest?.length" :to="lessonsRoute()" class="site-link">
            {{ $t("See all lessons") }}
            <VIcon icon="tabler-arrow-right" size="18" />
          </RouterLink>
        </div>

        <ul v-if="home?.latest?.length" class="latest">
          <li v-for="lesson in home.latest" :key="lesson.id">
            <RouterLink :to="lessonRoute(lesson.slug)" class="latest__row">
              <span class="latest__level">{{ lesson.level?.code }}</span>
              <span class="latest__text">
                <span class="latest__title">{{ lesson.title_en }}</span>
                <span v-if="isKhmer && lesson.title_km" class="latest__km site-km">{{ lesson.title_km }}</span>
              </span>
              <span class="latest__skill">{{ $t(skillTitle(lesson.skill)) }}</span>
              <VIcon icon="tabler-chevron-right" size="20" class="latest__arrow" />
            </RouterLink>
          </li>
        </ul>
        <SiteLoadError v-else-if="loadError" :loading="isLoading" @retry="loadHome" />
        <ul v-else-if="isLoading" class="latest" aria-busy="true" :aria-label="$t('Loading')">
          <li v-for="n in SKELETON_LESSONS" :key="n" class="latest__row">
            <span class="site-skeleton latest__skeleton-level" />
            <span class="site-skeleton latest__skeleton-title" />
          </li>
        </ul>
        <p v-else class="landing-head__lead">{{ $t("No lessons yet. Please come back soon.") }}</p>
      </div>
    </section>

    <!-- 5. Typing Fight -->
    <section class="landing-section">
      <div class="site-container fight">
        <div class="fight__text">
          <p class="landing-eyebrow">{{ $t("Game") }}</p>
          <h2 class="landing-head__title fight__title">
            {{ $t("Typing Fight") }}
            <span>{{ $t("Race a friend or the computer") }}</span>
          </h2>
          <p class="landing-head__lead">
            {{ $t("Type English sentences faster than the other player. Spell them right to move ahead.") }}
          </p>
          <div class="fight__actions">
            <RouterLink :to="typingFightGuestRoute()" class="site-btn fight__btn">
              {{ $t("Play now") }}
              <VIcon icon="tabler-keyboard" size="18" />
            </RouterLink>
          </div>
        </div>

        <!-- A picture of a race (decoration only) -->
        <div class="fight__race" aria-hidden="true">
          <p class="fight__line" lang="en">
            <span class="fight__done">Nice to meet </span><span class="fight__cursor">y</span><span class="fight__todo">ou. Where do you live?</span>
          </p>
          <div class="fight__lane">
            <span>{{ $t("You") }}</span>
            <span class="fight__track"><span class="fight__fill fight__fill--you" /></span>
          </div>
          <div class="fight__lane">
            <span>{{ $t("A friend") }}</span>
            <span class="fight__track"><span class="fight__fill fight__fill--friend" /></span>
          </div>
        </div>
      </div>
    </section>

    <!-- 6. How it works -->
    <section class="landing-section landing-section--alt">
      <div class="site-container">
        <h2 class="landing-head__title how__title">{{ $t("A few minutes a day is enough") }}</h2>
        <ol class="how">
          <li v-for="(step, index) in HOW_STEPS" :key="step.title" class="how__step">
            <span class="how__num" :class="`how__num--${index + 1}`">{{ index + 1 }}</span>
            <h3 class="how__name">{{ $t(step.title) }}</h3>
            <p class="how__text">{{ $t(step.text) }}</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- 7. Sign up + a real quiz question (checked on the server after sign-up) -->
    <section class="landing-section">
      <div class="site-container">
        <div class="final" :class="{ 'final--single': !home?.question }">
          <div class="final__text">
            <h2 class="landing-head__title">{{ $t("Start your first lesson today.") }}</h2>
            <p class="final__lead">
              {{ $t("Reading is free for everyone. Sign up to take quizzes and keep your scores.") }}
            </p>
            <RouterLink :to="signUpRoute()" class="site-btn final__btn">{{ $t("Sign up free") }}</RouterLink>
          </div>

          <div v-if="home?.question" class="test__card">
            <p class="test__from">
              {{ $t("From the lesson") }}
              <RouterLink :to="lessonRoute(home.question.lesson.slug)">{{ home.question.lesson.title_en }}</RouterLink>
            </p>
            <p class="test__prompt">{{ home.question.prompt }}</p>
            <div class="test__options" role="radiogroup" :aria-label="home.question.prompt">
              <button
                v-for="option in home.question.options"
                :key="option.id"
                type="button"
                role="radio"
                :aria-checked="picked === option.id"
                class="test__option"
                :class="{ 'test__option--picked': picked === option.id }"
                @click="picked = option.id"
              >
                {{ option.text }}
              </button>
            </div>
            <Transition name="site-fade">
              <p v-if="picked" class="test__check">
                {{ $t("Sign up free to check your answer.") }}
                <RouterLink :to="signUpRoute(lessonRoute(home.question.lesson.slug).path)">{{ $t("Sign up free") }}</RouterLink>
              </p>
            </Transition>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<style lang="scss" scoped>
// Bold look (T99): paper, black outlines, hard shadows, only blue + orange.
// Colors and outline/shadow sizes come from assets/styles/site-bold.scss.

.landing-section {
  padding-block: clamp(44px, 6vw, 80px);

  &--alt {
    border-block: var(--bold-line);
    background: var(--brand-bg-alt);
  }
}

.landing-head {
  max-width: 600px;
  margin-block-end: clamp(24px, 3vw, 36px);

  &--row {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 8px 32px;
    max-width: none;
  }
}

.landing-head__title {
  font-size: clamp(30px, 4.4vw, 46px);
  font-weight: 800;
  line-height: 1.1;
  letter-spacing: -0.03em;
}

.landing-head__lead {
  margin-block-start: 8px;
  color: var(--brand-grey);
  font-size: 17px;
}

.landing-head__side {
  max-width: 360px;
  margin: 0;
}

.landing-eyebrow {
  margin-block-end: 8px !important;
  color: var(--brand-orange-text);
  font-size: 13px;
  font-weight: 800;
  letter-spacing: 0.1em;
  text-transform: uppercase;

  &--light {
    color: #ffd2ae;
  }
}

// Khmer headings: a little lighter, they look heavy in bold
.site--km {
  .landing-head__title {
    font-weight: 700;
    letter-spacing: 0;
    line-height: 1.35;
  }

  .landing-eyebrow {
    letter-spacing: 0;
  }
}

// ── 1. Welcome ──
.landing-hero {
  position: relative;
  padding-block: clamp(36px, 6vw, 80px) clamp(48px, 6vw, 88px);
  overflow: hidden;

  // dot paper behind everything, fading out at the bottom
  &::before {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(29, 29, 31, 0.14) 1.2px, transparent 1.2px);
    background-size: 22px 22px;
    content: "";
    mask-image: linear-gradient(to bottom, #000 50%, transparent);
    pointer-events: none;
  }
}

.landing-hero__inner {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
  align-items: center;
  gap: clamp(40px, 5vw, 72px);

  @media (max-width: 899px) {
    grid-template-columns: minmax(0, 1fr);
  }
}

.landing-hero__text {
  > * {
    animation: landing-rise 0.6s ease-out both;
  }

  @for $i from 2 through 7 {
    > :nth-child(#{$i}) {
      animation-delay: #{($i - 1) * 0.07}s;
    }
  }
}

.landing-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 4px 14px 4px 4px;
  border: var(--bold-line);
  border-radius: 999px;
  background: #fff;
  box-shadow: 2px 2px 0 var(--brand-ink);
  font-size: 14px;
  font-weight: 600;
}

.landing-badge__free {
  padding: 1px 9px;
  border-radius: 999px;
  background: var(--brand-orange);
  color: var(--brand-ink);
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.04em;
}

.landing-hero__title {
  margin-block-start: 22px !important;
  font-size: clamp(42px, 6.8vw, 76px);
  font-weight: 800;
  line-height: 1.1; // room for the tail of the "hello" bubble
  letter-spacing: -0.045em;
}

// Khmer headline: sized so the underlined part fits on one line (360 px phone up)
.landing-hero__title--km {
  font-family: "kantumruy", "inter", sans-serif;
  font-size: clamp(26px, 7.4vw, 46px);
  font-weight: 700;
  line-height: 1.4;
  letter-spacing: 0;

  .landing-hero__mark {
    white-space: normal;
  }
}

// the "hello" bubble: a hard shadow that follows the tail too
.landing-hero__title :deep(.hello) {
  filter: drop-shadow(0.05em 0.05em 0 var(--brand-ink));
}

// Second part of the headline with a thick orange line under it
.landing-hero__mark {
  position: relative;
  display: inline-block;
  white-space: nowrap;

  svg {
    position: absolute;
    inset-block-end: -0.08em;
    inset-inline: 0;
    width: 100%;
    height: 0.2em;
    overflow: visible;
    animation: landing-draw 0.8s ease-out 1.6s both; // after "hello" is typed
  }

  path {
    fill: none;
    stroke: var(--brand-orange);
    stroke-linecap: round;
    stroke-width: 8;
    vector-effect: non-scaling-stroke;
  }
}

.landing-hero__sub {
  margin-block-start: 20px !important;
  color: var(--brand-blue);
  font-size: clamp(19px, 2.4vw, 23px);
  font-weight: 700;

  &.site-km {
    font-weight: 600;
  }
}

.landing-hero__lead {
  max-width: 32rem;
  margin-block-start: 14px !important;
}

.landing-hero__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px 24px;
  margin-block-start: 30px;

  .site-btn {
    min-height: 56px;
    padding-inline: 28px;
    font-size: 18px;
    box-shadow: 5px 5px 0 var(--brand-ink);

    &:hover {
      box-shadow: 7px 7px 0 var(--brand-ink);
    }
  }

  @media (max-width: 599px) {
    flex-direction: column;
    align-items: stretch;
    text-align: center;

    .site-link {
      justify-content: center;
    }
  }
}

.landing-ticks {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 22px;
  margin: 22px 0 0;
  padding: 0;
  color: var(--brand-grey);
  font-size: 14px;
  font-weight: 600;
  list-style: none;

  li {
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  .v-icon {
    color: var(--brand-green);
  }

  @media (max-width: 599px) {
    justify-content: center;
  }
}

// ── Try it now card ──
.try {
  position: relative;
  max-width: 480px;
  margin-inline: auto;
  width: 100%;
  padding-block-start: 18px;
  animation: landing-rise 0.7s ease-out 0.25s both;
}

.try__streak {
  position: absolute;
  z-index: 1;
  inset-block-start: 0;
  inset-inline-start: -12px;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 14px;
  border: var(--bold-line);
  border-radius: 14px;
  background: var(--brand-orange);
  box-shadow: 3px 3px 0 var(--brand-ink);
  color: var(--brand-ink);
  font-size: 14px;
  font-weight: 800;
  line-height: 1.25;
  transform: rotate(-4deg);

  small {
    display: block;
    font-size: 12px;
    font-weight: 500;
  }

  @media (max-width: 599px) {
    inset-inline-start: 4px;
  }
}

.try__card {
  padding: 34px clamp(20px, 3vw, 30px) clamp(20px, 3vw, 28px);
  border: 2.5px solid var(--brand-ink);
  border-radius: 24px;
  background: #fff;
  box-shadow: var(--bold-shadow-big);
}

.try__label {
  margin-block-start: 12px !important;
  color: var(--brand-grey);
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.try__bar {
  height: 12px;
  margin-block-start: 12px;
  overflow: hidden;
  border: var(--bold-line);
  border-radius: 999px;
  background: var(--brand-bg-alt);

  span {
    display: block;
    height: 100%;
    background: var(--brand-blue);
    transition: width 0.4s ease;
  }
}

.try__tip {
  margin-block-start: 20px;
  padding: 12px 16px;
  border-radius: 14px;
  background: var(--brand-bg-alt);
  font-size: 15px;
}

.try__tip-label {
  color: var(--brand-orange-text);
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.try__ask {
  margin-block-start: 20px !important;
  color: var(--brand-grey);
  font-size: 14px;
  font-weight: 600;
}

.try__sentence {
  margin-block-start: 4px !important;
  font-size: clamp(28px, 3.4vw, 34px);
  font-weight: 800;
  line-height: 1.25;
  letter-spacing: -0.03em;
}

.try__blank {
  display: inline-block;
  min-width: 2.2em;
  border-block-end: 4px solid var(--brand-blue);
  color: var(--brand-blue);
  text-align: center;
}

.try__km {
  margin-block-start: 4px !important;
  color: var(--brand-grey);
  font-size: 15px;
}

.try__options {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  margin-block-start: 20px;
}

.try__option {
  min-height: 56px;
  border: var(--bold-line);
  border-radius: 14px;
  background: #fff;
  box-shadow: 3px 3px 0 var(--brand-ink);
  color: var(--brand-ink);
  font: inherit;
  font-size: 20px;
  font-weight: 800;
  cursor: pointer;
  transition: transform 0.12s, box-shadow 0.12s;

  &:hover {
    transform: translate(-2px, -2px);
    box-shadow: 5px 5px 0 var(--brand-ink);
  }

  &:active {
    transform: translate(2px, 2px);
    box-shadow: 1px 1px 0 var(--brand-ink);
  }

  &--right {
    background: var(--brand-green-text);
    color: #fff;
  }

  &--wrong {
    background: var(--brand-red-text);
    color: #fff;
  }
}

.try__result {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px 16px;
  margin-block-start: 18px;
  padding: 12px 14px;
  border: 2px solid;
  border-radius: 14px;
  line-height: 1.4;

  span {
    display: flex;
    flex-direction: column;
  }

  small {
    font-size: 14px;
  }

  &--right {
    border-color: var(--brand-green-text);
    background: var(--brand-green-soft);
    color: #14532d;
  }

  &--wrong {
    border-color: var(--brand-red-text);
    background: var(--brand-red-soft);
    color: #7f1d1d;
  }
}

.try__next {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  min-height: 44px;
  padding: 0 14px;
  border-radius: 10px;
  background: var(--brand-green-text);
  color: #fff !important;
  font-size: 14px;
  font-weight: 700;
  text-decoration: none;
}

// ── 2. Skills ──
.skills {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 18px;
  margin: 0;
  padding: 0;
  list-style: none;

  @media (max-width: 1023px) {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  @media (max-width: 599px) {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;

    li:last-child:nth-child(odd) {
      grid-column: 1 / -1;
    }
  }
}

.skills__card {
  display: flex;
  flex-direction: column;
  gap: 14px;
  height: 100%;
  padding: 20px;
  border: var(--bold-line);
  border-radius: 20px;
  background: #fff;
  box-shadow: var(--bold-shadow);
  text-decoration: none;
  transition: transform 0.15s, box-shadow 0.15s;

  &:is(a):hover {
    transform: translate(-3px, -3px);
    box-shadow: 7px 7px 0 var(--brand-ink);
  }

  &--soon {
    border-style: dashed;
    box-shadow: none;

    .skills__icon {
      opacity: 0.6;
    }
  }
}

.skills__icon {
  width: 52px;
  height: 52px;
  border-radius: 14px;
}

.skills__text {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-width: 0;
}

.skills__name {
  font-size: 20px;
  font-weight: 800;
  line-height: 1.25;
  letter-spacing: -0.01em;
}

.skills__sub {
  color: var(--brand-blue);
  font-size: 14px;
  font-weight: 600;
}

.skills__count {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--brand-ink);
  font-size: 14px;
  font-weight: 800;

  &--soon {
    color: var(--brand-grey);
    font-weight: 600;
  }
}

.skills__skeleton {
  width: 80px;
  height: 16px;
}

// ── 3. Level path on a blue panel ──
.path-panel {
  padding: clamp(28px, 5vw, 56px) clamp(20px, 4vw, 48px);
  border: 2.5px solid var(--brand-ink);
  border-radius: 28px;
  background: var(--brand-blue);
  box-shadow: var(--bold-shadow-big);
  color: #fff;

  .landing-head__title {
    color: #fff;
  }

  .landing-head__lead {
    color: #e4e9fb;
  }
}

.path {
  position: relative;
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
  margin: clamp(16px, 3vw, 32px) 0 0;
  padding: 0;
  list-style: none;

  // the dashed road that joins the steps
  &::before {
    position: absolute;
    inset-block-start: 42px;
    inset-inline: 10%;
    border-block-start: 3px dashed rgba(255, 255, 255, 0.55);
    content: "";
  }

  @media (max-width: 767px) {
    grid-template-columns: minmax(0, 1fr);

    &::before {
      inset-block: 40px;
      inset-inline: 39px auto;
      border-block-start: 0;
      border-inline-start: 3px dashed rgba(255, 255, 255, 0.55);
    }
  }
}

// every second step a little lower: a winding road
@media (min-width: 768px) {
  .path__step:nth-child(even) {
    padding-block-start: 36px;
  }
}

.path__link {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  color: #fff;
  text-align: center;
  text-decoration: none;

  @media (max-width: 767px) {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    column-gap: 18px;
    text-align: start;

    .path__dot {
      grid-row: span 2;
    }

    .path__tag {
      justify-self: start;
    }
  }
}

.path__dot {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 80px;
  height: 80px;
  border: 2.5px dashed rgba(255, 255, 255, 0.7);
  border-radius: 50%;
  background: transparent;
  color: #fff;
  font-size: 22px;
  font-weight: 800;
  transition: transform 0.15s, box-shadow 0.15s;

  &--open {
    border: 2.5px solid var(--brand-ink);
    background: #fff;
    box-shadow: 4px 4px 0 var(--brand-ink);
    color: var(--brand-ink);
  }

  &--start {
    background: var(--brand-orange);
  }

  &--skeleton {
    border: 0;
    background: rgba(255, 255, 255, 0.25);
  }
}

.path__link:hover .path__dot--open {
  transform: translate(-2px, -2px);
  box-shadow: 6px 6px 0 var(--brand-ink);
}

.path__name {
  font-weight: 700;
  line-height: 1.3;
}

.path__tag {
  padding: 3px 10px;
  border-radius: 8px;
  background: #fff;
  color: var(--brand-ink);
  font-size: 12px;
  font-weight: 800;

  &--start {
    background: var(--brand-ink);
    color: #fff;
  }

  &--soon {
    background: rgba(29, 29, 31, 0.3);
    color: #fff;
  }
}

.path__skeleton-line {
  width: 80px;
  height: 14px;
  border-radius: 6px;
  background: rgba(255, 255, 255, 0.25);
}

// ── 4. Latest lessons: one card with rows ──
.latest {
  margin: 0;
  padding: 0;
  overflow: hidden;
  border: var(--bold-line);
  border-radius: 20px;
  background: #fff;
  box-shadow: var(--bold-shadow);
  list-style: none;

  > li:last-child .latest__row,
  > .latest__row:last-child {
    border-block-end: 0;
  }
}

.latest__row {
  display: flex;
  align-items: center;
  gap: 18px;
  min-height: 70px;
  padding: 12px 20px;
  border-block-end: 1.5px solid var(--brand-ink);
  text-decoration: none;
  transition: background-color 0.15s;

  &:is(a):hover {
    background: var(--brand-orange-soft);
  }
}

.latest__level {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  min-width: 46px;
  padding: 2px 8px;
  border: 1.5px solid var(--brand-ink);
  border-radius: 8px;
  background: var(--brand-blue);
  color: #fff;
  font-size: 14px;
  font-weight: 800;
}

.latest__text {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-width: 0;
}

.latest__title {
  font-size: 18px;
  font-weight: 700;
  line-height: 1.35;
}

.latest__km {
  color: var(--brand-grey);
  font-size: 15px;
  line-height: 1.5;
}

.latest__skill {
  flex: 0 0 auto;
  color: var(--brand-grey);
  font-size: 15px;
  font-weight: 600;

  @media (max-width: 599px) {
    display: none;
  }
}

.latest__arrow {
  flex: 0 0 auto;
  color: var(--brand-ink);
}

.latest__skeleton-level {
  flex: 0 0 46px;
  height: 22px;
}

.latest__skeleton-title {
  width: min(360px, 60%);
  height: 18px;
}

// ── 5. Typing Fight ──
.fight {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  align-items: center;
  gap: clamp(32px, 5vw, 64px);

  @media (max-width: 899px) {
    grid-template-columns: minmax(0, 1fr);
  }
}

.fight__title span {
  display: block;
  color: var(--brand-blue);
}

.fight__actions {
  margin-block-start: 26px;
}

.fight__btn {
  background: var(--brand-orange);
  color: var(--brand-ink) !important;

  &:hover {
    background: var(--brand-orange);
  }
}

.fight__race {
  padding: clamp(20px, 3vw, 28px);
  border-radius: 24px;
  background: var(--brand-ink);
  box-shadow: 8px 8px 0 var(--brand-orange);
  color: #fbf7f0;
}

.fight__line {
  padding: 16px 18px;
  border-radius: 14px;
  background: #2b2a27;
  font-family: ui-monospace, "SF Mono", Menlo, monospace;
  font-size: clamp(16px, 2vw, 19px);
  line-height: 1.5;
}

.fight__done {
  color: #8fd9ae;
}

.fight__cursor {
  border-radius: 3px;
  background: var(--brand-orange);
  color: var(--brand-ink);
  animation: fight-blink 1s steps(1) infinite;
}

.fight__todo {
  color: #a8a294;
}

.fight__lane {
  display: grid;
  gap: 8px;
  margin-block-start: 20px;
  font-size: 14px;
  font-weight: 700;
}

.fight__track {
  display: block;
  height: 14px;
  overflow: hidden;
  border-radius: 999px;
  background: #2b2a27;
}

.fight__fill {
  display: block;
  height: 100%;
  border-radius: inherit;
  animation: fight-race 4s ease-in-out infinite alternate;

  &--you {
    width: 64%;
    background: #7d9cf0;
  }

  &--friend {
    width: 50%;
    background: var(--brand-orange);
    animation-delay: -1.5s;
  }
}

@keyframes fight-blink {
  50% {
    background: transparent;
    color: #a8a294;
  }
}

@keyframes fight-race {
  from {
    transform: translateX(-12%);
  }
}

// ── 6. How it works ──
.how__title {
  text-align: center;
}

.how {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
  margin: clamp(28px, 4vw, 44px) 0 0;
  padding: 0;
  list-style: none;

  @media (max-width: 767px) {
    grid-template-columns: minmax(0, 1fr);
  }
}

.how__step {
  padding: 26px;
  border: var(--bold-line);
  border-radius: 20px;
  background: var(--brand-bg);
}

.how__num {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  border: var(--bold-line);
  border-radius: 50%;
  font-size: 24px;
  font-weight: 800;

  &--1 {
    background: var(--brand-blue);
    color: #fff;
  }

  &--2 {
    background: var(--brand-orange);
    color: var(--brand-ink);
  }

  &--3 {
    background: var(--brand-ink);
    color: #fff;
  }
}

.how__name {
  margin-block-start: 16px !important;
  font-size: 20px;
  font-weight: 800;
}

.how__text {
  margin-block-start: 6px !important;
  color: var(--brand-grey);
}

// ── 7. Sign up + real question ──
.final {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1fr);
  align-items: center;
  gap: clamp(28px, 4vw, 56px);
  padding: clamp(28px, 5vw, 56px) clamp(20px, 4vw, 48px);
  border: 2.5px solid var(--brand-ink);
  border-radius: 28px;
  background: var(--brand-orange);
  box-shadow: var(--bold-shadow-big);

  &--single {
    grid-template-columns: minmax(0, 1fr);
    text-align: center;
  }

  @media (max-width: 899px) {
    grid-template-columns: minmax(0, 1fr);
  }
}

.final__lead {
  margin-block-start: 12px !important;
  font-size: 17px;
  font-weight: 500;
}

.final__btn {
  margin-block-start: 24px;
  min-height: 54px;
  padding-inline: 28px;
}

.test__card {
  padding: clamp(20px, 3vw, 28px);
  border: var(--bold-line);
  border-radius: 20px;
  background: #fff;
  box-shadow: var(--bold-shadow);
}

.test__from {
  color: var(--brand-grey);
  font-size: 14px;

  a {
    color: var(--brand-blue);
    font-weight: 700;
    text-decoration: none;
  }
}

.test__prompt {
  margin-block-start: 8px !important;
  font-size: clamp(19px, 2.2vw, 22px);
  font-weight: 700;
  line-height: 1.35;
}

.test__options {
  display: grid;
  gap: 10px;
  margin-block-start: 16px;
}

.test__option {
  min-height: 50px;
  padding: 10px 16px;
  border: var(--bold-line);
  border-radius: 12px;
  background: #fff;
  box-shadow: 3px 3px 0 var(--brand-ink);
  color: var(--brand-ink);
  font: inherit;
  font-size: 16px;
  font-weight: 600;
  text-align: start;
  cursor: pointer;
  transition: transform 0.12s, box-shadow 0.12s;

  &:hover {
    transform: translate(-2px, -2px);
    box-shadow: 5px 5px 0 var(--brand-ink);
  }

  &--picked {
    background: var(--brand-blue);
    color: #fff;
  }
}

.test__check {
  margin-block-start: 18px !important;
  color: var(--brand-grey);

  a {
    color: var(--brand-blue);
    font-weight: 700;
    text-decoration: none;
  }
}

// ── Motion ──
@keyframes landing-rise {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
}

// Negative top / bottom / left: the round line ends and the thickness are never cut
@keyframes landing-draw {
  from {
    clip-path: inset(-100% 100% -100% -10px);
  }

  to {
    clip-path: inset(-100% -10px -100% -10px);
  }
}

// People who turn off motion on their device see everything still
@media (prefers-reduced-motion: reduce) {
  .landing-hero__text > *,
  .landing-hero__mark svg,
  .try,
  .fight__cursor,
  .fight__fill {
    animation: none;
  }

  .try__option,
  .skills__card,
  .path__dot,
  .test__option {
    transition: none;

    &:hover,
    &:active {
      transform: none;
    }
  }
}
</style>
