<script setup>
import { useI18n } from "vue-i18n";
import RichTextEditor from "@/components/learning/RichTextEditor.vue";

/** Writing lesson: a model answer on the topic (students see it after sending theirs). */
const lesson = defineModel("lesson", { type: Object, required: true });
const { t } = useI18n();
</script>

<template>
  <div>
    <p v-if="lesson.writing_prompt" class="text-body-2 mb-3">
      <span class="text-medium-emphasis">{{ t("Your topic") }}:</span> {{ lesson.writing_prompt }}
    </p>
    <RichTextEditor
      v-model="lesson.sample_answer"
      :placeholder="t('A model answer. Students see it right after they send their own writing.')"
    />
  </div>
</template>
