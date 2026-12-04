<script setup>
import { useI18n } from "vue-i18n";
import { REPORTS_URL, setReportStatus } from "@/services/learningAdmin";
import { REPORT_REASONS, REPORT_STATUSES, findOption } from "@/constants/learning";
import { formatLearningDate } from "@/utils/learningDate";
import hasPermission from "@/utils/hasPermission";

// Mistake reports of one status ("open" / "fixed" / "ignored", null = all).
// Row buttons: open the lesson (or its quiz) to fix it, mark fixed / ignore, or open again.
const props = defineProps({
  status: { type: String, default: null },
});

const { t, locale } = useI18n();
const router = useRouter();
const table = ref();
const isLoading = ref(false);
const savingId = ref(null);
const filter = ref({ search: null, status: props.status });
watch(
  () => props.status,
  (status) => (filter.value = { ...filter.value, status }),
);

const canHandle = hasPermission("handle-reports");

const headers = computed(() => [
  { title: t("Lesson / question"), key: "lesson", visible: true },
  { title: t("What is wrong"), key: "reason", visible: true },
  { title: t("Message"), key: "message", visible: true },
  { title: t("Sent by"), key: "reporter", visible: true },
  { title: t("Sent"), key: "created_at", visible: true },
  { title: t("Status"), key: "status", visible: true },
  { title: t("Action"), key: "actions", align: "center", visible: true },
]);

const reasonTitle = (value) => t(findOption(REPORT_REASONS, value)?.title ?? value);
const statusOf = (value) => findOption(REPORT_STATUSES, value);
const date = (value) => formatLearningDate(value, locale.value);
const personName = (person) => person?.name_en || person?.name_kh;

// A question report opens the lesson's Quiz step, a lesson report its Lesson text step
const openLesson = (report) =>
  router.push({
    name: "admin-lessons-id",
    params: { id: report.lesson.id },
    query: report.question ? { step: "quiz" } : { step: "text" },
  });

const changeStatus = async (report, status) => {
  savingId.value = report.id;
  try {
    await setReportStatus(report.id, status);
    table.value?.reload();
  } finally {
    savingId.value = null;
  }
};
</script>

<template>
  <AppCardTable
    ref="table"
    v-model:loading="isLoading"
    v-model:filters="filter"
    title="Reports"
    border=""
    is-full-height-tab
    title-icon="tabler-flag"
    :api-url="REPORTS_URL"
    :headers="headers"
    save-header-name="header-mistake-reports"
    enable-mobile-card
    is-filter
    :is-back="false"
    :is-more-action="false"
  >
    <template #filter>
      <VRow class="justify-end">
        <VCol cols="12" sm="8" lg="4">
          <VTextField
            v-model="filter.search"
            :label="t('Search lesson, question or message')"
            prepend-inner-icon="tabler-search"
            clearable
            hide-details
            clear-icon="tabler-x"
          />
        </VCol>
      </VRow>
    </template>

    <template #item.lesson="{ item }">
      <div class="py-2 report-target">
        <div class="font-weight-medium">
          <span v-if="item.lesson?.level" class="text-primary">{{ item.lesson.level }} · </span>
          {{ item.lesson?.title_en }}
        </div>
        <div v-if="item.question" class="text-body-2 text-medium-emphasis">
          <VIcon icon="tabler-help-circle" size="14" class="me-1" />{{ item.question.prompt }}
        </div>
        <div v-else class="text-body-2 text-medium-emphasis">{{ t("The lesson") }}</div>
      </div>
    </template>
    <template #item.reason="{ item }">
      <span class="text-no-wrap">{{ reasonTitle(item.reason) }}</span>
    </template>
    <template #item.message="{ item }">
      <span v-if="item.message" class="report-message">{{ item.message }}</span>
      <span v-else class="text-disabled">—</span>
    </template>
    <template #item.reporter="{ item }">
      <div v-if="item.reporter" class="py-2">
        <div class="text-no-wrap">{{ personName(item.reporter) }}</div>
        <div class="text-body-2 text-medium-emphasis">{{ item.reporter.email }}</div>
      </div>
      <span v-else class="text-medium-emphasis">{{ t("Visitor") }}</span>
    </template>
    <template #item.created_at="{ item }">
      <span class="text-no-wrap">{{ date(item.created_at) }}</span>
    </template>
    <template #item.status="{ item }">
      <VChip size="small" variant="tonal" :color="statusOf(item.status)?.color" class="font-weight-medium">
        <VIcon :icon="statusOf(item.status)?.icon" size="16" start />
        {{ t(statusOf(item.status)?.title ?? item.status) }}
      </VChip>
      <div v-if="item.handler" class="text-caption text-medium-emphasis mt-1 text-no-wrap">
        {{ personName(item.handler) }} · {{ date(item.handled_at) }}
      </div>
    </template>

    <template #actions-prepend="{ item }">
      <VBtn icon variant="text" size="small" color="primary" :aria-label="t('Open the lesson')" @click="openLesson(item)">
        <VIcon icon="tabler-pencil" />
        <VTooltip activator="parent" location="top" open-delay="500">{{ t("Open the lesson") }}</VTooltip>
      </VBtn>
      <template v-if="canHandle">
        <template v-if="item.status === 'open'">
          <VBtn
            icon
            variant="text"
            size="small"
            color="success"
            :loading="savingId === item.id"
            :aria-label="t('Mark as fixed')"
            @click="changeStatus(item, 'fixed')"
          >
            <VIcon icon="tabler-check" />
            <VTooltip activator="parent" location="top" open-delay="500">{{ t("Mark as fixed") }}</VTooltip>
          </VBtn>
          <VBtn
            icon
            variant="text"
            size="small"
            color="secondary"
            :disabled="savingId === item.id"
            :aria-label="t('Ignore (not a mistake)')"
            @click="changeStatus(item, 'ignored')"
          >
            <VIcon icon="tabler-circle-minus" />
            <VTooltip activator="parent" location="top" open-delay="500">{{ t("Ignore (not a mistake)") }}</VTooltip>
          </VBtn>
        </template>
        <VBtn
          v-else
          icon
          variant="text"
          size="small"
          color="warning"
          :loading="savingId === item.id"
          :aria-label="t('Open again')"
          @click="changeStatus(item, 'open')"
        >
          <VIcon icon="tabler-arrow-back-up" />
          <VTooltip activator="parent" location="top" open-delay="500">{{ t("Open again") }}</VTooltip>
        </VBtn>
      </template>
    </template>
  </AppCardTable>
</template>

<style scoped>
.report-target {
  max-width: 320px;
}

.report-message {
  display: -webkit-box;
  max-width: 320px;
  overflow: hidden;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
  white-space: pre-line;
}
</style>
