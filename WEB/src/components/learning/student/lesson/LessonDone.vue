<script setup>
import { useLearningSounds } from "@/composables/useLearningSounds";
import { quizResultRoute } from "@/utils/studentRoutes";

/**
 * Step 3 of a lesson: the result. A quiz shows the score (right answers, %, stars)
 * and whether it passed; writing and the matching game say what happened.
 * `result` = the API's quiz result (or null). `retryTo` opens the quiz again.
 * The main button goes in the `actions` slot (the page decides where to go next).
 * `celebrate` (T90): the student just finished — a passed lesson gets a short happy sound,
 * the check mark pops with a few sparks and the stars appear one by one ("reduce motion": no movement).
 */
const props = defineProps({
  lesson: { type: Object, required: true },
  result: { type: Object, default: null },
  activity: { type: String, default: null }, // quiz | write | match | null
  retryTo: { type: [String, Object], default: null },
  celebrate: { type: Boolean, default: false },
});

const rightCount = computed(() => props.result?.questions?.filter((question) => question.is_correct).length ?? 0);
const passed = computed(() => !props.result || props.result.passed);

// Celebrate once, when the result is known (a quiz result loads after the page opens)
const SPARK_COLORS = ["var(--brand-blue)", "var(--brand-amber)", "var(--brand-green)", "var(--brand-orange)"];
const sparks = Array.from({ length: 12 }, (_, i) => ({ angle: `${i * 30}deg`, color: SPARK_COLORS[i % 4] }));
const { play } = useLearningSounds();
const isCelebrating = ref(false);
watch(
  () => props.celebrate && passed.value && (props.activity !== "quiz" || Boolean(props.result)),
  (go) => {
    if (!go || isCelebrating.value) return;
    isCelebrating.value = true;
    play("done");
  },
  { immediate: true },
);
</script>

<template>
  <section class="done" :class="{ 'done--celebrate': isCelebrating }" aria-live="polite">
    <span class="done__mark-wrap" aria-hidden="true">
      <template v-if="isCelebrating">
        <i v-for="(spark, i) in sparks" :key="i" class="done__spark" :style="{ '--angle': spark.angle, '--color': spark.color }" />
      </template>
      <span class="done__mark" :class="{ 'done__mark--again': !passed }">
        <VIcon :icon="passed ? 'tabler-check' : 'tabler-refresh'" size="44" />
      </span>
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
              :style="{ '--i': n }"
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
  background: var(--brand-green);
  color: #fff;

  &--again {
    background: var(--brand-amber);
  }
}

// ---- Celebration (T90): small and calm — a pop, a few sparks, stars one by one ----
.done__mark-wrap {
  position: relative;
  display: inline-flex;
}

.done__spark {
  position: absolute;
  inset-block-start: 50%;
  inset-inline-start: 50%;
  width: 8px;
  height: 8px;
  margin: -4px;
  border-radius: 50%;
  background: var(--color);
  opacity: 0;
  pointer-events: none;
}

.done--celebrate {
  .done__mark {
    animation: done-pop 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) both;
  }

  .done__spark {
    animation: done-spark 0.9s ease-out 0.15s both;
  }

  .done__star--on {
    animation: done-star 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) both;
    animation-delay: calc(0.3s + var(--i) * 0.15s);
  }
}

@keyframes done-pop {
  from {
    opacity: 0;
    transform: scale(0.4);
  }
}

@keyframes done-spark {
  0% {
    opacity: 0;
    transform: rotate(var(--angle)) translateY(-30px) scale(0.6);
  }

  25% {
    opacity: 1;
  }

  100% {
    opacity: 0;
    transform: rotate(var(--angle)) translateY(-80px) scale(1);
  }
}

@keyframes done-star {
  from {
    transform: scale(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .done--celebrate .done__mark,
  .done--celebrate .done__star--on {
    animation: none;
  }

  .done__spark {
    display: none;
  }
}

.done__title {
  font-size: clamp(28px, 5vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
}

.done__lesson {
  margin-block-start: 4px !important;
  color: var(--brand-grey);
}

.done__stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  width: 100%;
  border: 1px solid var(--brand-line);
  border-radius: 16px;
}

.done__stat {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 16px 8px;

  & + & {
    border-inline-start: 1px solid var(--brand-line);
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
  color: var(--brand-grey);
  font-size: 13px;
}

.done__stars {
  display: inline-flex;
  min-height: 33px;
  align-items: center;
}

.done__star {
  color: var(--brand-line);
}

.done__star--on {
  color: var(--brand-amber);
}

.done__note {
  color: var(--brand-grey);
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
