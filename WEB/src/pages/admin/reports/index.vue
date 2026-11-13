<script setup>
import { useI18n } from "vue-i18n";
import ReportList from "@/views/admin/learning/reports/ReportList.vue";

definePage({
  meta: {
    title: "Reports",
    layout: "default",
    subject: "Auth",
    requiresAuth: true,
    permissions: "view-reports",
    layoutWrapperClasses: "layout-content-height-fixed",
  },
});

// Mistakes students and visitors found: Open (oldest first) · Fixed · Ignored · All. The open tab is kept in ?tab=.
const { t } = useI18n();
const route = useRoute();
const router = useRouter();

const tabs = [
  { value: "open", title: "To check", icon: "tabler-flag" },
  { value: "fixed", title: "Fixed", icon: "tabler-circle-check" },
  { value: "ignored", title: "Ignored", icon: "tabler-circle-minus" },
  { value: "all", title: "All", icon: "tabler-list" },
];

const tab = computed({
  get: () => route.query.tab || "open",
  set: (value) => router.replace({ query: { ...route.query, tab: value === "open" ? undefined : value } }),
});
</script>

<template>
  <!-- One frame: full-width tabs on top, the list below fills the rest of the screen -->
  <VCard flat border class="reports-page">
    <VTabs v-model="tab" grow stacked class="v-tabs--fixed flex-0-0">
      <VTab v-for="item in tabs" :key="item.value" :value="item.value">
        <VIcon :icon="item.icon" class="mb-2" />
        <span>{{ t(item.title) }}</span>
      </VTab>
    </VTabs>
    <VDivider />

    <div class="reports-page__body">
      <ReportList :key="tab" :status="tab === 'all' ? null : tab" />
    </div>
  </VCard>
</template>

<style scoped>
.reports-page {
  display: flex;
  flex-direction: column;
  height: calc(100dvh - 85px);
}

.reports-page__body {
  flex: 1;
  min-height: 0;
}

.reports-page__body :deep(.list-tab-height) {
  height: 100%;
}
</style>
