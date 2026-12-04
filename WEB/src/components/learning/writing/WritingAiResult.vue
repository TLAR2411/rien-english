<script setup>
import { computed } from "vue";

/**
 * The AI check of a writing (T35c): score, part scores, mistakes like a quiz
 * result (wrong → right + why), and the corrected text with the changes marked.
 * Used by the student (lesson page, My Writing) and the teacher (Writing Review).
 */
const props = defineProps({
  status: { type: String, default: null }, // checking | done | failed | null
  score: { type: Number, default: null },
  result: { type: Object, default: null },
  // Teacher view: no "your teacher will also review" line
  forTeacher: { type: Boolean, default: false },
});

const PARTS = [
  { key: "grammar", title: "Grammar" },
  { key: "vocabulary", title: "Vocabulary" },
  { key: "organisation", title: "Organisation" },
  { key: "task", title: "Task" },
];

const MISTAKE_TYPES = {
  grammar: "Grammar",
  spelling: "Spelling",
  punctuation: "Punctuation",
  word_choice: "Word choice",
};

const mistakes = computed(() => props.result?.mistakes ?? []);
const scoreColor = (value) => (value >= 80 ? "success" : value >= 50 ? "warning" : "error");

// Corrected text in pieces, the corrections marked (no v-html: the text comes from the AI)
const correctedPieces = computed(() => {
  const text = props.result?.corrected_text ?? "";
  const fixes = [...new Set(mistakes.value.map((m) => m.correction?.trim()).filter((c) => c && c.length > 1))]
    .sort((a, b) => b.length - a.length)
    .map((c) => c.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"));
  if (!text || !fixes.length) return [{ text, marked: false }];

  const pattern = new RegExp(`(${fixes.join("|")})`, "g");
  // split() with a group: even items = normal text, odd items = a correction
  return text
    .split(pattern)
    .map((part, index) => ({ text: part, marked: index % 2 === 1 }))
    .filter((piece) => piece.text);
});
</script>

<template>
  <!-- Checking -->
  <div v-if="status === 'checking'" class="ai ai--waiting">
    <VProgressCircular indeterminate size="22" width="2" color="primary" />
    <div>
      <p class="ai__title">{{ $t("AI is checking your writing…") }}</p>
      <p class="ai__muted">{{ $t("This takes about 30 seconds. You can stay on this page.") }}</p>
    </div>
  </div>

  <!-- Failed -->
  <div v-else-if="status === 'failed'" class="ai ai--waiting">
    <VIcon icon="tabler-robot-off" color="disabled" />
    <p class="ai__muted mb-0">
      {{ forTeacher ? $t("The AI could not check this writing.") : $t("The AI check is not available right now. Your teacher will still review your writing.") }}
    </p>
  </div>

  <!-- Done -->
  <section v-else-if="status === 'done' && result" class="ai">
    <header class="ai__header">
      <div class="ai__score">
        <strong :class="`text-${scoreColor(score ?? result.score)}`">{{ score ?? result.score }}</strong>
        <span>/ 100</span>
      </div>
      <div class="flex-grow-1">
        <p class="ai__title">
          <VIcon icon="tabler-sparkles" size="18" class="me-1" />{{ $t("AI check") }}
        </p>
        <p v-if="!forTeacher" class="ai__muted">{{ $t("A quick first check. Your teacher will also review it and give the final score.") }}</p>
        <p v-if="result.summary_km" class="ai__summary">{{ result.summary_km }}</p>
      </div>
    </header>

    <!-- Part scores -->
    <div class="ai__parts">
      <div v-for="part in PARTS" :key="part.key" class="ai__part">
        <div class="d-flex justify-space-between text-body-2 mb-1">
          <span>{{ $t(part.title) }}</span>
          <strong>{{ result.scores?.[part.key] ?? 0 }}</strong>
        </div>
        <VProgressLinear
          :model-value="result.scores?.[part.key] ?? 0"
          :color="scoreColor(result.scores?.[part.key] ?? 0)"
          rounded
          height="6"
        />
      </div>
    </div>

    <!-- Mistakes -->
    <p class="ai__label">
      {{ mistakes.length ? $t("Mistakes to fix ({count})", { count: mistakes.length }) : $t("No mistakes found. Well done!") }}
    </p>
    <ol v-if="mistakes.length" class="ai__mistakes">
      <li v-for="(mistake, index) in mistakes" :key="index" class="ai__mistake">
        <div class="d-flex flex-wrap align-center gap-2">
          <span class="ai__wrong">{{ mistake.original }}</span>
          <VIcon icon="tabler-arrow-right" size="16" class="text-medium-emphasis" />
          <span class="ai__right">{{ mistake.correction }}</span>
          <VChip size="x-small" variant="tonal" label>{{ $t(MISTAKE_TYPES[mistake.type] ?? "Grammar") }}</VChip>
        </div>
        <p v-if="mistake.explanation" class="ai__why">{{ mistake.explanation }}</p>
        <p v-if="mistake.explanation_km" class="ai__why ai__why--km">{{ mistake.explanation_km }}</p>
      </li>
    </ol>

    <!-- Corrected text -->
    <template v-if="result.corrected_text">
      <p class="ai__label">{{ $t("Your writing, corrected") }}</p>
      <p class="ai__corrected">
        <template v-for="(piece, index) in correctedPieces" :key="index">
          <mark v-if="piece.marked">{{ piece.text }}</mark>
          <template v-else>{{ piece.text }}</template>
        </template>
      </p>
    </template>

    <!-- Tips -->
    <div class="ai__tips">
      <div v-if="result.strengths?.length">
        <p class="ai__label">{{ $t("What you did well") }}</p>
        <ul>
          <li v-for="(tip, index) in result.strengths" :key="index">
            <VIcon icon="tabler-check" size="16" color="success" />{{ tip }}
          </li>
        </ul>
      </div>
      <div v-if="result.next_steps?.length">
        <p class="ai__label">{{ $t("Next time") }}</p>
        <ul>
          <li v-for="(tip, index) in result.next_steps" :key="index">
            <VIcon icon="tabler-arrow-up-right" size="16" color="primary" />{{ tip }}
          </li>
        </ul>
      </div>
    </div>
  </section>
</template>

<style lang="scss" scoped>
$muted: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
$line: rgba(var(--v-border-color), var(--v-border-opacity));

.ai {
  padding: 1.25rem 1.5rem;
  border: 1px solid $line;
  border-radius: 8px;
  background: rgb(var(--v-theme-surface));
}

.ai--waiting {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.ai__header {
  display: flex;
  align-items: flex-start;
  gap: 1.25rem;
}

.ai__score {
  flex: 0 0 auto;
  line-height: 1;

  strong {
    font-size: 2.5rem;
    font-weight: 700;
  }

  span {
    color: $muted;
  }
}

.ai__title {
  display: flex;
  align-items: center;
  margin: 0;
  font-size: 1.125rem;
  font-weight: 700;
}

.ai__muted {
  margin: 0.25rem 0 0;
  color: $muted;
  font-size: 0.9375rem;
}

.ai__summary {
  margin: 0.5rem 0 0;
  line-height: 1.7;
}

.ai__parts {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem 1.5rem;
  margin-block: 1.5rem;

  @media (min-width: 960px) {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}

.ai__label {
  margin: 1.5rem 0 0.625rem;
  font-size: 0.8125rem;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: $muted;
}

.ai__mistakes {
  margin: 0;
  padding: 0;
  list-style: none;
}

.ai__mistake {
  padding-block: 0.75rem;
  border-block-start: 1px solid $line;

  &:first-child {
    border-block-start: 0;
    padding-block-start: 0;
  }
}

.ai__wrong {
  color: rgb(var(--v-theme-error));
  text-decoration: line-through;
}

.ai__right {
  color: rgb(var(--v-theme-success));
  font-weight: 600;
}

.ai__why {
  margin: 0.375rem 0 0;
  font-size: 0.9375rem;
  line-height: 1.6;
}

.ai__why--km {
  margin-block-start: 0.125rem;
  color: $muted;
}

.ai__corrected {
  margin: 0;
  font-size: 1.0625rem;
  line-height: 1.8;
  white-space: pre-line;

  mark {
    padding: 0.05em 0.2em;
    border-radius: 3px;
    color: inherit;
    background: rgba(var(--v-theme-success), 0.16);
  }
}

.ai__tips {
  display: grid;
  gap: 0 2rem;

  @media (min-width: 600px) {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  ul {
    display: grid;
    gap: 0.375rem;
    margin: 0;
    padding: 0;
    list-style: none;
  }

  li {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    line-height: 1.6;

    .v-icon {
      flex: 0 0 auto;
      margin-block-start: 0.25rem;
    }
  }
}
</style>
