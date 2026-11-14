<script setup>
import { quizResultRoute } from "@/utils/studentRoutes";

/**
 * Step 3 of a lesson: the result. A quiz shows the score (right answers, %, stars)
 * and whether it passed; writing and the matching game say what happened.
 * `result` = the API's quiz result (or null). `retryTo` opens the quiz again.
 * The main button goes in the `actions` slot (the page decides where to go next).
 */
const props = defineProps({
  lesson: { type: Object, required: true },
  result: { type: Object, default: null },
  activity: { type: String, default: null }, // quiz | write | match | null
  retryTo: { type: [String, Object], default: null },
});

const rightCount = computed(() => props.result?.questions?.filter((question) => question.is_correct).length ?? 0);
const passed = computed(() => !props.result || props.result.passed);
</script>

<template>
  <section class="done" aria-live="polite">
    <span class="done__mark" :class="{ 'done__mark--again': !passed }" aria-hidden="true">
      <VIcon :icon="passed ? 'tabler-check' : 'tabler-refresh'" size="44" />
    </span>

    <div>
      <h1 class="done__title">{{ passed ? $t("Lesson done!") : $t("Almost there") }}</h1>
      <p class="done__lesson">{{ lesson.title_en }}</p>
    </div>

    <!-- Quiz score -->
    <template v-if="result">
      <div class="done__stats">
        <div class="done__stat">
          <span class="done__value">{{ rightCount }} / {{ result.questions.length }}</span>
          <span class="done__caption">{{ $t("Correct") }}</span>
        </div>
        <div class="done__stat">
          <span class="done__value" :class="passed ? 'done__value--pass' : 'done__value--again'">{{ result.percent }}%</span>
          <span class="done__caption">{{ passed ? $t("Passed") : $t("Pass score {score}%", { score: result.pass_score }) }}</span>
        </div>
        <div class="done__stat">
          <span class="done__stars" :aria-label="$t('{count} of 3 stars', { count: result.stars })">
            <VIcon
              v-for="n in 3"
              :key="n"
              :icon="n <= result.stars ? 'tabler-star-filled' : 'tabler-star'"
              :class="n <= result.stars ? 'done__star--on' : 'done__star'"
              size="22"
            />
          </span>
          <span class="done__caption">{{ $t("Stars") }}</span>
        </div>
      </div>
      <p v-if="!passed" class="done__note">{{ $t("Read the lesson again, then try once more. You can do it!") }}</p>
    </template>

    <p v-else-if="activity === 'write'" class="done__note">
      {{ $t("Your writing was sent. Your teacher will reply with a score and feedback.") }}
    </p>
    <p v-else-if="activity === 'match'" class="done__note">{{ $t("You matched the words. Great work!") }}</p>

    <slot />

    <div class="done__actions">
      <slot name="actions" />
      <div class="done__links">
        <RouterLink v-if="result" :to="quizResultRoute(result.id)" class="site-link">{{ $t("See my answers") }}</RouterLink>
        <RouterLink v-if="result && retryTo" :to="retryTo" class="site-link">{{ $t("Try the quiz again") }}</RouterLink>
      </div>
    </div>
  </section>
</template>

<style lang="scss" scoped>
.done {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 20px;
  max-width: 560px;
  margin: 0 auto;
  padding-block: 16px 8px;
  text-align: center;
}

.done__mark {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 88px;
  height: 88px;
  border-radius: 50%;
  background: var(--rien-green);
  color: #fff;

  &--again {
    background: var(--rien-amber);
  }
}

.done__title {
  font-size: clamp(28px, 5vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
}

.done__lesson {
  margin-block-start: 4px !important;
  color: var(--rien-grey);
}

.done__stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  width: 100%;
  border: 1px solid var(--rien-line);
  border-radius: 16px;
}

.done__stat {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 16px 8px;

  & + & {
    border-inline-start: 1px solid var(--rien-line);
  }
}

.done__value {
  font-size: 22px;
  font-weight: 700;

  &--pass {
    color: #15803d;
  }

  &--again {
    color: #b45309;
  }
}

.done__caption {
  color: var(--rien-grey);
  font-size: 13px;
}

.done__stars {
  display: inline-flex;
  min-height: 33px;
  align-items: center;
}

.done__star {
  color: var(--rien-line);
}

.done__star--on {
  color: var(--rien-amber);
}

.done__note {
  color: var(--rien-grey);
}

.done__actions {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  gap: 8px;
  width: 100%;
}

.done__links {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 4px 24px;
}
</style>
