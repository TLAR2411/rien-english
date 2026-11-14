<script setup>
import { useI18n } from "vue-i18n";
import RichTextEditor from "@/components/learning/RichTextEditor.vue";
import { uploadImage } from "@/services/uploads";
import { joinSections, makeSection, sectionHeadings, splitSections } from "@/utils/lessonSections";

/**
 * One language of the lesson text as section boxes: each box has a heading
 * and its text; boxes can move up / down or be removed. "Add a section" offers
 * the template's sections that are not there yet (with their starting text),
 * or an empty one. v-model = the whole text (HTML, <h2> per section).
 *
 * `template`: the skill template's text in this language (constants/lessonTemplates.js).
 * `hints`:   { "form": "Table: positive / negative / …" } — shown under a box's heading.
 */
const props = defineProps({
  label: { type: String, required: true },
  template: { type: String, default: "" },
  hints: { type: Object, default: () => ({}) },
  placeholder: { type: String, default: "" },
});
const html = defineModel({ type: String, default: "" });
const { t } = useI18n();

const sections = ref(splitSections(html.value));
// Typing in a box writes the whole text back (the builder then saves it).
// Only a real change is written: just opening a lesson never changes its text.
let lastJoined = joinSections(sections.value);
watch(
  sections,
  (list) => {
    const joined = joinSections(list);
    if (joined === lastJoined) return;
    lastJoined = joined;
    html.value = joined;
  },
  { deep: true },
);

const templateSections = computed(() => splitSections(props.template).filter((section) => section.heading));
const missing = computed(() => {
  const have = sectionHeadings(sections.value);
  return templateSections.value.filter((section) => !have.includes(section.heading.toLowerCase()));
});

const add = (section = null) => sections.value.push(makeSection(section?.heading ?? "", section?.body ?? ""));
const remove = (index) => sections.value.splice(index, 1);
const move = (index, by) => {
  const list = sections.value;
  const [item] = list.splice(index, 1);
  list.splice(index + by, 0, item);
};
const hintFor = (heading) => props.hints[heading.trim().toLowerCase()] ?? null;
</script>

<template>
  <div class="sections">
    <p class="text-body-1 font-weight-bold mb-3">{{ t(label) }}</p>

    <div v-for="(section, index) in sections" :key="section.key" class="section-box">
      <div class="section-box__head">
        <input
          v-model="section.heading"
          :placeholder="index === 0 ? t('Heading (empty = text at the top)') : t('Heading')"
          class="section-box__heading"
          :aria-label="t('Heading')"
        />
        <div class="section-box__tools">
          <VBtn icon variant="text" size="small" :disabled="index === 0" :aria-label="t('Move up')" @click="move(index, -1)">
            <VIcon icon="tabler-arrow-up" size="18" />
          </VBtn>
          <VBtn
            icon
            variant="text"
            size="small"
            :disabled="index === sections.length - 1"
            :aria-label="t('Move down')"
            @click="move(index, 1)"
          >
            <VIcon icon="tabler-arrow-down" size="18" />
          </VBtn>
          <VBtn icon variant="text" size="small" color="error" :aria-label="t('Remove section')" @click="remove(index)">
            <VIcon icon="tabler-trash" size="18" />
          </VBtn>
        </div>
      </div>
      <p v-if="hintFor(section.heading)" class="text-caption text-medium-emphasis mb-2">{{ t(hintFor(section.heading)) }}</p>
      <RichTextEditor v-model="section.body" :upload-image="uploadImage" :placeholder="t(placeholder)" min-height="140px" />
    </div>

    <p v-if="!sections.length" class="text-body-2 text-medium-emphasis mb-3">{{ t("No text yet. Add the first section.") }}</p>

    <div class="sections__add">
      <span class="text-body-2 text-medium-emphasis">{{ t("Add a section") }}:</span>
      <VChip
        v-for="section in missing"
        :key="section.heading"
        size="small"
        color="primary"
        variant="tonal"
        prepend-icon="tabler-plus"
        @click="add(section)"
      >
        {{ section.heading }}
      </VChip>
      <VChip size="small" variant="outlined" prepend-icon="tabler-plus" @click="add()">{{ t("Empty section") }}</VChip>
    </div>
  </div>
</template>

<style lang="scss" scoped>
.section-box {
  margin-block-end: 24px;
}

.section-box__head {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-block-end: 4px;
}

// The heading reads like the lesson's heading; a line shows under it when typing
.section-box__heading {
  flex: 1 1 auto;
  min-width: 0;
  padding: 4px 2px;
  border: 0;
  border-block-end: 2px solid transparent;
  background: none;
  color: rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity));
  font: inherit;
  font-size: 18px;
  font-weight: 600;
  outline: none;

  &::placeholder {
    color: rgba(var(--v-theme-on-surface), var(--v-disabled-opacity));
    font-weight: 500;
  }

  &:hover {
    border-block-end-color: rgba(var(--v-border-color), var(--v-border-opacity));
  }

  &:focus {
    border-block-end-color: rgb(var(--v-theme-primary));
  }
}

// Move / remove: quiet until the section is pointed at or used
.section-box__tools {
  display: flex;
  flex: 0 0 auto;
  opacity: 0.45;
  transition: opacity 0.15s;
}

.section-box:hover .section-box__tools,
.section-box:focus-within .section-box__tools {
  opacity: 1;
}

.sections__add {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
</style>
