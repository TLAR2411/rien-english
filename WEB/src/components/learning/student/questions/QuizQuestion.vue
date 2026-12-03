<script setup>
import ChoiceQuestion from "@/components/learning/student/questions/ChoiceQuestion.vue";
import QuizCheckFeedback from "@/components/learning/student/questions/QuizCheckFeedback.vue";
import WordOrderQuestion from "@/components/learning/student/questions/WordOrderQuestion.vue";

/**
 * One quiz question to answer: a short instruction, the sentence, then the answer part.
 * `question` is the API's StudentQuestionResource.
 * v-model is the answer in the shape the API grades:
 *   multiple_choice, true_false, find_error → option id
 *   fill_blank → typed text
 *   word_order → list of words
 */
const props = defineProps({
  question: { type: Object, required: true },
  modelValue: { type: [Number, String, Array], default: null },
  disabled: { type: Boolean, default: false },
  // After "Check" (T89): the API's result for this question — the answer is locked and marked
  result: { type: Object, default: null },
});

// "enter": the student pressed Enter in a typed answer (the quiz may check it)
const emit = defineEmits(["update:modelValue", "enter"]);

// A checked answer cannot change
const locked = computed(() => props.disabled || Boolean(props.result));
const typedMark = computed(() =>
  props.result ? (props.result.is_correct ? "quiz-question__gap--right" : "quiz-question__gap--wrong") : null,
);

const answer = computed({
  get: () => props.modelValue,
  set: (value) => emit("update:modelValue", value),
});

const type = computed(() => props.question.type);

// "She ___ a teacher." → ["She ", " a teacher."], to show the gap in the sentence
const blank = computed(() => {
  const prompt = props.question.prompt ?? "";
  const index = prompt.indexOf("___");
  return index === -1
    ? null
    : [prompt.slice(0, index), prompt.slice(index).replace(/^_+/, "")];
});

// Multiple choice with a gap: the picked word appears in the gap
const pickedText = computed(
  () =>
    props.question.options?.find((option) => option.id === props.modelValue)
      ?.text,
);

const instruction = computed(
  () =>
    ({
      multiple_choice: blank.value
        ? "Choose the correct word"
        : "Choose the correct answer",
      true_false: "True or false?",
      fill_blank: "Type the missing word",
      word_order: "Put the words in order",
      find_error: "Find the mistake",
    })[type.value],
);

const layout = computed(
  () => ({ true_false: "pair", find_error: "inline" })[type.value] ?? "list",
);
</script>

<template>
  <div class="quiz-question">
    <div class="quiz-question__card">
      <p class="quiz-question__instruction">{{ $t(instruction) }}</p>

      <!-- Fill in the blank: the input sits in the sentence -->
      <p v-if="type === 'fill_blank' && blank" class="quiz-question__prompt">
        {{ blank[0] }}
        <input
          v-model="answer"
          class="quiz-question__gap quiz-question__gap--input"
          :class="typedMark"
          :aria-label="$t('Your answer')"
          :disabled="locked"
          enterkeyhint="done"
          autocomplete="off"
          autocapitalize="off"
          spellcheck="false"
          @keydown.enter.prevent="emit('enter')"
        />
        {{ blank[1] }}
      </p>

      <!-- Multiple choice with a gap: show the picked word in it -->
      <p
        v-else-if="type === 'multiple_choice' && blank"
        class="quiz-question__prompt"
      >
        {{ blank[0] }}
        <span
          class="quiz-question__gap"
          :class="[{ 'quiz-question__gap--filled': pickedText }, typedMark]"
          >{{ pickedText }}</span
        >
        {{ blank[1] }}
      </p>

      <!-- Find the error: the sentence is made of the options below -->
      <p v-else-if="type !== 'find_error'" class="quiz-question__prompt">
        {{ question.prompt }}
      </p>
    </div>

    <AppTextField
      v-if="type === 'fill_blank' && !blank"
      v-model="answer"
      :placeholder="$t('Your answer')"
      :disabled="locked"
      autocomplete="off"
      enterkeyhint="done"
      @keydown.enter.prevent="emit('enter')"
    />
    <ChoiceQuestion
      v-else-if="question.options"
      v-model="answer"
      :question="question"
      :layout="layout"
      :disabled="disabled"
      :result="result"
    />
    <WordOrderQuestion
      v-else-if="question.words"
      v-model="answer"
      :question="question"
      :disabled="locked"
    />

    <QuizCheckFeedback v-if="result" :key="question.id" :result="result" />
  </div>
</template>

<style lang="scss" scoped>
$primary: rgb(var(--v-theme-primary));

.quiz-question__card {
  margin-block-end: 1.25rem;
}

.quiz-question__instruction {
  margin: 0 0 0.5rem;
  font-size: 0.9375rem;
  color: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
}

.quiz-question__prompt {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 600;
  line-height: 1.6;
  letter-spacing: -0.01em;
}

// The gap in the sentence: a dashed line, filled with the answer
.quiz-question__gap {
  display: inline-block;
  min-width: 5.5rem;
  padding-inline: 0.5rem;
  border-block-end: 2px dashed rgba(var(--v-theme-primary), 0.45);
  color: $primary;
  line-height: 1.4;
  text-align: center;
  vertical-align: baseline;
}

.quiz-question__gap--filled {
  border-block-end-color: rgba(var(--v-theme-primary), 0.7);
}

.quiz-question__gap--input {
  width: 8rem;
  max-width: 100%;
  border-radius: 6px 6px 0 0;
  border-block-start: 0;
  border-inline: 0;
  background: rgba(var(--v-theme-primary), 0.05);
  font: inherit;

  &:focus {
    outline: none;
    border-block-end-style: solid;
    background: rgba(var(--v-theme-primary), 0.1);
  }
}

// After a check (T89): the answer in the sentence turns green or red
.quiz-question__gap--right {
  border-block-end: 2px solid var(--brand-green, #16a34a);
  background: var(--brand-green-soft, #f0fdf4);
  color: var(--brand-green-text, #15803d);
}

.quiz-question__gap--wrong {
  border-block-end: 2px solid var(--brand-red, #dc2626);
  background: var(--brand-red-soft, #fef2f2);
  color: var(--brand-red-text, #b91c1c);
}

// Desktop: the sentence sits in a soft box (like the lesson page)
@media (min-width: 960px) {
  .quiz-question__card {
    padding: 1.75rem 2rem;
    border-radius: 16px;
    background: rgba(var(--v-theme-on-surface), 0.025);
  }
}
</style>
