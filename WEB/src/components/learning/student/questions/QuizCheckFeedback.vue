<script setup>
/**
 * Right after a quiz answer is checked (T89): ✓ Correct / ✗ Not quite, the right answer
 * (when wrong) and the explanation (Khmer when the website is in Khmer).
 * `result` = the API's QuestionResultResource for this question.
 * It scrolls itself into view, so a phone shows it above the bottom bar.
 */
const props = defineProps({
  result: { type: Object, required: true },
});

const { locale } = useI18n();
const el = ref(null);

const correctAnswer = computed(() => {
  const { options, correct_option_id: optionId, correct_answers: answers } = props.result;
  return options ? options.find((option) => option.id === optionId)?.text : answers?.join("  /  ");
});

const explanation = computed(() =>
  locale.value === "km" && props.result.explanation_km ? props.result.explanation_km : props.result.explanation,
);

onMounted(() => el.value?.scrollIntoView({ behavior: "smooth", block: "nearest" }));
</script>

<template>
  <div
    ref="el"
    class="check-feedback"
    :class="result.is_correct ? 'check-feedback--right' : 'check-feedback--wrong'"
    role="status"
  >
    <p class="check-feedback__title">
      <VIcon :icon="result.is_correct ? 'tabler-circle-check-filled' : 'tabler-circle-x-filled'" size="24" />
      {{ result.is_correct ? $t("Correct!") : $t("Not quite") }}
    </p>
    <p v-if="!result.is_correct && correctAnswer" class="check-feedback__answer">
      {{ $t("Correct answer") }}: <strong>{{ correctAnswer }}</strong>
    </p>
    <p v-if="explanation" class="check-feedback__explanation">{{ explanation }}</p>
  </div>
</template>

<style lang="scss" scoped>
.check-feedback {
  margin-block-start: 1rem;
  padding: 0.875rem 1rem;
  border-radius: var(--brand-radius, 14px);
  border: 1.5px solid transparent;
  scroll-margin-block-end: 6rem; // above the phone's bottom bar
  animation: check-feedback-in 0.2s ease-out;
}

.check-feedback--right {
  border-color: rgba(22, 163, 74, 0.35);
  background: var(--brand-green-soft, #f0fdf4);

  .check-feedback__title {
    color: var(--brand-green-text, #15803d);
  }
}

.check-feedback--wrong {
  border-color: rgba(220, 38, 38, 0.3);
  background: var(--brand-red-soft, #fef2f2);

  .check-feedback__title {
    color: var(--brand-red-text, #b91c1c);
  }
}

.check-feedback__title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin: 0;
  font-size: 1.0625rem;
  font-weight: 600;
}

.check-feedback__answer {
  margin: 0.375rem 0 0;

  strong {
    color: var(--brand-green-text, #15803d);
  }
}

.check-feedback__explanation {
  margin: 0.5rem 0 0;
  line-height: 1.7;
  color: var(--brand-ink, inherit);
}

@keyframes check-feedback-in {
  from {
    opacity: 0;
    transform: translateY(6px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .check-feedback {
    animation: none;
  }
}
</style>
