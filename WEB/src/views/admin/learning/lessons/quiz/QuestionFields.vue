<script setup>
import { useI18n } from "vue-i18n";
import { requiredValidator } from "@/@core/utils/validators";
import { QUESTION_TYPES, findOption } from "@/constants/learning";
import AcceptedAnswers from "@/views/admin/learning/lessons/quiz/answers/AcceptedAnswers.vue";
import ChoiceAnswers from "@/views/admin/learning/lessons/quiz/answers/ChoiceAnswers.vue";
import { WORD_ORDER_PROMPT, partsOf } from "@/views/admin/learning/lessons/quiz/smartTypes";

/**
 * The fields of one quiz question: type, question, answers, explanation (EN / KM), points.
 * Used by the question pop-up (QuestionDialog) and the lesson builder's question cards.
 * v-model = { type, prompt, explanation, explanation_km, points, options }.
 * Smart types (quiz/smartTypes.js):
 * - Find the error: the parts are made from the sentence while typing; tap the wrong word.
 * - Word order: write only the sentence (it is the answer); the prompt is an optional hint under "More".
 * Exposes: `check()` before saving (false and shows why when something is missing), `isReady()` (the
 * same, quiet), `focus()`. Send `toSave(form)` (quiz/smartTypes.js) to the API.
 */
const form = defineModel({ type: Object, required: true });
const { t } = useI18n();

const answerError = ref("");
const type = computed(() => findOption(QUESTION_TYPES, form.value.type));
const isWordOrder = computed(() => form.value.type === "word_order");
const isFindError = computed(() => form.value.type === "find_error");

// Icon cards for the type picker (AppTowRadioIcon)
const typeCards = QUESTION_TYPES.map((item) => ({ value: item.value, title: item.title, icon: { icon: item.icon, size: 24 } }));

/**
 * A new type needs new answers (same question object, so "More" stays as it is).
 * What the teacher already wrote moves along: the question ↔ the word order sentence.
 */
const changeType = (value) => {
  if (!value || value === form.value.type) return;
  const wasWordOrder = isWordOrder.value;
  const sentence = wasWordOrder ? form.value.options[0]?.text ?? "" : form.value.prompt;

  form.value.type = value;
  form.value.options = findOption(QUESTION_TYPES, value).newOptions();

  if (value === "word_order") {
    form.value.options[0].text = sentence.trim();
    form.value.prompt = "";
  } else if (wasWordOrder && (!form.value.prompt.trim() || form.value.prompt === WORD_ORDER_PROMPT)) {
    form.value.prompt = sentence;
  }
  if (value === "find_error") form.value.options = partsOf(form.value.prompt);
  answerError.value = "";
};

// ---- Word order: the sentence is the first accepted answer ----
const sentence = computed({
  get: () => form.value.options[0]?.text ?? "",
  set: (text) => (form.value.options = [{ text, is_correct: true }, ...form.value.options.slice(1)]),
});
const otherAnswers = computed({
  get: () => form.value.options.slice(1),
  set: (list) => (form.value.options = [form.value.options[0] ?? { text: "", is_correct: true }, ...list]),
});
const otherLimits = computed(() => [0, type.value.limits[1] - 1]);

// ---- Find the error: new parts when the sentence changes (not when another question is loaded) ----
watch(
  () => [form.value, form.value.prompt],
  ([question, prompt], [oldQuestion, oldPrompt]) => {
    if (question === oldQuestion && prompt !== oldPrompt && isFindError.value)
      form.value.options = partsOf(prompt, form.value.options);
  },
);
const markWrong = (index) =>
  (form.value.options = form.value.options.map((part, i) => ({ ...part, is_correct: i === index })));

// ---- "More": explanations, points (and the word order hint) are hidden until needed ----
const hasMore = (question) =>
  Boolean(
    question.explanation?.trim() ||
      question.explanation_km?.trim() ||
      (Number(question.points) || 1) !== 1 ||
      (question.type === "word_order" && question.prompt?.trim() && question.prompt !== WORD_ORDER_PROMPT),
  );
const isMoreOpen = ref(hasMore(form.value));
watch(
  () => form.value,
  (question) => (isMoreOpen.value = hasMore(question)),
);

/** What is still wrong with the question (a translated message), or "" when it can be saved. */
const problem = () => {
  const { options, prompt } = form.value;
  const [min] = type.value.limits;

  if (isWordOrder.value) return sentence.value.trim().split(/\s+/).length < 2 ? t("Write a sentence of at least 2 words.") : "";
  if (!prompt.trim()) return t("Write the question first.");
  if (isFindError.value && options.length < min) return t("Write the sentence first.");
  if (isFindError.value && !options.some((part) => part.is_correct)) return t("Tap the wrong word.");
  if (options.length < min || options.some((option) => !option.text.trim())) return t("Add at least {min} answers.", { min });
  if (type.value.answer === "choice" && options.filter((o) => o.is_correct).length !== 1) return t("Mark exactly one correct answer.");
  return "";
};

/** Shows what is wrong (if anything) → true when the question can be saved. */
const check = () => !(answerError.value = problem());

/** Like check(), without showing anything (auto-save while typing). */
const isReady = () => !problem();

// The cursor goes into the question (or the word order sentence)
const root = ref(null);
const focus = () => root.value?.$el?.querySelector("textarea")?.focus();

watch(() => form.value.options, () => (answerError.value = ""), { deep: true });

defineExpose({ check, isReady, focus });
</script>

<template>
  <VRow ref="root">
    <AppLabel title="Question type" />
    <VCol cols="12">
      <AppTowRadioIcon
        :selected-radio="form.type"
        :radio-content="typeCards"
        :grid-column="{ cols: 6, sm: 4, md: true }"
        @update:selected-radio="changeType"
      >
        <template #default="{ item }">
          <span class="question-fields__type">
            <VIcon :icon="item.icon.icon" size="18" />
            {{ t(item.title) }}
          </span>
        </template>
      </AppTowRadioIcon>
      <p class="text-body-2 text-medium-emphasis mt-2 mb-0">{{ t(type.help) }}</p>
    </VCol>

    <!-- Word order: only the sentence -->
    <template v-if="isWordOrder">
      <AppLabel title="Sentence" />
      <VCol cols="12">
        <AppTextarea v-model="sentence" rows="1" auto-grow placeholder="She works in a bank." :rules="[requiredValidator]" />
        <AcceptedAnswers
          v-model="otherAnswers"
          :limits="otherLimits"
          placeholder="Another right order"
          class="mt-2"
        />
        <p v-if="answerError" class="text-error text-body-2 mt-1 mb-0">{{ answerError }}</p>
      </VCol>
    </template>

    <template v-else>
      <AppLabel title="Question" />
      <VCol cols="12">
        <AppTextarea v-model="form.prompt" rows="2" auto-grow :placeholder="type.promptHint" :rules="[requiredValidator]" />
      </VCol>

      <!-- Find the error: the words of the sentence, tap the wrong one -->
      <template v-if="isFindError">
        <AppLabel title="Tap the wrong word" />
        <VCol cols="12">
          <div v-if="form.options.length" class="d-flex flex-wrap gap-2">
            <VChip
              v-for="(part, index) in form.options"
              :key="index"
              :color="part.is_correct ? 'error' : undefined"
              :variant="part.is_correct ? 'tonal' : 'outlined'"
              :prepend-icon="part.is_correct ? 'tabler-x' : undefined"
              @click="markWrong(index)"
            >
              {{ part.text }}
            </VChip>
          </div>
          <p v-else class="text-body-2 text-medium-emphasis mb-0">{{ t("Write the sentence above. Its words show here.") }}</p>
          <p v-if="answerError" class="text-error text-body-2 mt-1 mb-0">{{ answerError }}</p>
        </VCol>
      </template>

      <template v-else>
        <AppLabel :title="type.answer === 'typed' ? 'Accepted answers' : 'Answers — mark the correct one'" />
        <VCol cols="12">
          <AcceptedAnswers v-if="type.answer === 'typed'" v-model="form.options" :limits="type.limits" />
          <ChoiceAnswers v-else v-model="form.options" :limits="type.limits" :fixed="type.fixed" />
          <p v-if="answerError" class="text-error text-body-2 mt-1 mb-0">{{ answerError }}</p>
        </VCol>
      </template>
    </template>

    <VCol cols="12" class="pt-0">
      <VBtn
        variant="text"
        size="small"
        class="px-1"
        :append-icon="isMoreOpen ? 'tabler-chevron-up' : 'tabler-chevron-down'"
        @click="isMoreOpen = !isMoreOpen"
      >
        {{ isMoreOpen ? t("Less") : t("More: explanation, points") }}
      </VBtn>
    </VCol>

    <template v-if="isMoreOpen">
      <VCol v-if="isWordOrder" cols="12">
        <AppTextField v-model="form.prompt" label="Hint for students (optional)" :placeholder="t('e.g. the Khmer meaning')" />
      </VCol>
      <VCol cols="12" md="6">
        <AppTextarea v-model="form.explanation" label="Explanation (English)" rows="2" auto-grow :placeholder="t('Why is this the answer?')" />
      </VCol>
      <VCol cols="12" md="6">
        <AppTextarea v-model="form.explanation_km" label="Explanation (Khmer)" rows="2" auto-grow />
      </VCol>
      <VCol cols="6" sm="3">
        <AppTextField v-model="form.points" label="Points" type="number" min="1" max="100" />
      </VCol>
    </template>
  </VRow>
</template>

<style lang="scss" scoped>
.question-fields__type {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 14px;
  white-space: nowrap;
}
</style>
