<script setup>
import { SKILLS, findOption } from "@/constants/learning";
import SiteLoadError from "@/components/site/SiteLoadError.vue";
import { getSiteHome } from "@/services/site";
import { lessonRoute, lessonsRoute, signUpRoute } from "@/utils/siteRoutes";

/**
 * Public landing page (no login). Calm sections, real content only
 * (PLAN.md Appendix C): welcome + lesson preview → choose a skill →
 * level path → latest lessons → try a real quiz question.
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
// its own line, underlined), the other language small under it
const { parts: taglineParts, full: tagline } = useTagline();
const heroTitle = computed(() => taglineParts(locale.value));
const heroSubline = computed(() => tagline(isKhmer.value ? "en" : "km"));

// Sample question: the visitor may pick an answer; checking it needs an account
// (quizzes are graded on the server only).
const picked = ref(null);

// Skill cards: the name in the other language under the title
const skillSubtitle = (skill) => (isKhmer.value ? skill.title : skill.title_km);

// Real number of published lessons (no made-up numbers)
const totalLessons = computed(() => skills.value.reduce((sum, skill) => sum + skill.count, 0));
</script>

<template>
  <div class="landing">
    <!-- 1. Welcome -->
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
            {{ heroTitle[0] }}<br>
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

        <!-- A picture of a lesson (decoration only, not clickable) -->
        <div class="demo" aria-hidden="true">
          <div class="demo__phone">
            <div class="demo__screen">
              <div class="demo__head">
                <span>Lesson 3 · Greetings</span>
                <span class="demo__step">3 / 8</span>
              </div>
              <div class="demo__bar"><span /></div>

              <div class="demo__msg">
                Hello! What do you do?
                <small class="site-km">សួស្តី! តើអ្នកធ្វើការអ្វី?</small>
              </div>
              <div class="demo__msg demo__msg--me">
                I am a student.
                <small class="site-km">ខ្ញុំជាសិស្ស។</small>
              </div>

              <div class="demo__tip">
                <p class="demo__tip-label">Grammar tip · <span class="site-km">គន្លឹះ</span></p>
                <p class="site-km">ពាក្យ <b>am</b> ប្រើតែជាមួយ <b>I</b> ប៉ុណ្ណោះ។</p>
                <p class="demo__tip-forms">I <b>am</b> · You <b>are</b> · She <b>is</b></p>
              </div>

              <span class="demo__btn">Take the quiz</span>
              <span class="demo__listen"><VIcon icon="tabler-volume" size="14" />Listen to the dialogue</span>
            </div>
          </div>

          <div class="demo__float demo__float--ask">
            Where do you live?
            <small class="site-km">តើអ្នករស់នៅឯណា?</small>
          </div>
          <div class="demo__float demo__float--score">
            <span class="demo__check"><VIcon icon="tabler-check" size="16" /></span>
            <span>
              Quiz passed
              <small>9 / 10 correct</small>
            </span>
          </div>
          <div class="demo__float demo__float--reply">
            Nice to meet you.
            <small class="site-km">រីករាយដែលបានជួបអ្នក។</small>
          </div>
        </div>
      </div>
    </section>

    <!-- Choose a skill -->
    <section class="landing-section">
      <div class="site-container">
        <h2 class="landing-eyebrow">{{ $t("Choose a skill") }}</h2>
        <ul class="skills">
          <li v-for="skill in skills" :key="skill.value">
            <component
              :is="skill.count ? 'RouterLink' : 'div'"
              :to="skill.count ? lessonsRoute({ skill: skill.value }) : undefined"
              class="skills__card skill-tone"
              :class="[`skill-tone--${skill.value}`, { 'skills__card--soon': home && !skill.count }]"
            >
              <span class="skill-icon"><VIcon :icon="skill.icon" size="20" /></span>
              <span class="skills__text">
                <span class="skills__name">{{ $t(skill.title) }}</span>
                <span class="skills__sub" :class="{ 'site-km': !isKhmer }">{{ skillSubtitle(skill) }}</span>
                <span v-if="isLoading && !home" class="site-skeleton skills__skeleton" />
                <span v-else-if="skill.count" class="skills__count">
                  {{ $t("{count} lessons", { count: skill.count }, skill.count) }}
                  <VIcon icon="tabler-arrow-right" size="14" />
                </span>
                <span v-else-if="home" class="skills__count skills__count--soon">{{ $t("Coming soon") }}</span>
              </span>
            </component>
          </li>
        </ul>
      </div>
    </section>

    <!-- 2. Level path: A1 → C1 -->
    <section class="landing-section landing-section--alt">
      <div class="site-container">
        <div class="landing-head">
          <h2 class="landing-head__title">{{ $t("Learn step by step") }}</h2>
          <p class="landing-head__lead">{{ $t("New to English? Start at A1. Move up one level at a time.") }}</p>
        </div>

        <ol v-if="isLoading && !home" class="path" aria-busy="true" :aria-label="$t('Loading')">
          <li v-for="n in SKELETON_LEVELS" :key="n" class="path__step">
            <span class="path__link">
              <span class="path__dot path__dot--skeleton site-skeleton" />
              <span class="path__text path__text--skeleton">
                <span class="site-skeleton path__skeleton-line" />
                <span class="site-skeleton path__skeleton-line path__skeleton-line--short" />
              </span>
            </span>
          </li>
        </ol>
        <ol v-else-if="home?.levels?.length" class="path">
          <li v-for="level in home.levels" :key="level.id" class="path__step">
            <RouterLink :to="lessonsRoute({ level: level.code })" class="path__link">
              <span class="path__dot" :class="{ 'path__dot--open': level.lessons_count }">{{ level.code }}</span>
              <span class="path__text">
                <span class="path__name">{{ levelName(level) }}</span>
                <span class="path__count">
                  {{ level.lessons_count ? $t("{count} lessons", { count: level.lessons_count }, level.lessons_count) : $t("Coming soon") }}
                </span>
              </span>
            </RouterLink>
          </li>
        </ol>
      </div>
    </section>

    <!-- 3. Latest lessons -->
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

    <!-- 4. Test yourself: a real quiz question + sign up -->
    <section class="landing-section landing-section--alt">
      <div class="site-container test" :class="{ 'test--single': !home?.question }">
        <div class="test__text">
          <h2 class="landing-head__title">{{ $t("Test yourself") }}</h2>
          <p class="landing-head__lead">
            {{ $t("Reading is free for everyone. Sign up to take quizzes and keep your scores.") }}
          </p>
          <RouterLink :to="signUpRoute()" class="site-btn test__btn">{{ $t("Sign up free") }}</RouterLink>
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
    </section>
  </div>
</template>

<style lang="scss" scoped>
// Calm but compact: one idea per section, one blue, grey text, thin lines.

.landing-section {
  padding-block: clamp(40px, 5vw, 64px);


  &--alt {
    background: var(--brand-bg-alt);
  }
}

.landing-head {
  max-width: 600px;
  margin-block-end: clamp(24px, 3vw, 32px);

  &--row {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: space-between;
    gap: 8px 24px;
    max-width: none;
  }
}

.landing-head__title {
  font-size: clamp(26px, 3.4vw, 34px);
  font-weight: 700;
  line-height: 1.2;
  letter-spacing: -0.02em;
}

.landing-head__lead {
  margin-block-start: 8px;
  color: var(--brand-grey);
  font-size: 17px;
}

// Khmer headings: a little lighter, they look heavy in bold
.site--km {
  .landing-head__title {
    font-weight: 600;
    letter-spacing: 0;
  }
}

// ── 1. Welcome: text on the left, a lesson preview on the right ──
.landing-hero {
  position: relative;
  padding-block: clamp(32px, 6vw, 72px) clamp(40px, 6vw, 72px);
  overflow: hidden;

  // very light dot paper behind everything, fading out at the bottom
  &::before {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(var(--brand-line) 1px, transparent 1px);
    background-size: 22px 22px;
    content: "";
    mask-image: linear-gradient(to bottom, #000 40%, transparent);
    pointer-events: none;
  }
}

// hero and the next white section: don't double the gap between them
.landing-hero + .landing-section:not(.landing-section--alt) {
  padding-block-start: 0;
}

.landing-hero__inner {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
  align-items: center;
  gap: clamp(32px, 5vw, 64px);

  @media (max-width: 899px) {
    grid-template-columns: minmax(0, 1fr);
  }
}

.landing-hero__text {
  position: relative;
  z-index: 1; // above the blue circle behind the phone

  // Soft entrance, one part after the other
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
  padding: 4px 12px 4px 4px;
  border-radius: 999px;
  background: var(--brand-orange-soft);
  color: var(--brand-orange-text);
  font-size: 14px;
  font-weight: 600;
}

.landing-badge__free {
  padding: 1px 8px;
  border-radius: 999px;
  background: var(--brand-orange-text);
  color: #fff;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.landing-hero__title {
  margin-block-start: 20px !important;
  font-size: clamp(40px, 6.4vw, 68px);
  font-weight: 800;
  line-height: 1.04;
  letter-spacing: -0.04em;
}

// Khmer headline: Khmer letters are taller and the second part is long, so smaller
// with more line height — sized so the underlined part fits on one line (360 px phone up)
.landing-hero__title--km {
  font-family: "kantumruy", "inter", sans-serif;
  font-size: clamp(26px, 7.4vw, 44px);
  font-weight: 700;
  line-height: 1.4;
  letter-spacing: 0;

  // A long Khmer line may wrap on small phones (the orange line stays under it)
  .landing-hero__mark {
    white-space: normal;
  }
}

// The second part of the headline with a hand-drawn orange line under it
.landing-hero__mark {
  position: relative;
  display: inline-block;
  white-space: nowrap;

  // The line is revealed from left to right, so it works for any length
  // (the Khmer line is much longer than the English one)
  svg {
    position: absolute;
    inset-block-end: -0.08em;
    inset-inline: 0;
    width: 100%;
    height: 0.2em;
    overflow: visible;
    animation: landing-draw 0.8s ease-out 0.5s both;
  }

  path {
    fill: none;
    stroke: var(--brand-orange);
    stroke-linecap: round;
    stroke-width: 4;
    vector-effect: non-scaling-stroke;
  }
}

// The tagline in the other language, small under the headline
.landing-hero__sub {
  margin-block-start: 18px !important;
  color: var(--brand-blue);
  font-size: clamp(19px, 2.4vw, 22px);
  font-weight: 600;

  // Khmer letters look heavier: a little lighter
  &.site-km {
    font-weight: 500;
  }
}

.landing-hero__lead {
  max-width: 32rem;
  margin-block-start: 16px !important;
}

.landing-hero__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px 24px;
  margin-block-start: 28px;

  .site-btn {
    min-height: 52px;
    padding-inline: 26px;
    box-shadow: 0 6px 16px -6px rgba(42, 91, 215, 0.45);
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
  margin: 20px 0 0;
  padding: 0;
  color: var(--brand-grey);
  font-size: 14px;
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

// ── Lesson preview: a phone on wide screens, a plain card on phones ──
.demo {
  position: relative;
  display: flex;
  justify-content: center;
  padding-block: 24px;
  animation: landing-rise 0.7s ease-out 0.25s both;

  // soft blue circle behind the phone
  &::before {
    position: absolute;
    inset-block-start: 50%;
    inset-inline-start: 50%;
    width: min(560px, 120%);
    aspect-ratio: 1;
    border-radius: 50%;
    background: var(--brand-blue-soft);
    content: "";
    transform: translate(-50%, -50%);
  }
}

.demo__phone {
  position: relative;
  width: 290px;
  padding: 10px;
  border-radius: 46px;
  background: var(--brand-ink);
  box-shadow: 0 30px 60px -20px rgba(29, 29, 31, 0.35);
}

.demo__screen {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-height: 520px;
  padding: 26px 16px 18px;
  border-radius: 36px;
  background: #fff;
}

.demo__head {
  display: flex;
  justify-content: space-between;
  color: var(--brand-grey);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.demo__step {
  color: var(--brand-blue);
}

.demo__bar {
  height: 4px;
  border-radius: 4px;
  background: var(--brand-line);

  span {
    display: block;
    width: 38%;
    height: 100%;
    border-radius: inherit;
    background: var(--brand-blue);
  }
}

.demo__msg {
  display: flex;
  flex-direction: column;
  align-self: flex-start;
  max-width: 85%;
  margin-block-start: 6px;
  padding: 9px 13px;
  border-radius: 16px 16px 16px 4px;
  background: var(--brand-bg-alt);
  font-size: 14px;
  font-weight: 600;
  line-height: 1.35;

  small {
    color: var(--brand-grey);
    font-size: 12px;
    font-weight: 400;
  }

  &--me {
    align-self: flex-end;
    margin-block-start: 0;
    border-radius: 16px 16px 4px;
    background: var(--brand-blue);
    color: #fff;

    small {
      color: rgba(255, 255, 255, 0.8);
    }
  }
}

.demo__tip {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px 14px;
  border-radius: 14px;
  background: var(--brand-orange-soft);
  font-size: 13px;
  line-height: 1.5;

  p {
    margin: 0;
  }
}

.demo__tip-label {
  color: var(--brand-orange-text);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.demo__tip-forms {
  color: var(--brand-grey);
  font-size: 12px;

  b {
    color: var(--brand-ink);
  }
}

.demo__btn {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 44px;
  margin-block-start: auto;
  border-radius: 12px;
  background: var(--brand-blue);
  color: #fff;
  font-size: 14px;
  font-weight: 600;
}

.demo__listen {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  color: var(--brand-blue);
  font-size: 12px;
  font-weight: 600;
}

// Small cards floating around the phone
.demo__float {
  position: absolute;
  display: flex;
  flex-direction: column;
  padding: 10px 14px;
  border-radius: 14px;
  background: #fff;
  box-shadow: 0 10px 30px -10px rgba(29, 29, 31, 0.25);
  font-size: 14px;
  font-weight: 600;
  line-height: 1.35;
  white-space: nowrap;
  animation: landing-float 7s ease-in-out infinite;

  small {
    color: var(--brand-grey);
    font-size: 12px;
    font-weight: 400;
  }

  &--ask {
    inset-block-start: 34%;
    inset-inline-start: 0;
  }

  &--score {
    flex-direction: row;
    align-items: center;
    gap: 10px;
    inset-block-start: 1%;
    inset-inline-end: 0;
    font-size: 13px;
    animation-delay: -2s;

    span:last-child {
      display: flex;
      flex-direction: column;
    }
  }

  &--reply {
    inset-block-end: 16%;
    inset-inline-end: 0;
    // Dark text: white is too light on the brand orange
    background: var(--brand-orange);
    color: var(--brand-ink);
    animation-delay: -4s;
    animation-duration: 8s;

    small {
      color: rgba(29, 29, 31, 0.78);
    }
  }
}

.demo__check {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: #e8f6ed;
  color: var(--brand-green);
}

// Phones and tablets: no phone frame, no floating cards — just the card
@media (max-width: 899px) {
  .demo {
    padding-block: 0;

    &::before {
      width: 140%;
    }
  }

  .demo__phone {
    width: 100%;
    max-width: 440px;
    padding: 0;
    border-radius: 22px;
    background: none;
    box-shadow: 0 16px 40px -18px rgba(29, 29, 31, 0.25);
  }

  .demo__screen {
    min-height: 0;
    padding: 18px 16px;
    border: 1px solid var(--brand-line);
    border-radius: 22px;
  }

  .demo__btn {
    margin-block-start: 4px;
  }

  .demo__listen,
  .demo__float {
    display: none;
  }
}

@keyframes landing-rise {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
}

@keyframes landing-float {
  50% {
    transform: translateY(-8px);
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
  .demo,
  .demo__float {
    animation: none;
  }
}

// ── Choose a skill ──
.landing-eyebrow {
  margin-block-end: 16px !important;
  color: var(--brand-grey) !important;
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.skills {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
  margin: 0;
  padding: 0;
  list-style: none;

  @media (max-width: 899px) {
    grid-template-columns: repeat(2, minmax(0, 1fr));

    // odd one out at the end takes the full row
    li:last-child:nth-child(odd) {
      grid-column: 1 / -1;

      .skills__card {
        flex-direction: row;
        align-items: center;
      }
    }
  }
}

.skills__card {
  display: flex;
  flex-direction: column;
  gap: 12px;
  height: 100%;
  padding: 18px;
  border: 1px solid var(--brand-line);
  border-radius: var(--brand-radius);
  background: #fff;
  text-decoration: none;
  transition: border-color 0.15s, transform 0.15s, box-shadow 0.15s;

  &:is(a):hover {
    border-color: var(--skill);
    box-shadow: 0 10px 24px -16px rgba(29, 29, 31, 0.35);
    transform: translateY(-2px);
  }

  &--soon .skill-icon {
    opacity: 0.6;
  }
}

.skills__text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.skills__name {
  font-weight: 600;
  line-height: 1.3;
}

.skills__sub {
  color: var(--brand-grey);
  font-size: 13px;
}

.skills__count {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-block-start: 8px;
  color: var(--brand-blue);
  font-size: 13px;
  font-weight: 600;

  &--soon {
    color: var(--brand-grey);
    font-weight: 500;
  }
}

.skills__skeleton {
  width: 72px;
  height: 14px;
  margin-block-start: 10px;
}

// ── 2. Level path ──
.path {
  position: relative;
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  margin: 0;
  padding: 0;
  list-style: none;

  // the line that joins the steps
  &::before {
    position: absolute;
    inset-block-start: 28px;
    inset-inline: 10% 10%;
    border-block-start: 2px solid var(--brand-line);
    content: "";
  }

  @media (max-width: 767px) {
    grid-template-columns: minmax(0, 1fr);
    gap: 8px;

    &::before {
      inset-block: 28px 28px;
      inset-inline: 27px auto;
      border-block-start: 0;
      border-inline-start: 2px solid var(--brand-line);
    }
  }
}

.path__link {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 14px;
  padding: 0 8px 8px;
  text-align: center;
  text-decoration: none;

  &:hover .path__name {
    color: var(--brand-blue);
  }

  @media (max-width: 767px) {
    flex-direction: row;
    gap: 18px;
    padding: 0;
    text-align: start;
  }
}

.path__dot {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  border: 2px solid var(--brand-line);
  border-radius: 50%;
  background: #fff;
  color: var(--brand-grey);
  font-size: 17px;
  font-weight: 700;

  &--open {
    border-color: var(--brand-blue);
    background: var(--brand-blue);
    color: #fff;
  }
}

.path__text {
  display: flex;
  flex-direction: column;
}

.path__name {
  font-weight: 600;
  transition: color 0.15s;
}

// Loading placeholders (this section is grey, so they use the line colour)
.path__dot--skeleton,
.path__skeleton-line {
  border: 0;
  background: var(--brand-line);
}

.path__text--skeleton {
  align-items: center;
  gap: 6px;

  @media (max-width: 767px) {
    align-items: flex-start;
  }
}

.path__skeleton-line {
  width: 96px;
  height: 14px;

  &--short {
    width: 64px;
  }
}

.path__count {
  color: var(--brand-grey);
  font-size: 14px;
}

// ── 3. Latest lessons: a clean list ──
.latest {
  margin: 0;
  padding: 0;
  list-style: none;
  border-block-start: 1px solid var(--brand-line);
}

.latest__row {
  display: flex;
  align-items: center;
  gap: 20px;
  min-height: 68px;
  padding-block: 12px;
  border-block-end: 1px solid var(--brand-line);
  text-decoration: none;

  &:hover .latest__title {
    color: var(--brand-blue);
  }
}

.latest__level {
  flex: 0 0 44px;
  color: var(--brand-blue);
  font-weight: 700;
}

.latest__text {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-width: 0;
}

.latest__title {
  font-size: 18px;
  font-weight: 600;
  line-height: 1.35;
  transition: color 0.15s;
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

  @media (max-width: 599px) {
    display: none;
  }
}

.latest__skeleton-level {
  flex: 0 0 32px;
  height: 18px;
}

.latest__skeleton-title {
  width: min(360px, 60%);
  height: 18px;
}

.latest__arrow {
  flex: 0 0 auto;
  color: var(--brand-grey);
}

// ── 4. Test yourself ──
.test {
  display: grid;
  grid-template-columns: minmax(0, 0.85fr) minmax(0, 1fr);
  align-items: center;
  gap: clamp(32px, 5vw, 64px);

  &--single {
    grid-template-columns: minmax(0, 1fr);
    text-align: center;

    .landing-head__lead {
      max-width: 34rem;
      margin-inline: auto;
    }
  }

  @media (max-width: 899px) {
    grid-template-columns: minmax(0, 1fr);
  }
}

.test__btn {
  margin-block-start: 20px;
}

.test__card {
  padding: clamp(20px, 3vw, 28px);
  border-radius: 16px;
  background: #fff;
}

.test__from {
  color: var(--brand-grey);
  font-size: 14px;

  a {
    color: var(--brand-blue);
    font-weight: 500;
    text-decoration: none;
  }
}

.test__prompt {
  margin-block-start: 8px;
  font-size: clamp(19px, 2.2vw, 22px);
  font-weight: 600;
  line-height: 1.35;
}

.test__options {
  display: grid;
  gap: 8px;
  margin-block-start: 16px;
}

.test__option {
  min-height: 48px;
  padding: 10px 16px;
  border: 1.5px solid var(--brand-line);
  border-radius: 12px;
  background: #fff;
  color: var(--brand-ink);
  font: inherit;
  font-size: 16px;
  text-align: start;
  cursor: pointer;
  transition: border-color 0.15s, background-color 0.15s;

  &:hover {
    border-color: var(--brand-blue);
  }

  &--picked {
    border-color: var(--brand-blue);
    background: var(--brand-blue-soft);
  }
}

.test__check {
  margin-block-start: 20px;
  color: var(--brand-grey);

  a {
    color: var(--brand-blue);
    font-weight: 600;
    text-decoration: none;
  }
}
</style>
