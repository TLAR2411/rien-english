<script setup>
import WordCard from "@/components/learning/student/words/WordCard.vue";
import { useSpeech } from "@/composables/useSpeech";
import { answerWordReview, getWordReview } from "@/services/site";
import { formatLearningDate } from "@/utils/learningDate";
import { myWordsRoute, studentDashboardRoute, studentLessonsRoute } from "@/utils/studentRoutes";

/**
 * Daily word review (T71): the saved words due today, one card at a time.
 * Turn the card, then "I forgot" (back tomorrow) or "I knew it" (back later: 1, 3, 7, 14, 30 days).
 * Each answer is saved at once, so leaving in the middle loses nothing.
 */
definePage({
  meta: {
    title: "Review words",
    layout: "student",
    requiresAuth: true,
  },
});

const { locale } = useI18n({ useScope: "global" });
const speech = useSpeech();

const isLoading = ref(true);
const words = ref([]);
const nextDueAt = ref(null);
const dueLeft = ref(0);
const index = ref(0);
const flipped = ref(false);
const knewCount = ref(0);
const isSending = ref(false);

const load = async () => {
  isLoading.value = true;
  try {
    const data = await getWordReview();
    words.value = data.words;
    nextDueAt.value = data.next_due_at;
    dueLeft.value = data.due_count;
    index.value = 0;
    knewCount.value = 0;
    flipped.value = false;
  } finally {
    isLoading.value = false;
  }
};
onMounted(load);

const isKhmer = computed(() => locale.value === "km");
const word = computed(() => words.value[index.value] ?? null);
const isFinished = computed(() => words.value.length > 0 && !word.value);
const progress = computed(() => (index.value / Math.max(1, words.value.length)) * 100);
const nextDay = computed(() => formatLearningDate(nextDueAt.value, locale.value));
const sound = computed(() => word.value && { id: `review-${word.value.id}`, sentence: word.value.word, audio_url: word.value.audio_url });

const answer = async (knew) => {
  if (isSending.value || !word.value) return;
  isSending.value = true;
  try {
    const data = await answerWordReview(word.value.id, knew);
    dueLeft.value = data.due_count;
    if (knew) knewCount.value++;
    speech.stop();
    flipped.value = false;
    index.value++;
  } finally {
    isSending.value = false;
  }
};
</script>

<template>
  <section class="review">
    <VProgressLinear v-if="isLoading" indeterminate color="primary" />

    <!-- One card at a time -->
    <template v-else-if="word">
      <header class="review__head">
        <h1 class="review__title">{{ $t("Review words") }}</h1>
        <span class="review__count" aria-live="polite">{{ index + 1 }} / {{ words.length }}</span>
      </header>
      <VProgressLinear :model-value="progress" color="primary" height="4" rounded />

      <div class="review__stage">
        <WordCard :key="word.id" v-model:flipped="flipped" :word="word" :khmer="isKhmer" />
        <VBtn
          v-if="speech.canPlay(sound)"
          icon
          variant="tonal"
          color="primary"
          size="44"
          class="review__sound"
          :aria-label="$t('Listen')"
          @click="speech.toggle(sound)"
        >
          <VIcon :icon="speech.isPlaying(sound) ? 'tabler-player-stop' : 'tabler-volume'" size="22" />
        </VBtn>
      </div>

      <div v-if="flipped" class="review__answers">
        <button type="button" class="review__forgot" :disabled="isSending" @click="answer(false)">
          {{ $t("I forgot") }}
        </button>
        <button type="button" class="site-btn" :disabled="isSending" @click="answer(true)">
          {{ $t("I knew it") }}
        </button>
      </div>
      <button v-else type="button" class="site-btn review__show" @click="flipped = true">
        {{ $t("Show the meaning") }}
      </button>
      <p class="review__hint">{{ $t("Say the meaning to yourself first, then turn the card.") }}</p>
    </template>

    <!-- Finished today's words -->
    <div v-else-if="isFinished" class="review__done">
      <VIcon icon="tabler-circle-check" size="44" class="review__done-icon" />
      <h1 class="review__title">{{ $t("Done for today") }}</h1>
      <p class="review__sub">{{ $t("You knew {knew} of {total} words.", { knew: knewCount, total: words.length }) }}</p>
      <button v-if="dueLeft" type="button" class="site-btn" @click="load">
        {{ $t("Review {count} more", { count: dueLeft }) }}
      </button>
      <RouterLink v-else :to="studentDashboardRoute()" class="site-btn">{{ $t("Go to Home") }}</RouterLink>
      <RouterLink :to="myWordsRoute()" class="site-link">{{ $t("My words") }}</RouterLink>
    </div>

    <!-- Nothing due today -->
    <div v-else class="review__done">
      <VIcon icon="tabler-star" size="44" class="review__star" />
      <template v-if="nextDueAt">
        <h1 class="review__title">{{ $t("No words to review today") }}</h1>
        <p class="review__sub">{{ $t("Your next words come back on {date}.", { date: nextDay }) }}</p>
        <RouterLink :to="studentDashboardRoute()" class="site-btn">{{ $t("Go to Home") }}</RouterLink>
        <RouterLink :to="myWordsRoute()" class="site-link">{{ $t("My words") }}</RouterLink>
      </template>
      <template v-else>
        <h1 class="review__title">{{ $t("No saved words yet") }}</h1>
        <p class="review__sub">{{ $t("Tap the star next to a word in a lesson. It comes back here to review.") }}</p>
        <RouterLink :to="studentLessonsRoute({ skill: 'vocabulary' })" class="site-btn">{{ $t("See vocabulary lessons") }}</RouterLink>
      </template>
    </div>
  </section>
</template>

<style lang="scss" scoped>
.review {
  display: flex;
  flex-direction: column;
  gap: 16px;
  max-width: 560px;
  margin-inline: auto;
}

.review__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
}

.review__title {
  font-size: clamp(26px, 4vw, 32px);
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.review__count {
  color: var(--brand-grey);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.review__stage {
  position: relative;
  margin-block-start: 8px;
}

.review__sound {
  position: absolute;
  inset-block-start: 12px;
  inset-inline-end: 12px;
  z-index: 1;
}

.review__answers {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.review__forgot {
  min-height: 48px;
  border: 1.5px solid var(--brand-line);
  border-radius: 999px;
  background: var(--brand-bg);
  color: var(--brand-ink);
  font: inherit;
  font-size: 17px;
  font-weight: 600;
  cursor: pointer;

  &:hover {
    border-color: var(--brand-grey);
  }

  &:disabled {
    opacity: 0.6;
    cursor: default;
  }
}

.review__show {
  width: 100%;
}

.review__hint {
  color: var(--brand-grey);
  font-size: 14px;
  text-align: center;
}

.review__done {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding-block: 40px;
  text-align: center;
}

.review__done-icon {
  color: var(--brand-green);
}

.review__star {
  color: var(--brand-amber);
}

.review__sub {
  max-width: 420px;
  margin-block-end: 8px !important;
  color: var(--brand-grey);
  font-size: 17px;
}
</style>
