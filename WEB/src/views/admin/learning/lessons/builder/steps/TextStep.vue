<script setup>
import { LESSON_GUIDES } from "@/constants/lessonTemplates";
import SectionEditor from "../SectionEditor.vue";

/**
 * The lesson text as section boxes, English and Khmer side by side.
 * "Add a section" offers the skill template's sections (Explanation, Form, …)
 * with their starting text. Each language is still saved as one text.
 */
const lesson = defineModel("lesson", { type: Object, required: true });

const guide = computed(() => LESSON_GUIDES[lesson.value.skill] ?? null);
// What each template section is for, by its English heading (e.g. "form" → "Table: …")
const hints = computed(() =>
  Object.fromEntries(
    (guide.value?.sections ?? []).filter((section) => section.heading).map((section) => [section.heading.toLowerCase(), section.hint]),
  ),
);
</script>

<template>
  <VRow>
    <VCol cols="12" lg="6">
      <SectionEditor
        v-model="lesson.content"
        label="English"
        :template="guide?.en ?? ''"
        :hints="hints"
        placeholder="Write in simple English…"
      />
    </VCol>
    <VCol cols="12" lg="6">
      <SectionEditor
        v-model="lesson.content_km"
        label="Khmer · ខ្មែរ"
        :template="guide?.km ?? ''"
        placeholder="ពន្យល់ជាភាសាខ្មែរ…"
      />
    </VCol>
  </VRow>
</template>
