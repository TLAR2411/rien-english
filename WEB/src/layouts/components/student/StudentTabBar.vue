<script setup>
import { useStudentTabs } from "@/navigation/student/tabs";

/** Bottom bar of the student system on a phone: Home · Learn · Practice · Progress · Me. */
const tabs = useStudentTabs();
</script>

<template>
  <nav class="student-tabbar" :aria-label="$t('Main menu')">
    <RouterLink
      v-for="tab in tabs"
      :key="tab.key"
      :to="tab.to"
      class="student-tabbar__tab"
      :class="{ 'is-active': tab.active }"
      :aria-current="tab.active ? 'page' : undefined"
    >
      <VIcon :icon="tab.icon" size="24" />
      <span>{{ $t(tab.title) }}</span>
    </RouterLink>
  </nav>
</template>

<style lang="scss" scoped>
.student-tabbar {
  position: fixed;
  z-index: 10;
  inset-inline: 0;
  inset-block-end: 0;
  display: none;
  height: calc(var(--student-tabbar-height) + env(safe-area-inset-bottom));
  padding: 4px 8px env(safe-area-inset-bottom);
  border-block-start: 1px solid var(--brand-line);
  background: rgba(255, 255, 255, 0.96);
  backdrop-filter: saturate(180%) blur(14px);

  @media (max-width: 767px) {
    display: flex;
  }
}

.student-tabbar__tab {
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  min-height: 52px;
  color: var(--brand-grey) !important;
  font-size: 12px;
  font-weight: 500;
  line-height: 1.3;
  text-decoration: none;

  &.is-active {
    color: var(--brand-blue) !important;
    font-weight: 600;
  }
}
</style>
