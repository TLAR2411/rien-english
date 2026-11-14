<script setup>
import { useI18n } from "vue-i18n";
import RichTextEditor from "@/components/learning/RichTextEditor.vue";
import { LESSON_GUIDES } from "@/constants/lessonTemplates";
import { uploadImage } from "@/services/uploads";

/**
 * The lesson text: English and Khmer side by side.
 * An empty lesson can start from the skill's template.
 */
const lesson = defineModel("lesson", { type: Object, required: true });
const { t } = useI18n();

const guide = computed(() => LESSON_GUIDES[lesson.value.skill] ?? null);
const insertTemplate = () => {
  if (!lesson.value.content) lesson.value.content = guide.value.en;
  if (!lesson.value.content_km) lesson.value.content_km = guide.value.km;
};
</script>

<template>
  <div>
    <div v-if="guide && !lesson.content" class="mb-4">
      <VBtn variant="tonal" size="small" prepend-icon="tabler-template" @click="insertTemplate">
        {{ t(guide.insert) }}
      </VBtn>
    </div>
    <VRow>
      <VCol cols="12" lg="6">
        <p class="text-body-2 font-weight-medium mb-2">{{ t("English") }}</p>
        <RichTextEditor v-model="lesson.content" :upload-image="uploadImage" :placeholder="t('Write the lesson in simple English…')" />
      </VCol>
      <VCol cols="12" lg="6">
        <p class="text-body-2 font-weight-medium mb-2">{{ t("Khmer") }}</p>
        <RichTextEditor v-model="lesson.content_km" :upload-image="uploadImage" :placeholder="t('Khmer explanation…')" />
      </VCol>
    </VRow>
  </div>
</template>
