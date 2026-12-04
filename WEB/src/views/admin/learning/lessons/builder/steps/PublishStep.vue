<script setup>
import { useI18n } from "vue-i18n";
import { builderSteps } from "@/constants/lessonBuilder";
import { useDialog } from "@/composables/useDialog";
import { api } from "@/utils/api";
import { lessonPreviewRoute } from "@/utils/lessonRoutes";
import { quizChecks } from "../quizChecks";
import { stepState } from "../stepState";

/**
 * The last step: what is ready, what still needs work (with "Fix" to open
 * that step), then Publish — the only place a lesson is published.
 * Publishing with parts not finished asks first. A listening lesson without
 * its audio, or a writing lesson without its topic, cannot be published (the API checks it too).
 * Quiz checks (builder/quizChecks.js) only warn, with "Fix" opening the Quiz step.
 * Emits "go" (a step key) and "published" (the new status).
 */
const lesson = defineModel("lesson", { type: Object, required: true });
const props = defineProps({
  counts: { type: Object, default: () => ({}) },
});
const emit = defineEmits(["go", "published"]);

const { t } = useI18n();
const { showDialog } = useDialog();

const withCounts = computed(() => ({ ...lesson.value, ...props.counts }));

// Every step before this one, with how far it is
const items = computed(() =>
  builderSteps(lesson.value.skill)
    .filter((step) => step.key !== "publish")
    .map((step) => ({ ...step, state: stepState(step.key, withCounts.value) })),
);
// Quiz checks (warnings, never block): too few questions, all one type, no explanations
const checks = ref([]);
onMounted(async () => {
  if (!items.value.some((item) => item.key === "quiz")) return;
  try {
    const quiz = (await api.get(`admin/lessons/${lesson.value.id}/quiz`, { silent: true })).data.data;
    checks.value = quizChecks(quiz?.questions ?? []);
  } catch {
    checks.value = []; // the checks are only tips
  }
});
const checkText = (check) => t(check.text, { ...check.params, type: t(check.params.type ?? "") });

// A started quiz with too few questions shows in the quiz checks (with how many), not twice
const shownInChecks = (item) => item.key === "quiz" && checks.value.some((check) => check.key === "few");

const ready = computed(() => items.value.filter((item) => item.state === "done"));
const needsWork = computed(() => items.value.filter((item) => item.state !== "done" && !item.optional && !shownInChecks(item)));
const optionalEmpty = computed(() => items.value.filter((item) => item.state !== "done" && item.optional && !shownInChecks(item)));

// What the API will not publish without
const blockers = computed(() => [
  ...(lesson.value.skill === "listening" && !lesson.value.audio_url ? [{ key: "audio", text: "Add the audio before you publish a listening lesson." }] : []),
  ...(lesson.value.skill === "writing" && !lesson.value.writing_prompt?.trim() ? [{ key: "writing", text: "Add the topic before you publish a writing lesson." }] : []),
]);

const NOTE = {
  todo: "Empty",
  part: "Started — not finished",
};

const isPublished = computed(() => lesson.value.status === "published");
const isSaving = ref(false);

const setStatus = async (status) => {
  isSaving.value = true;
  try {
    await api.patch(`admin/lessons/${lesson.value.id}/status`, { status }, { silent: true });
    lesson.value.status = status;
    emit("published", status);
  } catch (e) {
    showDialog({ title: t(e?.response?.data?.message ?? "Something went wrong. Please try again."), icon: "error", isConfirm: false, timer: 4000 });
  } finally {
    isSaving.value = false;
  }
};

const publish = async () => {
  const toFix = needsWork.value.length + checks.value.length;
  if (toFix) {
    const ok = await showDialog({
      title: t("{count} parts still need work. Publish anyway?", { count: toFix }),
      heading: t("Students will see a shorter lesson. You can finish it later; it updates at once."),
      icon: "warning",
      confirmText: t("Publish anyway"),
      cancelText: t("Go back and fix"),
    });
    if (!ok) return;
  }
  await setStatus("published");
};
</script>

<template>
  <!-- Published -->
  <div v-if="isPublished" class="text-center py-6">
    <VAvatar color="success" size="72" class="mb-4">
      <VIcon icon="tabler-check" size="40" />
    </VAvatar>
    <h3 class="text-h4 font-weight-bold mb-2">{{ t("Published!") }}</h3>
    <p class="text-body-1 text-medium-emphasis mb-6">{{ t("Students can see this lesson now.") }}</p>
    <div class="d-flex flex-wrap justify-center gap-3">
      <VBtn :to="{ name: 'admin-lessons-create' }" color="primary" prepend-icon="tabler-plus">{{ t("Make another lesson") }}</VBtn>
      <VBtn :to="lessonPreviewRoute(lesson.id)" variant="tonal" prepend-icon="tabler-eye">{{ t("See it as a student") }}</VBtn>
    </div>
    <VBtn variant="text" size="small" class="mt-4" :loading="isSaving" @click="setStatus('draft')">
      {{ t("Move back to draft") }}
    </VBtn>
  </div>

  <!-- Not published yet: the check -->
  <div v-else>
    <VAlert v-for="blocker in blockers" :key="blocker.key" type="error" variant="tonal" class="mb-4">
      <div class="d-flex align-center justify-space-between flex-wrap gap-2">
        <span>{{ t(blocker.text) }}</span>
        <VBtn size="small" variant="flat" color="error" @click="emit('go', blocker.key)">{{ t("Fix") }}</VBtn>
      </div>
    </VAlert>

    <AppLabel :title="t('Ready · {count}', { count: ready.length })" />
    <VList v-if="ready.length" density="compact" class="py-0 mb-4">
      <VListItem v-for="item in ready" :key="item.key" class="px-0">
        <template #prepend>
          <VIcon icon="tabler-circle-check-filled" color="success" class="me-3" />
        </template>
        <VListItemTitle class="font-weight-medium">{{ t(item.title) }}</VListItemTitle>
      </VListItem>
    </VList>
    <p v-else class="text-body-2 text-medium-emphasis mb-4">{{ t("Nothing is finished yet.") }}</p>

    <template v-if="needsWork.length">
      <AppLabel :title="t('Needs work · {count}', { count: needsWork.length })" />
      <VList density="compact" class="py-0 mb-4">
        <VListItem v-for="item in needsWork" :key="item.key" class="px-0">
          <template #prepend>
            <VIcon icon="tabler-alert-circle" color="warning" class="me-3" />
          </template>
          <VListItemTitle class="font-weight-medium">{{ t(item.title) }}</VListItemTitle>
          <VListItemSubtitle>{{ t(NOTE[item.state]) }} — {{ t(item.hint) }}</VListItemSubtitle>
          <template #append>
            <VBtn size="small" variant="tonal" color="primary" @click="emit('go', item.key)">{{ t("Fix") }}</VBtn>
          </template>
        </VListItem>
      </VList>
    </template>

    <template v-if="checks.length">
      <AppLabel :title="t('Quiz checks · {count}', { count: checks.length })" />
      <VList density="compact" class="py-0 mb-4">
        <VListItem v-for="check in checks" :key="check.key" class="px-0">
          <template #prepend>
            <VIcon icon="tabler-bulb" color="warning" class="me-3" />
          </template>
          <VListItemTitle class="font-weight-medium text-wrap">{{ checkText(check) }}</VListItemTitle>
          <template #append>
            <VBtn size="small" variant="tonal" color="primary" @click="emit('go', 'quiz')">{{ t("Fix") }}</VBtn>
          </template>
        </VListItem>
      </VList>
    </template>

    <template v-if="optionalEmpty.length">
      <AppLabel :title="t('Optional')" />
      <p class="text-body-2 text-medium-emphasis mb-4">
        {{ optionalEmpty.map((item) => t(item.title)).join(" · ") }} — {{ t("you can leave these empty.") }}
      </p>
    </template>

    <VDivider class="mb-4" />
    <div class="d-flex align-center justify-space-between flex-wrap gap-3">
      <span class="text-body-2 text-medium-emphasis">{{ t("It is saved as a draft until you publish it.") }}</span>
      <VBtn
        color="primary"
        size="large"
        prepend-icon="tabler-world-upload"
        :loading="isSaving"
        :disabled="blockers.length > 0"
        @click="publish"
      >
        {{ t("Publish lesson") }}
      </VBtn>
    </div>
  </div>
</template>
