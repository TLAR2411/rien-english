<script setup>
import { hasKhmerText, normalizeAnswer } from "@/constants/games";

/**
 * The question to answer in Typing Fight "Question" mode (T87): the question, its 3 answers and
 * what the student typed. While typing, the letters typed show in blue on the answers that still fit;
 * the others fade. After the answer: the right one turns green (✓), a wrong one red (✗), and a line
 * says what happened.
 *
 * fight = useQuestionFight(); emits "retry" when the answer could not be checked (internet).
 */
const props = defineProps({
  fight: { type: Object, required: true },
});
defineEmits(["retry"]);

const { t } = useI18n({ useScope: "global" });

const question = computed(() => props.fight.question.value);
const status = computed(() => props.fight.status.value);
const typed = computed(() => props.fight.typed.value);
const shown = computed(() => props.fight.shown);

// Khmer in the question (a teacher may write "ផ្លែស្វាយ in English?"): the Khmer font
const hasKhmer = computed(() => hasKhmerText(question.value?.question));

/** How an answer looks: fits what was typed, faded, sent, right ✓ or wrong ✗. */
const stateOf = (answer, i) => {
  if (status.value === "shown") {
    if (answer === shown.value.answer) return "is-right";
    return answer === shown.value.chosen ? "is-wrong" : "is-out";
  }
  if (status.value !== "ask") return normalizeAnswer(answer) === typed.value ? "is-chosen" : "is-out";
  if (!typed.value) return "";
  return props.fight.fitting.value.includes(i) ? "is-fit" : "is-out";
};

/** The letters typed so far, shown on an answer that still fits. */
const typedPart = (answer, i) =>
  status.value === "ask" && typed.value && props.fight.fitting.value.includes(i) ? answer.slice(0, typed.value.length) : "";

const message = computed(() => {
  if (status.value === "sending") return t("Checking...");
  if (status.value === "failed") return t("We could not check your answer. Check your internet.");
  if (status.value !== "shown") return "";
  if (shown.value.right) return t("Right! You hit the computer.");
  return shown.value.chosen === null ? t("Time is up! The right answer is:") : t("Wrong. The right answer is:");
});
</script>

<template>
  <div v-if="question" class="question">
    <p class="question__count">{{ $t("Question {n} / {all}", { n: fight.index.value + 1, all: fight.count.value }) }}</p>
    <p class="question__text" :class="{ 'site-km': hasKhmer }">{{ question.question }}</p>

    <ul class="answers" :aria-label="$t('Answers')">
      <li v-for="(answer, i) in question.answers" :key="`${fight.index.value}-${i}`" class="answer" :class="stateOf(answer, i)">
        <span class="answer__text"><b>{{ typedPart(answer, i) }}</b>{{ answer.slice(typedPart(answer, i).length) }}</span>
        <VIcon v-if="stateOf(answer, i) === 'is-right'" icon="tabler-check" size="18" class="answer__mark" />
        <VIcon v-else-if="stateOf(answer, i) === 'is-wrong'" icon="tabler-x" size="18" class="answer__mark" />
      </li>
    </ul>

    <!-- What the student typed, or what happened -->
    <p class="question__line" :class="status === 'shown' && (shown.right ? 'is-right' : 'is-wrong')" aria-live="polite">
      <template v-if="status === 'ask'">
        <span v-if="typed" class="question__typed" :class="{ 'is-nope': fight.you.wrong }">{{ typed }}<i class="question__caret" /></span>
        <span v-else class="question__hint" :class="{ 'is-nope': fight.you.wrong }">{{ $t("Type one of the answers") }}<i class="question__caret" /></span>
      </template>
      <template v-else>
        <span>{{ message }}</span>
        <b v-if="status === 'shown' && !shown.right">{{ shown.answer }}</b>
        <button v-if="status === 'failed'" type="button" class="question__retry" @click="$emit('retry')">{{ $t("Try again") }}</button>
      </template>
    </p>
  </div>
</template>

<style lang="scss" scoped>
.question {
  display: grid;
  gap: 8px;
  padding-block: 10px 8px;
}

.question__count {
  margin: 0;
  color: var(--brand-grey);
  font-size: 12px;
  font-weight: 600;
}

.question__text {
  margin: 0;
  font-size: clamp(17px, 4.6vw, 20px);
  font-weight: 700;
  line-height: 1.35;
}

// The 3 answers side by side (they wrap on two lines when long)
.answers {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.answer {
  position: relative;
  display: grid;
  place-items: center;
  min-block-size: 46px;
  padding: 6px 8px;
  border: 1.5px solid var(--brand-line);
  border-radius: 12px;
  background: var(--brand-bg);
  color: var(--brand-ink);
  font-size: 16px;
  font-weight: 600;
  line-height: 1.2;
  overflow-wrap: anywhere;
  text-align: center;
  transition: opacity 0.15s, border-color 0.15s, background-color 0.15s;

  b {
    color: var(--brand-blue);
  }

  &.is-fit,
  &.is-chosen {
    border-color: var(--brand-blue);
  }

  &.is-out {
    opacity: 0.35;
  }

  &.is-right {
    border-color: var(--brand-green);
    background: var(--brand-green-soft);
    color: var(--brand-green-text);
    animation: answer-pop 0.3s ease;
  }

  &.is-wrong {
    border-color: var(--brand-red);
    background: var(--brand-red-soft);
    color: var(--brand-red-text);
  }
}

.answer__mark {
  position: absolute;
  inset-block-start: 3px;
  inset-inline-end: 4px;
}

.question__line {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: baseline;
  gap: 6px;
  min-block-size: 30px;
  margin: 0;
  color: var(--brand-grey);
  font-size: 15px;
  text-align: center;

  b {
    color: var(--brand-green-text);
    font-size: 18px;
  }

  &.is-right {
    color: var(--brand-green-text);
    font-weight: 700;
  }

  &.is-wrong {
    color: var(--brand-red-text);
  }
}

.question__typed {
  color: var(--brand-ink);
  font-size: 20px;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.question__typed,
.question__hint {
  &.is-nope {
    animation: nope 0.28s ease;
  }
}

.question__caret {
  display: inline-block;
  inline-size: 2px;
  block-size: 1.1em;
  margin-inline-start: 2px;
  background: var(--brand-blue);
  vertical-align: -0.15em;
  animation: caret-blink 1s steps(2) infinite;
}

.question__retry {
  padding: 2px 12px;
  border: 0;
  border-radius: 999px;
  background: var(--brand-blue);
  color: #fff;
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

@keyframes caret-blink {
  50% {
    opacity: 0;
  }
}

@keyframes nope {
  25% {
    transform: translateX(-4px);
  }

  75% {
    transform: translateX(4px);
  }
}

@keyframes answer-pop {
  50% {
    transform: scale(1.06);
  }
}

// Short screens (e.g. iPhone SE): a little tighter, so the fight and the keyboard fit
@media (hover: none) and (pointer: coarse) and (max-height: 720px) {
  .question {
    gap: 6px;
    padding-block: 6px 4px;
  }

  .question__text {
    font-size: 16px;
  }

  .answer {
    min-block-size: 40px;
    font-size: 15px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .question * {
    animation: none !important;
  }
}
</style>
