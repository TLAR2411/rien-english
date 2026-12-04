<script setup>
import AppDialog from "@/components/AppDialog.vue";
import { requiredValidator } from "@/@core/utils/validators";
import { typedText } from "@/composables/games/useParagraphFight";
import {
  GAME_TOPIC_ICONS,
  PARAGRAPH_RULES,
  QUESTION_RULES,
  normalizeAnswer,
  paragraphsToText,
  parseParagraphs,
  parseQuestions,
  parseTopicWords,
  questionsToText,
  topicWordsToText,
} from "@/constants/games";

/**
 * Add / edit a Typing Fight topic (T84): names, icon, on/off, and its words —
 * one per line "apple = ផ្លែប៉ោម" (paste many at once). The list saves it (emits "save").
 * The server checks every word again (a–z only, 2–12 letters, once, with a meaning).
 * Paragraphs (T86, optional, for Paragraph mode): an empty line between them.
 * Questions (T87, optional, for Question mode): one per line "question = right | wrong | wrong".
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

const emptyForm = () => ({
  name_en: "",
  name_km: "",
  icon: "tabler-category",
  is_active: true,
  wordsText: "",
  paragraphsText: "",
  questionsText: "",
});
const form = ref(emptyForm());
const isEdit = computed(() => !!form.value.id);

watch(
  () => [props.isDialogVisible, props.topic],
  () => {
    const { words, paragraphs, questions, ...topic } = props.topic ?? {};
    form.value = {
      ...emptyForm(),
      ...topic,
      wordsText: topicWordsToText(words),
      paragraphsText: paragraphsToText(paragraphs),
      questionsText: questionsToText(questions),
    };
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

const paragraphs = computed(() => parseParagraphs(form.value.paragraphsText));

const paragraphsRule = () => {
  const { max, lettersMin, lettersMax, pattern } = PARAGRAPH_RULES;
  if (paragraphs.value.length > max) return t("A topic can have at most {n} paragraphs.", { n: max });
  for (const [i, text] of paragraphs.value.entries()) {
    if (!pattern.test(text)) return t("Paragraph {n}: use English letters and . , ! ? ' only. Write numbers as words.", { n: i + 1 });
    const length = typedText(text).length;
    if (length < lettersMin || length > lettersMax) {
      return t("Paragraph {n} has {length} letters. Write {min} to {max} letters.", { n: i + 1, length, min: lettersMin, max: lettersMax });
    }
  }
  if (new Set(paragraphs.value).size !== paragraphs.value.length) return t("A paragraph is in the list twice.");
  return true;
};

const questions = computed(() => parseQuestions(form.value.questionsText));

const questionsRule = () => {
  const { max, questionMax, answer: pattern } = QUESTION_RULES;
  const { questions: list, errors } = questions.value;
  if (errors.length) return t("Line {lines}: write the question, then =, then 3 answers with {'|'} between them.", { lines: errors.join(", ") });
  if (list.length > max) return t("A topic can have at most {n} questions.", { n: max });
  for (const [i, { question, answers }] of list.entries()) {
    const line = i + 1;
    if (question.length > questionMax) return t("Question {n} is too long. Write at most {max} letters.", { n: line, max: questionMax });
    const bad = answers.find((answer) => !pattern.test(answer));
    if (bad) return t("Question {n}: answer \"{answer}\" — use English letters, space, ' and - only, up to 30 letters.", { n: line, answer: bad });
    // No answer may be the start of another: the longer one could never be typed ("go" / "goes")
    const plain = answers.map(normalizeAnswer);
    const clash = plain.find((one, a) => plain.some((other, b) => a !== b && other.startsWith(one)));
    if (clash) return t("Question {n}: \"{answer}\" is the same as, or the start of, another answer. Change one answer.", { n: line, answer: clash });
  }
  if (new Set(list.map((q) => q.question)).size !== list.length) return t("A question is in the list twice.");
  return true;
};

const onSubmit = async (validation) => {
  const { valid } = (await validation) || { valid: true };
  if (!valid) return;
  const { wordsText, paragraphsText, questionsText, ...topic } = form.value;
  emit("save", { ...topic, words: parsed.value.words, paragraphs: paragraphs.value, questions: questions.value.questions });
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
      <VCol cols="12">
        <AppTextarea
          v-model="form.paragraphsText"
          :label="$t('Paragraphs ({n})', { n: paragraphs.length })"
          :placeholder="'My family has a big dog. It runs in the garden every morning.\n\nMango is sweet and yellow. I buy it at the market.'"
          rows="6"
          auto-grow
          max-rows="14"
          class="topic-words"
          :rules="[paragraphsRule]"
          :hint="$t('Optional, for Paragraph mode. Leave an empty line between paragraphs. Short and simple: 40 to 400 letters.')"
          persistent-hint
        />
      </VCol>
      <VCol cols="12">
        <AppTextarea
          v-model="form.questionsText"
          :label="$t('Questions ({n})', { n: questions.questions.length })"
          :placeholder="'Which animal says woof? = dog | cat | fish\nWhat color is a banana? = yellow | blue | pink'"
          rows="6"
          auto-grow
          max-rows="14"
          spellcheck="false"
          class="topic-words"
          :rules="[questionsRule]"
          :hint="$t('Optional, for Question mode. One per line: the question, then =, then the right answer first and two wrong ones, with {'|'} between them. Students need at least 5.')"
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
