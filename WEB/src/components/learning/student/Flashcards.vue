<script setup>
import SaveWordButton from "@/components/learning/student/words/SaveWordButton.vue";
import WordCard from "@/components/learning/student/words/WordCard.vue";
import { useSpeech } from "@/composables/useSpeech";

/**
 * Flashcards of a vocabulary lesson (no login needed): one card at a time,
 * tap (or Space / Enter) to flip from the word to its meaning,
 * arrows / swipe / ← → to move, shuffle, and 🔊 for every word.
 * `words` = the lesson's words ({ id, word, meaning_en, meaning_km, example, audio_url }).
 * `khmer`: the back shows the Khmer meaning first (else only simple English).
 * `savable`: a ⭐ on the card saves the word to "My words" (`lessonSlug`: where a visitor comes back after sign-up).
 */
const props = defineProps({
  words: { type: Array, required: true },
  khmer: { type: Boolean, default: false },
  savable: { type: Boolean, default: false },
  lessonSlug: { type: String, default: null },
});

const order = ref(props.words.map((_, index) => index));
const position = ref(0);
const flipped = ref(false);
const isShuffled = ref(false);
watch(
  () => props.words,
  (words) => {
    order.value = words.map((_, index) => index);
    position.value = 0;
    flipped.value = false;
  },
);

const card = computed(() => props.words[order.value[position.value]] ?? null);
const total = computed(() => props.words.length);
const progress = computed(() => ((position.value + 1) / Math.max(1, total.value)) * 100);

const go = (step) => {
  const next = position.value + step;
  if (next < 0 || next >= total.value) return;
  flipped.value = false;
  position.value = next;
};

const shuffle = () => {
  const list = props.words.map((_, index) => index);
  if (!isShuffled.value) {
    for (let i = list.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [list[i], list[j]] = [list[j], list[i]];
    }
  }
  isShuffled.value = !isShuffled.value;
  order.value = list;
  position.value = 0;
  flipped.value = false;
};

const onKey = (event) => {
  if (event.key === "ArrowRight") go(1);
  else if (event.key === "ArrowLeft") go(-1);
  else if (event.key === " " || event.key === "Enter") flipped.value = !flipped.value;
  else return;
  event.preventDefault();
};

// Swipe left / right on phones
let touchX = null;
const onTouchStart = (event) => (touchX = event.touches[0].clientX);
const onTouchEnd = (event) => {
  if (touchX === null) return;
  const dx = event.changedTouches[0].clientX - touchX;
  touchX = null;
  if (Math.abs(dx) > 50) go(dx < 0 ? 1 : -1);
};

// 🔊 the word (uploaded audio, else the browser voice)
const speech = useSpeech();
const sound = computed(() => card.value && { id: `card-${card.value.id}`, sentence: card.value.word, audio_url: card.value.audio_url });
</script>

<template>
  <div v-if="card" class="cards">
    <div class="cards__bar">
      <span class="cards__count" aria-live="polite">{{ position + 1 }} / {{ total }}</span>
      <VBtn
        variant="text"
        size="small"
        :color="isShuffled ? 'primary' : undefined"
        prepend-icon="tabler-arrows-shuffle"
        :aria-pressed="isShuffled"
        @click="shuffle"
      >
        {{ $t(isShuffled ? "Shuffled" : "Shuffle") }}
      </VBtn>
    </div>
    <VProgressLinear :model-value="progress" color="primary" height="3" rounded class="mb-4" />

    <!-- The card: front = word, back = meaning -->
    <div class="cards__stage" @touchstart.passive="onTouchStart" @touchend.passive="onTouchEnd">
      <WordCard v-model:flipped="flipped" :word="card" :khmer="khmer" @keydown="onKey" />

      <SaveWordButton v-if="savable" :word-id="card.id" :lesson-slug="lessonSlug" class="cards__save" />

      <VBtn
        v-if="speech.canPlay(sound)"
        icon
        variant="tonal"
        color="primary"
        size="44"
        class="cards__sound"
        :aria-label="$t('Listen')"
        @click="speech.toggle(sound)"
      >
        <VIcon :icon="speech.isPlaying(sound) ? 'tabler-player-stop' : 'tabler-volume'" size="22" />
      </VBtn>
    </div>

    <div class="cards__nav">
      <VBtn icon variant="outlined" size="48" :disabled="position === 0" :aria-label="$t('Previous')" @click="go(-1)">
        <VIcon icon="tabler-arrow-left" />
      </VBtn>
      <VBtn variant="text" prepend-icon="tabler-rotate-clockwise-2" @click="flipped = !flipped">
        {{ $t("Flip") }}
      </VBtn>
      <VBtn icon variant="outlined" size="48" :disabled="position === total - 1" :aria-label="$t('Next')" @click="go(1)">
        <VIcon icon="tabler-arrow-right" />
      </VBtn>
    </div>
    <p class="cards__keys">{{ $t("Keyboard: Space to flip, ← → to move.") }}</p>
  </div>
</template>

<style lang="scss" scoped>
$muted: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));

.cards {
  max-width: 560px;
  margin-inline: auto;
}

.cards__bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-block-end: 0.5rem;
}

.cards__count {
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  color: $muted;
}

.cards__stage {
  position: relative;
}

.cards__sound {
  position: absolute;
  inset-block-start: 12px;
  inset-inline-end: 12px;
  z-index: 1;
}

.cards__save {
  position: absolute;
  inset-block-start: 12px;
  inset-inline-start: 12px;
  z-index: 1;
}

.cards__nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-block-start: 1.25rem;
}

.cards__keys {
  margin: 0.75rem 0 0;
  font-size: 0.8125rem;
  text-align: center;
  color: $muted;

  @media (hover: none) {
    display: none;
  }
}
</style>
