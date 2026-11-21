<script setup>
/**
 * One word card that turns over (tap, or Space / Enter): front = the word,
 * back = its meaning, the other meaning and the example.
 * Used by the lesson flashcards and the daily word review.
 * `word` = a lesson word ({ word, meaning_en, meaning_km, example }).
 * `khmer`: the back shows the Khmer meaning first (else only simple English).
 * v-model:flipped = the back is showing. Other listeners (e.g. @keydown) go on the card.
 */
const props = defineProps({
  word: { type: Object, required: true },
  khmer: { type: Boolean, default: false },
});

const flipped = defineModel("flipped", { type: Boolean, default: false });

const mainMeaning = computed(() => (props.khmer && props.word.meaning_km) || props.word.meaning_en || props.word.meaning_km);
const otherMeaning = computed(() => (props.khmer && props.word.meaning_km ? props.word.meaning_en : null));
</script>

<template>
  <button
    type="button"
    class="word-card"
    :class="{ 'word-card--flipped': flipped }"
    :aria-label="flipped ? $t('Show the word') : $t('Show the meaning')"
    @click="flipped = !flipped"
  >
    <span class="word-card__face word-card__face--front" :aria-hidden="flipped">
      <span class="word-card__word" lang="en">{{ word.word }}</span>
      <span class="word-card__hint">{{ $t("Tap to see the meaning") }}</span>
    </span>
    <span class="word-card__face word-card__face--back" :aria-hidden="!flipped">
      <span class="word-card__meaning" :lang="khmer && word.meaning_km ? 'km' : 'en'">{{ mainMeaning }}</span>
      <span v-if="otherMeaning" class="word-card__other" lang="en">{{ otherMeaning }}</span>
      <span v-if="word.example" class="word-card__example" lang="en">“{{ word.example }}”</span>
    </span>
  </button>
</template>

<style lang="scss" scoped>
$muted: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
$line: rgba(var(--v-border-color), var(--v-border-opacity));

.word-card {
  position: relative;
  display: block;
  width: 100%;
  min-height: 260px;
  padding: 0;
  border: 0;
  background: none;
  cursor: pointer;
  transform: perspective(1200px) rotateY(0);
  transform-style: preserve-3d;
  transition: transform 0.45s cubic-bezier(0.2, 0.7, 0.2, 1);

  &--flipped {
    transform: perspective(1200px) rotateY(180deg);
  }

  &:focus-visible .word-card__face {
    outline: 3px solid rgba(var(--v-theme-primary), 0.35);
    outline-offset: 2px;
  }
}

.word-card__face {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 2rem 1.5rem;
  border: 1px solid $line;
  border-radius: 16px;
  background: rgb(var(--v-theme-surface));
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04), 0 8px 24px rgba(0, 0, 0, 0.06);
  backface-visibility: hidden;
  text-align: center;

  &--back {
    background: rgba(var(--v-theme-primary), 0.04);
    transform: rotateY(180deg);
  }
}

.word-card__word {
  font-size: clamp(2rem, 7vw, 2.75rem);
  font-weight: 700;
  letter-spacing: -0.02em;
  color: rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity));
}

.word-card__hint {
  font-size: 0.875rem;
  color: $muted;
}

.word-card__meaning {
  font-size: clamp(1.5rem, 5vw, 2rem);
  font-weight: 600;
  line-height: 1.6;
  color: rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity));
}

.word-card__other {
  font-size: 1rem;
  color: $muted;
}

.word-card__example {
  max-width: 26rem;
  font-size: 1rem;
  font-style: italic;
  line-height: 1.6;
  color: $muted;
}

@media (prefers-reduced-motion: reduce) {
  .word-card {
    transition: none;
  }
}
</style>
