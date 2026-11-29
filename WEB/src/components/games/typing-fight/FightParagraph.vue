<script setup>
import { typedText } from "@/composables/games/useParagraphFight";

/**
 * The paragraph to type in Typing Fight "Paragraph" mode (T86). The student types the letters and
 * spaces (typedText); capitals and punctuation show as they are and count as typed with the letter
 * before them. Typed = green, the next key = dark with a blue line under it (red when it was wrong),
 * the rest grey. About three lines show; the box follows the line being typed.
 *
 * text = the paragraph from the server, pos = the next key in the typed text, wrong = the last key was wrong
 */
const props = defineProps({
  text: { type: String, required: true },
  pos: { type: Number, default: 0 },
  wrong: { type: Boolean, default: false },
});

const boxRef = ref(null);

/**
 * The paragraph as words and spaces: { space, chars: [{ ch, at, after }] }.
 * at = the place of this key in the typed text (null: punctuation, filled in by the game);
 * after = for punctuation, the typed key before it (it shows as typed once that key is).
 */
const tokens = computed(() => {
  const typed = typedText(props.text);
  const list = [];
  let at = 0;
  let last = -1;
  let word = null;
  for (const ch of props.text.replace(/\s+/g, " ").trim()) {
    if (ch === " ") {
      const isTyped = typed[at] === " ";
      list.push({ space: true, chars: [{ ch, at: isTyped ? at : null, after: last }] });
      if (isTyped) last = at++;
      word = null;
      continue;
    }
    if (!word) list.push((word = { space: false, chars: [] }));
    if (ch.toLowerCase() === typed[at] && /[a-z]/i.test(ch)) {
      word.chars.push({ ch, at, after: last });
      last = at++;
    } else word.chars.push({ ch, at: null, after: last });
  }
  return list;
});

const stateOf = ({ at, after }) => {
  if (at === null) return after < props.pos ? "is-done" : "";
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
  <p ref="boxRef" class="paragraph" :aria-label="text">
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
  color: var(--rien-grey);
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
    color: var(--rien-green);
  }

  &.is-current {
    color: var(--rien-ink);

    &::after {
      position: absolute;
      inset-inline: 0;
      inset-block-end: 1px;
      block-size: 3px;
      border-radius: 2px;
      background: var(--rien-blue);
      content: "";
      animation: caret-blink 1s steps(2) infinite;
    }
  }

  &.is-wrong {
    color: var(--rien-red);
    animation: letter-nope 0.28s ease;

    &::after {
      background: var(--rien-red);
    }
  }
}

// A wrong space: a soft red block where the space is
.paragraph__space {
  &.is-wrong {
    border-radius: 3px;
    background: var(--rien-red-soft);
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

@media (prefers-reduced-motion: reduce) {
  .paragraph__word > span,
  .paragraph__space {
    animation: none !important;
  }
}
</style>
