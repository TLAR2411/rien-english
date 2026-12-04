<script setup>
import { typedText } from "@/composables/games/useParagraphFight";

/**
 * The paragraph to type in Typing Fight "Paragraph" mode (T86), exactly as the student must type it
 * (typedText): capital letters and punctuation too. Typed = green, the next key = dark with a blue
 * line under it (red when it was wrong), the rest grey. About three lines show; the box follows the
 * line being typed.
 *
 * text = the paragraph from the server, pos = the next key in the typed text, wrong = the last key was wrong
 */
const props = defineProps({
  text: { type: String, required: true },
  pos: { type: Number, default: 0 },
  wrong: { type: Boolean, default: false },
});

const boxRef = ref(null);

/** The paragraph as words and spaces: { space, chars: [{ ch, at }] } — at = the place of the key in the text. */
const tokens = computed(() => {
  const list = [];
  let word = null;
  [...typedText(props.text)].forEach((ch, at) => {
    if (ch === " ") {
      list.push({ space: true, chars: [{ ch, at }] });
      word = null;
      return;
    }
    if (!word) list.push((word = { space: false, chars: [] }));
    word.chars.push({ ch, at });
  });
  return list;
});

const stateOf = ({ at }) => {
  if (at < props.pos) return "is-done";
  if (at > props.pos) return "";
  return props.wrong ? "is-current is-wrong" : "is-current";
};

// Keep the line being typed in view (one typed line stays above it)
watch(
  () => props.pos,
  () =>
    nextTick(() => {
      const box = boxRef.value;
      const current = box?.querySelector(".is-current");
      if (!box || !current) return;
      const line = current.offsetHeight;
      box.scrollTo({ top: Math.max(0, current.offsetTop - line), behavior: "smooth" });
    }),
);
</script>

<template>
  <p ref="boxRef" class="paragraph" :aria-label="typedText(text)">
    <template v-for="(token, t) in tokens" :key="t">
      <span v-if="token.space" class="paragraph__space" :class="stateOf(token.chars[0])">{{ " " }}</span>
      <span v-else class="paragraph__word">
        <span v-for="(char, c) in token.chars" :key="c" :class="stateOf(char)">{{ char.ch }}</span>
      </span>
    </template>
  </p>
</template>

<style lang="scss" scoped>
.paragraph {
  position: relative;
  max-block-size: calc(3 * 1.65em);
  margin: 0;
  overflow: hidden;
  color: var(--brand-grey);
  font-size: clamp(18px, 4.8vw, 21px);
  font-weight: 600;
  line-height: 1.65;
  text-align: start;
}

.paragraph__word {
  white-space: nowrap;
}

.paragraph__word > span,
.paragraph__space {
  position: relative;

  &.is-done {
    color: var(--brand-green);
  }

  &.is-current {
    color: var(--brand-ink);

    &::after {
      position: absolute;
      inset-inline: 0;
      inset-block-end: 1px;
      block-size: 3px;
      border-radius: 2px;
      background: var(--brand-blue);
      content: "";
      animation: caret-blink 1s steps(2) infinite;
    }
  }

  &.is-wrong {
    color: var(--brand-red);
    animation: letter-nope 0.28s ease;

    &::after {
      background: var(--brand-red);
    }
  }
}

// A wrong space: a soft red block where the space is
.paragraph__space {
  &.is-wrong {
    border-radius: 3px;
    background: var(--brand-red-soft);
  }
}

@keyframes caret-blink {
  50% {
    opacity: 0;
  }
}

@keyframes letter-nope {
  25% {
    transform: translateX(-3px);
  }

  75% {
    transform: translateX(3px);
  }
}

// Short screens (e.g. iPhone SE): a little smaller, so the fight and the keyboard fit
@media (hover: none) and (pointer: coarse) and (max-height: 720px) {
  .paragraph {
    font-size: 17px;
  }
}

// Very short screens (old small phones): two lines show (the box still follows the typing)
@media (hover: none) and (pointer: coarse) and (max-height: 660px) {
  .paragraph {
    max-block-size: calc(2 * 1.65em);
  }
}

@media (prefers-reduced-motion: reduce) {
  .paragraph__word > span,
  .paragraph__space {
    animation: none !important;
  }
}
</style>
