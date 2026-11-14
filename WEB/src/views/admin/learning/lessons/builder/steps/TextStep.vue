<script setup>
import { useI18n } from "vue-i18n";
import { LESSON_GUIDES } from "@/constants/lessonTemplates";
import { useDialog } from "@/composables/useDialog";
import SectionEditor from "../SectionEditor.vue";

/**
 * The lesson text as section boxes. "Khmer explanation" switch:
 *   on  → English and Khmer side by side;
 *   off → English only (full width) and the Khmer text is removed, so students
 *         don't see it. Real Khmer text is only removed after asking.
 * "Add a section" offers the skill template's sections (Explanation, Form, …)
 * with their starting text. Each language is still saved as one text.
 */
const lesson = defineModel("lesson", { type: Object, required: true });
const { t } = useI18n();
const { showDialog } = useDialog();

const guide = computed(() => LESSON_GUIDES[lesson.value.skill] ?? null);
// What each template section is for, by its English heading (e.g. "form" → "Table: …")
const hints = computed(() =>
  Object.fromEntries(
    (guide.value?.sections ?? []).filter((section) => section.heading).map((section) => [section.heading.toLowerCase(), section.hint]),
  ),
);

const plain = (html) => String(html ?? "").replace(/<[^>]+>/g, " ").replace(/\s+/g, " ").trim();

const withKhmer = ref(Boolean(plain(lesson.value.content_km)));

const setKhmer = async (on) => {
  if (on) return (withKhmer.value = true);

  // Only the template's starting text (or nothing): remove without asking
  const km = plain(lesson.value.content_km);
  if (km && km !== plain(guide.value?.km)) {
    const ok = await showDialog({
      title: t("Remove the Khmer explanation?"),
      heading: t("Students will see this lesson in English only."),
      icon: "warning",
      confirmColor: "error",
      confirmText: t("Remove"),
      cancelText: t("Keep it"),
    });
    if (!ok) return;
  }
  lesson.value.content_km = null;
  withKhmer.value = false;
};
</script>

<template>
  <div>
    <div class="text-step__switch">
      <VSwitch
        :model-value="withKhmer"
        color="primary"
        hide-details
        density="compact"
        inset
        :label="t('Khmer explanation')"
        @update:model-value="setKhmer"
      />
      <span class="text-body-2 text-medium-emphasis">
        {{ withKhmer ? t("English and Khmer side by side.") : t("This lesson is in English only.") }}
      </span>
    </div>

    <VRow>
      <VCol cols="12" :lg="withKhmer ? 6 : 12">
        <SectionEditor
          v-model="lesson.content"
          label="English"
          :template="guide?.en ?? ''"
          :hints="hints"
          placeholder="Write in simple English…"
        />
      </VCol>
      <VCol v-if="withKhmer" cols="12" lg="6">
        <SectionEditor
          v-model="lesson.content_km"
          label="Khmer · ខ្មែរ"
          :template="guide?.km ?? ''"
          placeholder="ពន្យល់ជាភាសាខ្មែរ…"
        />
      </VCol>
    </VRow>
  </div>
</template>

<style lang="scss" scoped>
.text-step__switch {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 16px;
  margin-block-end: 16px;
  padding: 8px 14px;
  border-radius: 8px;
  background: rgba(var(--v-theme-on-surface), 0.04);
}
</style>
