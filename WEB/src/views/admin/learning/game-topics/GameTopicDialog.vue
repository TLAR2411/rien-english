<script setup>
import AppDialog from "@/components/AppDialog.vue";
import { requiredValidator } from "@/@core/utils/validators";
import { GAME_TOPIC_ICONS, parseTopicWords, topicWordsToText } from "@/constants/games";

/**
 * Add / edit a Typing Fight topic (T84): names, icon, on/off, and its words —
 * one per line "apple = ផ្លែប៉ោម" (paste many at once). The list saves it (emits "save").
 * The server checks every word again (a–z only, 2–12 letters, once, with a meaning).
 */
const props = defineProps({
  isDialogVisible: { type: Boolean, required: true },
  topic: { type: Object, default: () => ({}) },
  loading: { type: Boolean, default: false },
});

const emit = defineEmits(["update:isDialogVisible", "save"]);

const { t } = useI18n();

const MIN_WORDS = 5;
const WORD_PATTERN = /^[a-z]{2,12}$/;

const emptyForm = () => ({ name_en: "", name_km: "", icon: "tabler-category", is_active: true, wordsText: "" });
const form = ref(emptyForm());
const isEdit = computed(() => !!form.value.id);

watch(
  () => [props.isDialogVisible, props.topic],
  () => {
    const { words, ...topic } = props.topic ?? {};
    form.value = { ...emptyForm(), ...topic, wordsText: topicWordsToText(words) };
  },
  { immediate: true },
);

const parsed = computed(() => parseTopicWords(form.value.wordsText));
const badWords = computed(() => parsed.value.words.filter((w) => !WORD_PATTERN.test(w.word)).map((w) => w.word));
const repeated = computed(() => {
  const seen = new Set();
  return parsed.value.words.map((w) => w.word).filter((w) => (seen.has(w) ? true : (seen.add(w), false)));
});

const wordsRule = () => {
  if (parsed.value.errors.length) return t("Line {lines}: write the word, then =, then the Khmer meaning.", { lines: parsed.value.errors.join(", ") });
  if (badWords.value.length) return t("Use letters a–z only, 2 to 12 letters: {words}", { words: badWords.value.join(", ") });
  if (repeated.value.length) return t("These words are in the list twice: {words}", { words: [...new Set(repeated.value)].join(", ") });
  if (parsed.value.words.length < MIN_WORDS) return t("A topic needs at least {n} words.", { n: MIN_WORDS });
  return true;
};

const onSubmit = async (validation) => {
  const { valid } = (await validation) || { valid: true };
  if (!valid) return;
  const { wordsText, ...topic } = form.value;
  emit("save", { ...topic, words: parsed.value.words });
};
</script>

<template>
  <AppDialog
    :title="isEdit ? 'Edit Game Topic' : 'New Game Topic'"
    title-icon="tabler-keyboard"
    :is-dialog-visible="isDialogVisible"
    @update:is-dialog-visible="(v) => emit('update:isDialogVisible', v)"
    :width="640"
    is-footer
    is-submit
    :submit-text="isEdit ? 'Save' : 'Create'"
    submit-icon="tabler-device-floppy"
    submit-color="primary"
    :loading="loading"
    @on-submit="onSubmit"
  >
    <VRow>
      <VCol cols="12" sm="6">
        <AppTextField v-model="form.name_en" label="Name English" placeholder="Animals" maxlength="60" :rules="[requiredValidator]" />
      </VCol>
      <VCol cols="12" sm="6">
        <AppTextField v-model="form.name_km" label="Name Khmer" placeholder="សត្វ" maxlength="60" />
      </VCol>
      <VCol cols="12" sm="8">
        <AppSelect v-model="form.icon" label="Icon" :items="GAME_TOPIC_ICONS" item-title="title" item-value="value">
          <template #selection="{ item }">
            <VIcon :icon="item.value" size="20" class="me-2" />{{ $t(item.title) }}
          </template>
          <template #item="{ props: itemProps, item }">
            <VListItem v-bind="itemProps" :title="$t(item.title)">
              <template #prepend><VIcon :icon="item.value" size="20" /></template>
            </VListItem>
          </template>
        </AppSelect>
      </VCol>
      <VCol cols="12" sm="4" class="d-flex align-end">
        <VSwitch v-model="form.is_active" :label="$t('Students can play it')" color="primary" inset hide-details />
      </VCol>
      <VCol cols="12">
        <AppTextarea
          v-model="form.wordsText"
          :label="$t('Words ({n})', { n: parsed.words.length })"
          :placeholder="'apple = ផ្លែប៉ោម\nbanana = ចេក\nmango = ស្វាយ'"
          rows="10"
          auto-grow
          max-rows="16"
          spellcheck="false"
          class="topic-words"
          :rules="[wordsRule]"
          :hint="$t('One word per line: the English word, then =, then the Khmer meaning. Paste many at once.')"
          persistent-hint
        />
      </VCol>
    </VRow>
  </AppDialog>
</template>

<style lang="scss" scoped>
.topic-words :deep(textarea) {
  font-family: "Inter", "Kantumruy Pro", sans-serif;
  line-height: 1.8;
}
</style>
