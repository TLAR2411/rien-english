<script setup>
import { ABOUT_PAGE, ABOUT_PERSON } from "@/constants/aboutPage";
import { homeRoute } from "@/utils/siteRoutes";

/**
 * "About" page, public: who made Rien English. Linked from the footer.
 * The text is in constants/aboutPage.js (English + Khmer, follows the screen language).
 */
definePage({
  meta: {
    title: "About",
    layout: "public",
    public: true,
    seo: true, // Google may list this page (src/utils/seo.js)
  },
});

const { locale } = useI18n({ useScope: "global" });

const page = computed(() => ABOUT_PAGE[locale.value === "km" ? "km" : "en"]);
const person = ABOUT_PERSON;
const portfolioLabel = person.portfolio.replace(/^https?:\/\//, "").replace(/\/$/, "");
</script>

<template>
  <div class="site-section about-page">
    <div class="site-container about-page__inner">
      <RouterLink :to="homeRoute()" class="site-link about-page__back">
        <VIcon icon="tabler-arrow-left" size="18" />
        {{ $t("Home") }}
      </RouterLink>

      <header class="about-page__hero">
        <img :src="person.photo" :alt="person.name" class="about-page__photo" width="112" height="112" />
        <h1 class="site-h2">{{ page.title }}</h1>
        <p class="about-page__role">{{ person.name }} · {{ page.role }}</p>
        <p class="site-lead">{{ page.intro }}</p>
      </header>

      <section class="about-page__section">
        <h2>{{ page.sections.why }}</h2>
        <p>{{ page.why }}</p>
      </section>

      <section class="about-page__section">
        <h2>{{ page.sections.me }}</h2>
        <p>{{ page.me }}</p>
      </section>

      <section class="about-page__section">
        <h2>{{ page.sections.work }}</h2>
        <ol class="about-page__list">
          <li v-for="job in page.work" :key="job.dates">
            <span class="about-page__dates">{{ job.dates }}</span>
            <strong>{{ job.role }}</strong>
            <span class="about-page__place">{{ job.place }}</span>
            <p>{{ job.text }}</p>
          </li>
        </ol>
      </section>

      <section class="about-page__section">
        <h2>{{ page.sections.education }}</h2>
        <ol class="about-page__list">
          <li v-for="school in page.education" :key="school.dates">
            <span class="about-page__dates">{{ school.dates }}</span>
            <strong>{{ school.title }}</strong>
            <span class="about-page__place">{{ school.place }}</span>
          </li>
        </ol>
      </section>

      <section class="about-page__section">
        <h2>{{ page.sections.skills }}</h2>
        <div class="about-page__skills">
          <span v-for="skill in person.skills" :key="skill" class="site-tag">{{ skill }}</span>
        </div>
      </section>

      <section class="about-page__section">
        <h2>{{ page.sections.contact }}</h2>
        <dl class="about-page__contact">
          <dt>{{ page.email }}</dt>
          <dd>
            <a :href="`mailto:${person.email}`" class="site-link">{{ person.email }}</a>
          </dd>
          <dt>{{ page.portfolio }}</dt>
          <dd>
            <a :href="person.portfolio" class="site-link" target="_blank" rel="noopener">{{ portfolioLabel }}</a>
          </dd>
        </dl>
      </section>
    </div>
  </div>
</template>

<style lang="scss" scoped>
.about-page {
  padding-block-start: clamp(20px, 4vw, 40px);
}

.about-page__inner {
  max-width: 720px;
}

.about-page__back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-block-end: 24px;
}

.about-page__photo {
  display: block;
  width: 112px;
  height: 112px;
  margin-block-end: 20px;
  border-radius: 50%;
  object-fit: cover;
  object-position: center top;
  background: var(--brand-bg-alt);
}

.about-page__role {
  margin: 8px 0 0;
  color: var(--brand-grey);
  font-weight: 500;
}

.about-page__section {
  margin-block-start: 40px;

  h2 {
    margin: 0 0 12px;
    font-size: 22px;
    font-weight: 700;
  }

  p {
    margin: 0;
    line-height: 1.75;
  }
}

.about-page__list {
  display: grid;
  gap: 20px;
  margin: 0;
  padding: 0;
  list-style: none;

  li {
    display: grid;
    gap: 2px;
    padding-inline-start: 16px;
    border-inline-start: 2px solid var(--brand-line);
  }

  p {
    margin-block-start: 4px;
  }
}

.about-page__dates,
.about-page__place {
  color: var(--brand-grey);
  font-size: 15px;
}

.about-page__skills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.about-page__contact {
  display: grid;
  grid-template-columns: auto 1fr;
  align-items: center;
  gap: 0 20px;
  margin: 0;

  dt {
    color: var(--brand-grey);
  }

  dd {
    margin: 0;
    min-width: 0;
    overflow-wrap: anywhere;
  }
}
</style>
