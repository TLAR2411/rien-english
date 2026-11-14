<script setup>
import { useI18n } from "vue-i18n";
import { requiredValidator } from "@/@core/utils/validators";
import { QUESTION_TYPES, findOption } from "@/constants/learning";
import AcceptedAnswers from "@/views/admin/learning/lessons/quiz/answers/AcceptedAnswers.vue";
import ChoiceAnswers from "@/views/admin/learning/lessons/quiz/answers/ChoiceAnswers.vue";

/**
 * The fields of one quiz question: type, question, answers, explanation (EN / KM), points.
 * Used by the question pop-up (QuestionDialog) and the lesson builder's question cards.
 * v-model = { type, prompt, explanation, explanation_km, points, options }.
 * Call `check()` before saving: it returns false (and shows why) when the answers are not right.
 */
const form = defineModel({ type: Object, required: true });
const { t } = useI18n();

const answerError = ref("");
const type = computed(() => findOption(QUESTION_TYPES, form.value.type));

// Icon cards for the type picker (AppTowRadioIcon)
const typeCards = QUESTION_TYPES.map((item) => ({ value: item.value, title: item.title, icon: { icon: item.icon, size: 24 } }));

// A new type needs new answers (same question object, so "More" stays as it is)
const changeType = (value) => {
  if (!value || value === form.value.type) return;
  form.value.type = value;
  form.value.options = findOption(QUESTION_TYPES, value).newOptions();
  answerError.value = "";
};

// "More": explanations and points are hidden until needed; open by themselves when they have something
const hasMore = (question) =>
  Boolean(question.explanation?.trim() || question.explanation_km?.trim() || (Number(question.points) || 1) !== 1);
const isMoreOpen = ref(hasMore(form.value));
watch(
  () => form.value,
  (question) => (isMoreOpen.value = hasMore(question)),
);

// "Find the error": one part per word of the sentence
const splitPrompt = () => {
  const words = form.value.prompt.trim().split(/\s+/).filter(Boolean);
  form.value.options = words.map((text) => ({ text, is_correct: false }));
};

const check = () => {
  const { options } = form.value;
  const [min] = type.value.limits;
  answerError.value = "";
  if (options.length < min) answerError.value = t("Add at least {min} answers.", { min });
  else if (type.value.answer === "choice" && options.filter((o) => o.is_correct).length !== 1)
    answerError.value = t("Mark exactly one correct answer.");
  return !answerError.value;
};

watch(() => form.value.options, () => (answerError.value = ""), { deep: true });

defineExpose({ check });
</script>

<template>
  <VRow>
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

    <AppLabel title="Question" />
    <VCol cols="12">
      <AppTextarea v-model="form.prompt" rows="2" auto-grow :placeholder="type.promptHint" :rules="[requiredValidator]" />
    </VCol>

    <AppLabel :title="type.answer === 'typed' ? 'Accepted answers' : 'Answers — mark the correct one'" />
    <VCol cols="12">
      <VBtn
        v-if="form.type === 'find_error'"
        variant="tonal"
        size="small"
        prepend-icon="tabler-cut"
        class="mb-3"
        :disabled="!form.prompt.trim()"
        @click="splitPrompt"
      >
        {{ t("Make parts from the sentence") }}
      </VBtn>
      <AcceptedAnswers v-if="type.answer === 'typed'" v-model="form.options" :limits="type.limits" />
      <ChoiceAnswers
        v-else
        v-model="form.options"
        :limits="type.limits"
        :fixed="type.fixed"
        :placeholder="form.type === 'find_error' ? 'Part of the sentence' : 'Answer'"
      />
      <p v-if="answerError" class="text-error text-body-2 mt-1 mb-0">{{ answerError }}</p>
    </VCol>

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
