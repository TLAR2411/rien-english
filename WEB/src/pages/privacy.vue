<script setup>
import { PRIVACY_POLICY, PRIVACY_UPDATED } from "@/constants/privacyPolicy";
import { formatLearningDate } from "@/utils/learningDate";
import { homeRoute } from "@/utils/siteRoutes";

/**
 * Privacy policy (T42), public. The text is in constants/privacyPolicy.js
 * (English + Khmer, follows the screen language). The contact email is
 * VITE_CONTACT_EMAIL in WEB/.env (no email → the contact line is hidden).
 */
definePage({
  meta: {
    title: "Privacy policy",
    layout: "public",
    public: true,
    seo: true, // Google may list this page (src/utils/seo.js)
  },
});

const { locale } = useI18n({ useScope: "global" });

const policy = computed(() => PRIVACY_POLICY[locale.value === "km" ? "km" : "en"]);
const email = import.meta.env.VITE_CONTACT_EMAIL || "";
// "Write to us: {email}" → the text before / after the email link
const contact = computed(() => policy.value.contact.split("{email}"));
const updated = computed(() =>
  policy.value.updated.replace("{date}", formatLearningDate(PRIVACY_UPDATED, locale.value)),
);
</script>

<template>
  <div class="site-section privacy-page">
    <div class="site-container privacy-page__inner">
      <RouterLink :to="homeRoute()" class="site-link privacy-page__back">
        <VIcon icon="tabler-arrow-left" size="18" />
        {{ $t("Home") }}
      </RouterLink>

      <h1 class="site-h2">{{ policy.title }}</h1>
      <p class="site-lead">{{ policy.intro }}</p>

      <section v-for="section in policy.sections" :key="section.title" class="privacy-page__section">
        <h2>{{ section.title }}</h2>
        <p v-for="text in section.paragraphs ?? []" :key="text">{{ text }}</p>
        <ul v-if="section.items">
          <li v-for="item in section.items" :key="item">{{ item }}</li>
        </ul>
      </section>

      <footer class="privacy-page__footer">
        <p v-if="email">
          {{ contact[0] }}<a :href="`mailto:${email}`" class="site-link">{{ email }}</a>{{ contact[1] }}
        </p>
        <p>{{ updated }}</p>
      </footer>
    </div>
  </div>
</template>

<style lang="scss" scoped>
.privacy-page {
  padding-block-start: clamp(20px, 4vw, 40px);
}

.privacy-page__inner {
  max-width: 720px;
}

.privacy-page__back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-block-end: 24px;
}

.privacy-page__section {
  margin-block-start: 36px;

  h2 {
    margin: 0 0 12px;
    font-size: 22px;
    font-weight: 700;
  }

  p,
  li {
    line-height: 1.75;
  }

  p {
    margin: 0 0 12px;
  }

  ul {
    display: grid;
    gap: 8px;
    margin: 0;
    padding-inline-start: 22px;
  }
}

.privacy-page__footer {
  margin-block-start: 40px;
  padding-block-start: 20px;
  border-block-start: 1px solid var(--brand-line);
  color: var(--brand-grey);

  p {
    margin: 0 0 8px;
  }
}
</style>
