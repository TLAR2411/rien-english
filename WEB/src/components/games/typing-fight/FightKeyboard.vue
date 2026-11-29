<script setup>
/**
 * Letter keys a–z for phones and tablets (Typing Fight). Shown only on touch screens:
 * a computer uses its own keyboard. Keys react on touch-down, so fast typing feels right.
 * space = also a Space key (Paragraph mode, T86): it sends " ".
 */
defineProps({
  space: { type: Boolean, default: false },
});
const emit = defineEmits(["key"]);

const ROWS = ["qwertyuiop", "asdfghjkl", "zxcvbnm"].map((row) => [...row]);
const pressed = ref("");
let timer = null;

const press = (letter) => {
  emit("key", letter);
  pressed.value = letter;
  clearTimeout(timer);
  timer = setTimeout(() => (pressed.value = ""), 110);
};

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
  <div class="keys" role="group" :aria-label="$t('Keyboard')">
    <div v-for="(row, r) in ROWS" :key="r" class="keys__row">
      <button
        v-for="letter in row"
        :key="letter"
        type="button"
        class="keys__key"
        :class="{ 'is-pressed': pressed === letter }"
        @pointerdown.prevent="press(letter)"
        @keydown.enter.prevent="press(letter)"
      >
        {{ letter }}
      </button>
    </div>
    <div v-if="space" class="keys__row">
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
  color: var(--rien-ink);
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
    color: var(--rien-grey);
  }
}
</style>
