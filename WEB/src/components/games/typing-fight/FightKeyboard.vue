<script setup>
import { PUNCTUATION } from "@/composables/games/useParagraphFight";
import { ANSWER_MARKS } from "@/composables/games/useQuestionFight";

/**
 * Letter keys a–z for phones and tablets (Typing Fight). Shown only on touch screens:
 * a computer uses its own keyboard. Keys react on touch-down, so fast typing feels right.
 * paragraph = Paragraph mode (T86): also a row of punctuation keys, a Space key, and Shift
 * (one tap: the next letter is a capital, like on a phone).
 * answer = Question mode (T87): small letters, and a last row with ' - Space and Backspace (emits "Backspace").
 */
const props = defineProps({
  paragraph: { type: Boolean, default: false },
  answer: { type: Boolean, default: false },
});
const emit = defineEmits(["key"]);

const ROWS = ["qwertyuiop", "asdfghjkl", "zxcvbnm"].map((row) => [...row]);
const pressed = ref("");
const shift = ref(false);
let timer = null;

const label = (letter) => (shift.value ? letter.toUpperCase() : letter);

const press = (key) => {
  emit("key", key);
  pressed.value = key;
  clearTimeout(timer);
  timer = setTimeout(() => (pressed.value = ""), 110);
};

const pressLetter = (letter) => {
  press(label(letter));
  shift.value = false;
};

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
  <div class="keys" :class="{ 'keys--paragraph': paragraph }" role="group" :aria-label="$t('Keyboard')">
    <div v-if="paragraph" class="keys__row">
      <button
        v-for="mark in PUNCTUATION"
        :key="mark"
        type="button"
        class="keys__key keys__key--mark"
        :class="{ 'is-pressed': pressed === mark }"
        @pointerdown.prevent="press(mark)"
        @keydown.enter.prevent="press(mark)"
      >
        {{ mark }}
      </button>
    </div>
    <div v-for="(row, r) in ROWS" :key="r" class="keys__row">
      <button
        v-if="paragraph && r === ROWS.length - 1"
        type="button"
        class="keys__key keys__key--shift"
        :class="{ 'is-on': shift }"
        :aria-label="$t('Capital letter (Shift)')"
        :aria-pressed="shift"
        @pointerdown.prevent="shift = !shift"
        @keydown.enter.prevent="shift = !shift"
      >
        <VIcon :icon="shift ? 'tabler-arrow-big-up-filled' : 'tabler-arrow-big-up'" size="22" />
      </button>
      <button
        v-for="letter in row"
        :key="letter"
        type="button"
        class="keys__key"
        :class="{ 'is-pressed': pressed === label(letter) }"
        @pointerdown.prevent="pressLetter(letter)"
        @keydown.enter.prevent="pressLetter(letter)"
      >
        {{ label(letter) }}
      </button>
    </div>
    <div v-if="answer" class="keys__row">
      <button
        v-for="mark in ANSWER_MARKS"
        :key="mark"
        type="button"
        class="keys__key keys__key--side"
        :class="{ 'is-pressed': pressed === mark }"
        @pointerdown.prevent="press(mark)"
        @keydown.enter.prevent="press(mark)"
      >
        {{ mark }}
      </button>
      <button
        type="button"
        class="keys__key keys__key--space"
        :class="{ 'is-pressed': pressed === ' ' }"
        :aria-label="$t('Space')"
        @pointerdown.prevent="press(' ')"
        @keydown.enter.prevent="press(' ')"
      >
        {{ $t("space") }}
      </button>
      <button
        type="button"
        class="keys__key keys__key--side keys__key--back"
        :class="{ 'is-pressed': pressed === 'Backspace' }"
        :aria-label="$t('Delete')"
        @pointerdown.prevent="press('Backspace')"
        @keydown.enter.prevent="press('Backspace')"
      >
        <VIcon icon="tabler-backspace" size="22" />
      </button>
    </div>
    <div v-if="paragraph" class="keys__row">
      <button
        type="button"
        class="keys__key keys__key--space"
        :class="{ 'is-pressed': pressed === ' ' }"
        :aria-label="$t('Space')"
        @pointerdown.prevent="press(' ')"
        @keydown.enter.prevent="press(' ')"
      >
        {{ $t("space") }}
      </button>
    </div>
  </div>
</template>

<style lang="scss" scoped>
.keys {
  display: none;
  gap: 9px;
  margin-inline: -20px;
  padding: 8px 4px calc(10px + env(safe-area-inset-bottom));
  background: #d9dce1;

  // Touch screens (phones, tablets) only
  @media (hover: none) and (pointer: coarse) {
    display: grid;
  }
}

.keys__row {
  display: flex;
  justify-content: center;
  gap: 5px;
}

.keys__key {
  flex: 0 1 34px;
  min-inline-size: 0;
  block-size: 44px;
  padding: 0;
  border: 0;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 1px 0 rgba(0, 0, 0, 0.28);
  color: var(--brand-ink);
  font: inherit;
  font-size: 20px;
  touch-action: manipulation;
  cursor: pointer;

  &.is-pressed {
    background: #b8bcc4;
  }

  &--space {
    flex-basis: 60%;
    font-size: 15px;
    color: var(--brand-grey);
  }

  // ' and - and Backspace beside the space bar (Question mode)
  &--side {
    display: grid;
    flex: 0 0 44px;
    place-items: center;
    font-weight: 700;
  }

  &--back {
    flex-basis: 56px;
    background: #b8bcc4;
  }

  // Punctuation: a little lower, so the letters stay the main keys
  &--mark {
    block-size: 36px;
    font-weight: 700;
  }

  // Shift: grey like a phone's, white with a dark arrow while it is on
  &--shift {
    display: grid;
    flex: 0 0 44px;
    place-items: center;
    margin-inline-end: 4px;
    background: #b8bcc4;

    &.is-on {
      background: #fff;
      color: var(--brand-ink);
    }
  }
}

// Paragraph mode has two more rows: a little less space between them
.keys--paragraph {
  gap: 7px;
  padding-block-start: 6px;
}

// Short screens (e.g. iPhone SE): slightly lower keys, so the whole fight fits
@media (max-height: 720px) {
  .keys {
    gap: 6px;
    padding-block-start: 5px;
  }

  .keys__key {
    block-size: 40px;

    &--mark {
      block-size: 32px;
    }
  }
}
</style>
