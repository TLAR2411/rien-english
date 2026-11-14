<script setup>
import { useI18n } from "vue-i18n";
import { api } from "@/utils/api";

/**
 * Last step: publish the lesson (or move it back to draft).
 * Uses the quick status switch of the API, which checks the publish rules
 * (a listening lesson needs its audio, a writing lesson its topic).
 */
const lesson = defineModel("lesson", { type: Object, required: true });
const emit = defineEmits(["published"]);
const { t } = useI18n();

const isSaving = ref(false);
const setStatus = async (status) => {
  isSaving.value = true;
  try {
    await api.patch(`admin/lessons/${lesson.value.id}/status`, { status });
    lesson.value.status = status;
    emit("published", status);
  } catch {
    // shown by utils/api.js
  } finally {
    isSaving.value = false;
  }
};
</script>

<template>
  <div class="d-flex flex-column align-start gap-4">
    <p class="text-body-1 mb-0">
      {{ lesson.status === "published" ? t("Students can see this lesson now.") : t("This lesson is a draft. Students can't see it yet.") }}
    </p>
    <VBtn
      v-if="lesson.status !== 'published'"
      color="primary"
      prepend-icon="tabler-world-upload"
      :loading="isSaving"
      @click="setStatus('published')"
    >
      {{ t("Publish lesson") }}
    </VBtn>
    <VBtn v-else variant="tonal" prepend-icon="tabler-eye-off" :loading="isSaving" @click="setStatus('draft')">
      {{ t("Move to draft") }}
    </VBtn>
  </div>
</template>
