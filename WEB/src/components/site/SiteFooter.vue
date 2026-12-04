<script setup>
import BrandLogo from "@/components/site/BrandLogo.vue";
import { APP_NAME } from "@/utils/brand";
import { useAuthStore } from "@/stores/authStore";
import { ABOUT_PERSON } from "@/constants/aboutPage";
import { aboutRoute, lessonsRoute, loginRoute, privacyRoute, signUpRoute, typingFightGuestRoute } from "@/utils/siteRoutes";

const auth = useAuthStore();
const isLoggedIn = computed(() => auth.isAuthenticated && Boolean(auth.user));

const { full: tagline } = useTagline();

const year = new Date().getFullYear();
</script>

<template>
  <footer class="site-footer">
    <div class="site-container site-footer__inner">
      <div>
        <BrandLogo :height="24" />
        <p class="site-footer__tagline">{{ tagline() }}</p>
      </div>

      <nav class="site-footer__links" :aria-label="$t('Footer')">
        <RouterLink :to="lessonsRoute()">{{ $t("Lessons") }}</RouterLink>
        <RouterLink :to="typingFightGuestRoute()">{{ $t("Typing Fight") }}</RouterLink>
        <template v-if="!isLoggedIn">
          <RouterLink :to="signUpRoute()">{{ $t("Sign up free") }}</RouterLink>
          <RouterLink :to="loginRoute()">{{ $t("Log in") }}</RouterLink>
        </template>
        <RouterLink :to="aboutRoute()">{{ $t("About") }}</RouterLink>
        <RouterLink :to="privacyRoute()">{{ $t("Privacy policy") }}</RouterLink>
      </nav>
    </div>
    <div class="site-container">
      <p class="site-footer__copy">
        © {{ year }} {{ APP_NAME }} ·
        <RouterLink :to="aboutRoute()">{{ $t("Made by {name}", { name: ABOUT_PERSON.name }) }}</RouterLink>
      </p>
    </div>
  </footer>
</template>

<style lang="scss" scoped>
.site-footer {
  border-block-start: 1px solid var(--brand-line);
  background: var(--brand-bg-alt);
  padding-block: 40px 28px;
  color: var(--brand-grey);
  font-size: 15px;
}

.site-footer__inner {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 24px;
}

.site-footer__tagline {
  margin-block-start: 10px;
}

.site-footer__links {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 28px;

  a {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    text-decoration: none;

    &:hover {
      color: var(--brand-blue);
    }
  }
}

.site-footer__copy {
  margin-block-start: 24px;
  font-size: 13px;

  a {
    color: inherit;
    text-decoration: none;

    &:hover {
      color: var(--brand-blue);
    }
  }
}
</style>
