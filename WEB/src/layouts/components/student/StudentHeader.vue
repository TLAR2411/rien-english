<script setup>
import I18n from "@core/components/I18n.vue";
import { themeConfig } from "@themeConfig";
import BrandLogo from "@/components/site/BrandLogo.vue";
import { APP_NAME } from "@/utils/brand";
import { useStudentTabs } from "@/navigation/student/tabs";
import { studentDashboardRoute } from "@/utils/studentRoutes";

/**
 * Top bar of the student system: logo, the 5 tabs (computer only — phones
 * use the bottom bar), language. In a lesson or quiz (`focus`) only the logo
 * and the language show.
 */
defineProps({
  focus: { type: Boolean, default: false },
});

const tabs = useStudentTabs();
</script>

<template>
  <header class="student-header">
    <div class="site-container student-header__bar">
      <RouterLink
        :to="studentDashboardRoute()"
        class="student-header__logo"
        :aria-label="`${APP_NAME} — home`"
      >
        <!-- data-nav-logo: where the logo lands after login (utils/flyLogoToNav.js) -->
        <BrandLogo :height="26" data-nav-logo />
      </RouterLink>

      <nav v-if="!focus" class="student-header__tabs" :aria-label="$t('Main menu')">
        <RouterLink
          v-for="tab in tabs"
          :key="tab.key"
          :to="tab.to"
          class="student-header__tab"
          :class="{ 'is-active': tab.active }"
          :aria-current="tab.active ? 'page' : undefined"
        >
          <VIcon :icon="tab.icon" size="20" />
          {{ $t(tab.title) }}
        </RouterLink>
      </nav>

      <div class="student-header__end">
        <I18n :languages="themeConfig.app.i18n.langConfig" />
      </div>
    </div>
  </header>
</template>

<style lang="scss" scoped>
.student-header {
  position: sticky;
  z-index: 10;
  inset-block-start: 0;
  border-block-end: 1px solid var(--brand-line);
  background: rgba(255, 255, 255, 0.92);
  backdrop-filter: saturate(180%) blur(14px);
}

.student-header__bar {
  display: flex;
  align-items: center;
  gap: 24px;
  height: var(--brand-header-height);
}

.student-header__logo {
  display: inline-flex;
  padding-block: 6px;
  color: var(--brand-blue) !important;
}

.student-header__tabs {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-inline: auto;
}

.student-header__tab {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 44px;
  padding: 0 16px;
  border-radius: 999px;
  color: var(--brand-grey) !important;
  font-size: 15px;
  font-weight: 500;
  text-decoration: none;
  transition: background-color 0.15s, color 0.15s;

  &:hover {
    color: var(--brand-ink) !important;
  }

  &.is-active {
    background: var(--brand-blue-soft);
    color: var(--brand-blue) !important;
    font-weight: 600;
  }
}

.student-header__end {
  display: flex;
  align-items: center;
  margin-inline-start: auto;
}

// The tabs sit in the middle: the language menu does not push them
.student-header__tabs + .student-header__end {
  margin-inline-start: 0;
}

@media (max-width: 767px) {
  .student-header__tabs {
    display: none;
  }

  .student-header__tabs + .student-header__end {
    margin-inline-start: auto;
  }
}
</style>
