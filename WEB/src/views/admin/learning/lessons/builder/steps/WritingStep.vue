<script setup>
import { useI18n } from "vue-i18n";

/**
 * Writing lesson — the task students do: the topic (needed to publish),
 * the word target, and a checklist they tick before sending.
 */
const lesson = defineModel("lesson", { type: Object, required: true });
const { t } = useI18n();

const CHECKLIST_MAX = 10; // API/config/learning.php → writing.checklist_max

if (!Array.isArray(lesson.value.checklist)) lesson.value.checklist = [];
const addItem = () => lesson.value.checklist.push("");
const removeItem = (index) => lesson.value.checklist.splice(index, 1);

const maxWordsRule = (value) =>
  !value || !lesson.value.min_words || Number(value) >= Number(lesson.value.min_words) || t("Must be at least the minimum");
</script>

<template>
  <VRow>
    <AppLabel title="Your topic" />
    <VCol cols="12">
      <AppTextarea
        v-model="lesson.writing_prompt"
        rows="2"
        auto-grow
        counter="1000"
        maxlength="1000"
        :placeholder="t('Write a paragraph about your favourite food. Say what it is and give three reasons.')"
        :hint="t('Students see this in a box right above where they write.')"
        persistent-hint
      />
    </VCol>

    <AppLabel title="Word target" />
    <VCol cols="6" md="3">
      <AppTextField v-model="lesson.min_words" label="Minimum words" type="number" min="1" placeholder="50" />
    </VCol>
    <VCol cols="6" md="3">
      <AppTextField
        v-model="lesson.max_words"
        label="Maximum words"
        type="number"
        min="1"
        placeholder="100"
        :rules="[maxWordsRule]"
      />
    </VCol>

    <AppLabel title="Checklist" />
    <VCol cols="12">
      <p class="text-body-2 text-medium-emphasis mb-2">
        {{ t("Checklist — students tick these before they send their writing.") }}
      </p>
      <div v-for="(item, index) in lesson.checklist" :key="index" class="d-flex align-center gap-2 mb-2">
        <VIcon icon="tabler-square-check" color="disabled" size="20" />
        <AppTextField
          v-model="lesson.checklist[index]"
          :placeholder="t('Use the Present Simple: he works, she likes.')"
          class="flex-grow-1"
          @keydown.enter.prevent="addItem"
        />
        <VBtn icon variant="text" size="small" color="error" :aria-label="t('Remove')" @click="removeItem(index)">
          <VIcon icon="tabler-x" size="18" />
        </VBtn>
      </div>
      <VBtn v-if="lesson.checklist.length < CHECKLIST_MAX" variant="text" size="small" prepend-icon="tabler-plus" @click="addItem">
        {{ t("Add checklist item") }}
      </VBtn>
    </VCol>
  </VRow>
</template>
