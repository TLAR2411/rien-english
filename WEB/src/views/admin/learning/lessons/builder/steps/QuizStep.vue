<script setup>
import { useI18n } from "vue-i18n";
import { QUESTION_TYPES, RECOMMENDED_QUESTIONS, findOption } from "@/constants/learning";
import { useDialog } from "@/composables/useDialog";
import hasPermission from "@/utils/hasPermission";
import { api } from "@/utils/api";
import { PASTE_EXAMPLE, PASTE_FORMATS, parseQuestionLines } from "@/utils/pasteQuestions";
import QuestionFields from "@/views/admin/learning/lessons/quiz/QuestionFields.vue";
import { emptyQuestion } from "@/views/admin/learning/lessons/quiz/emptyQuestion";
import { toSave } from "@/views/admin/learning/lessons/quiz/smartTypes";
import ExampleQuestions from "@/views/admin/learning/lessons/builder/steps/ExampleQuestions.vue";

/**
 * The lesson builder's quiz: questions as cards on the page (no pop-ups).
 * - The "New question" card is always at the bottom: fill it in, "Add question",
 *   and the next empty one is ready (same type as the last).
 * - A card: Edit (opens in place), Duplicate, move up / down, Delete.
 * - "Paste many": one question per line, any type with a tag like TF: (utils/pasteQuestions.js).
 * - "From examples": draft questions from the lesson's example sentences (ExampleQuestions.vue).
 * The quiz itself is made with the first question. Pass score and time limit save by themselves.
 * Emits "counts" after questions change (the builder ticks the step off).
 */
const lesson = defineModel("lesson", { type: Object, required: true });
const emit = defineEmits(["counts"]);

const { t } = useI18n();
const { showDialog } = useDialog();
const canEdit = hasPermission("edit-quizzes");

const quiz = ref(null);
const questions = ref([]);
const isLoading = ref(true);
const busyId = ref(null); // the card being saved / moved / deleted
const error = ref("");

const quizUrl = computed(() => `admin/lessons/${lesson.value.id}/quiz`);
const firstError = (e) => {
  const data = e?.response?.data;
  return t((data?.errors ? Object.values(data.errors)[0]?.[0] : null) ?? data?.message ?? "Something went wrong. Please try again.");
};

// ---- Load ----
const loadQuestions = async () => {
  questions.value = quiz.value
    ? (await api.get(`admin/quizzes/${quiz.value.id}/questions`, { params: { limit: 100 } })).data.data.data
    : [];
};
onMounted(async () => {
  try {
    quiz.value = (await api.get(quizUrl.value)).data.data ?? null;
    settings.value = { pass_score: quiz.value?.pass_score ?? 70, time_limit_minutes: quiz.value?.time_limit_minutes ?? null };
    await loadQuestions();
  } finally {
    isLoading.value = false;
  }
});

// ---- Settings (save by themselves) ----
const settings = ref({ pass_score: 70, time_limit_minutes: null });
const saveQuiz = async () => {
  const res = await api.put(
    quizUrl.value,
    {
      title: quiz.value?.title ?? `${lesson.value.title_en} — Quiz`,
      pass_score: Number(settings.value.pass_score) || 70,
      time_limit_minutes: Number(settings.value.time_limit_minutes) || null,
    },
    { silent: true },
  );
  quiz.value = res.data.data;
  return quiz.value;
};
let settingsTimer = null;
watch(
  settings,
  () => {
    if (!quiz.value) return;
    clearTimeout(settingsTimer);
    settingsTimer = setTimeout(() => saveQuiz().catch((e) => (error.value = firstError(e))), 800);
  },
  { deep: true },
);

const changed = () => emit("counts");

// ---- New question ----
const newForm = ref(emptyQuestion());
const newFields = ref(null);
const isAdding = ref(false);

const create = async (question) => {
  if (!quiz.value) await saveQuiz();
  const res = await api.post(`admin/quizzes/${quiz.value.id}/questions`, question, { silent: true });
  questions.value.push(res.data.data);
};

/** "Add question" or Ctrl / ⌘ + Enter: saves it, then the next empty one is ready with the cursor in it. */
const addQuestion = async () => {
  error.value = "";
  if (!newFields.value.check()) return;
  isAdding.value = true;
  try {
    await create(toSave(newForm.value));
    newForm.value = emptyQuestion(newForm.value.type);
    changed();
    await nextTick();
    newFields.value?.focus();
  } catch (e) {
    error.value = firstError(e);
  } finally {
    isAdding.value = false;
  }
};

// ---- A card: edit in place (saves by itself), duplicate, move, delete ----
const editing = ref(null); // { id, form }
const editFields = ref([]); // a ref inside v-for is a list (only one card is edited at a time)
const saveState = ref(""); // "" | "saving" | "saved"
const SAVE_DELAY = 1000;
let saveTimer = null;
let lastSaved = ""; // what the API has for the open card (JSON), to skip saves with no change
let saving = Promise.resolve(); // saves run one after the other

const saveNow = async () => {
  const current = editing.value;
  const body = current && JSON.stringify(toSave(current.form));
  if (!current || body === lastSaved) return true;
  saveState.value = "saving";
  try {
    const res = await api.put(`admin/questions/${current.id}`, JSON.parse(body), { silent: true });
    lastSaved = body;
    const index = questions.value.findIndex((item) => item.id === current.id);
    if (index !== -1) questions.value.splice(index, 1, res.data.data);
    saveState.value = "saved";
    return true;
  } catch (e) {
    error.value = firstError(e);
    saveState.value = "";
    return false;
  }
};
/** Saves the open card when it has changed → true when the API has the latest version. */
const saveEdit = () => {
  clearTimeout(saveTimer);
  return (saving = saving.then(saveNow));
};

// Typing: save a moment after the last change, only when the question is complete (no red messages while typing)
watch(
  () => editing.value?.form,
  () => {
    clearTimeout(saveTimer);
    if (editing.value) saveTimer = setTimeout(() => editFields.value[0]?.isReady() && saveEdit(), SAVE_DELAY);
  },
  { deep: true },
);

// Leaving the card (focus goes outside it): save straight away
const leaveCard = (event) => {
  if (!event.currentTarget.contains(event.relatedTarget) && editFields.value[0]?.isReady()) saveEdit();
};

/** "Done" (or before opening another card): saves and closes. Stays open and shows why when something is missing. */
const finishEdit = async () => {
  if (!editing.value) return true;
  if (!editFields.value[0]?.check() || !(await saveEdit())) return false;
  editing.value = null;
  saveState.value = "";
  return true;
};

const startEdit = async (question) => {
  if (!(await finishEdit())) return;
  const form = structuredClone(toRaw(question));
  lastSaved = JSON.stringify(toSave(form));
  editing.value = { id: question.id, form };
  await nextTick();
  editFields.value[0]?.focus();
};

// Ctrl / ⌘ + Enter in an open card: done, then on to the new question
const finishAndNext = async () => {
  if (await finishEdit()) newFields.value?.focus();
};

onBeforeUnmount(() => editFields.value[0]?.isReady() && saveEdit());

const isMac = typeof navigator !== "undefined" && /Mac|iPhone|iPad/.test(navigator.platform);
const addShortcut = isMac ? "⌘ + Enter" : "Ctrl + Enter";

const duplicate = async (question) => {
  busyId.value = question.id;
  try {
    const { id, sort_order, ...copy } = structuredClone(toRaw(question));
    await create({ ...copy, options: copy.options.map(({ text, is_correct }) => ({ text, is_correct })) });
    changed();
  } catch (e) {
    error.value = firstError(e);
  } finally {
    busyId.value = null;
  }
};

const move = async (question, direction) => {
  busyId.value = question.id;
  try {
    await api.patch(`admin/questions/${question.id}/move`, { direction }, { silent: true });
    await loadQuestions();
  } finally {
    busyId.value = null;
  }
};

// ---- Drag to reorder (mouse; touch screens keep the up / down arrows) ----
const dragging = ref(null); // { id, from }

const dragStart = (question, index, event) => {
  dragging.value = { id: question.id, from: index };
  event.dataTransfer.effectAllowed = "move";
  event.dataTransfer.setData("text/plain", String(question.id)); // Firefox drags only with data
  const card = event.target.closest(".quiz-step__card");
  if (card) event.dataTransfer.setDragImage(card, 24, 24);
};

// The list changes while dragging, so the teacher sees the new place before letting go
const dragOver = (index) => {
  if (!dragging.value) return;
  const from = questions.value.findIndex((item) => item.id === dragging.value.id);
  if (from === index) return;
  const [item] = questions.value.splice(from, 1);
  questions.value.splice(index, 0, item);
};

const dragEnd = async () => {
  const drag = dragging.value;
  dragging.value = null;
  const to = drag ? questions.value.findIndex((item) => item.id === drag.id) : -1;
  if (to === -1 || to === drag.from) return;
  busyId.value = drag.id;
  try {
    await api.patch(`admin/questions/${drag.id}/move`, { position: to + 1 }, { silent: true });
  } catch (e) {
    error.value = firstError(e);
    await loadQuestions();
  } finally {
    busyId.value = null;
  }
};

const remove = async (question) => {
  const ok = await showDialog({ title: t("Delete this question?"), icon: "delete", confirmColor: "error", confirmText: t("Delete") });
  if (!ok) return;
  busyId.value = question.id;
  if (editing.value?.id === question.id) {
    clearTimeout(saveTimer);
    editing.value = null;
  }
  try {
    await api.delete(`admin/questions/${question.id}`, { silent: true });
    questions.value = questions.value.filter((item) => item.id !== question.id);
    changed();
  } catch (e) {
    error.value = firstError(e);
  } finally {
    busyId.value = null;
  }
};

// ---- Paste many ----
const isPasteOpen = ref(false);
const pasteText = ref("");
const parsed = computed(() => parseQuestionLines(pasteText.value));
const pasteErrors = computed(() => parsed.value.filter((row) => row.error));
const pasteReady = computed(() => parsed.value.filter((row) => row.question));
const isPasting = ref(false);

/** Saves several questions one after the other (paste many, from examples). True when all were saved. */
const addMany = async (list) => {
  isPasting.value = true;
  error.value = "";
  try {
    for (const question of list) await create(question);
    return true;
  } catch (e) {
    error.value = firstError(e);
    return false;
  } finally {
    isPasting.value = false;
    changed();
  }
};

const addPasted = async () => {
  if (!(await addMany(pasteReady.value.map((row) => row.question)))) return;
  pasteText.value = "";
  isPasteOpen.value = false;
};

// ---- From examples ----
const isFromExamplesOpen = ref(false);
const addFromExamples = async (list) => {
  if (await addMany(list)) isFromExamplesOpen.value = false;
};
const togglePanel = (panel) => {
  isPasteOpen.value = panel === "paste" && !isPasteOpen.value;
  isFromExamplesOpen.value = panel === "examples" && !isFromExamplesOpen.value;
};

// ---- Showing a card ----
const typeOf = (question) => findOption(QUESTION_TYPES, question.type);
const isTyped = (question) => typeOf(question)?.answer === "typed";
const enough = computed(() => questions.value.length >= RECOMMENDED_QUESTIONS.min);
</script>

<template>
  <VProgressLinear v-if="isLoading" indeterminate color="primary" />

  <div v-else class="quiz-step">
    <!-- Count, settings, paste many -->
    <div class="quiz-step__bar">
      <VChip :color="enough ? 'success' : 'warning'" variant="tonal" label>
        {{ t("{count} of {min}–{max} recommended", { count: questions.length, ...RECOMMENDED_QUESTIONS }) }}
      </VChip>
      <div class="d-flex align-center flex-wrap gap-3">
        <AppTextField
          v-if="quiz"
          v-model="settings.pass_score"
          label="Pass score"
          type="number"
          min="1"
          max="100"
          suffix="%"
          density="compact"
          class="quiz-step__setting"
          :disabled="!canEdit"
        />
        <AppTextField
          v-if="quiz"
          v-model="settings.time_limit_minutes"
          label="Time limit"
          type="number"
          min="1"
          :suffix="t('min')"
          :placeholder="t('No limit')"
          density="compact"
          class="quiz-step__setting"
          :disabled="!canEdit"
        />
        <VBtn v-if="canEdit" variant="outlined" prepend-icon="tabler-wand" @click="togglePanel('examples')">
          {{ t("From examples") }}
        </VBtn>
        <VBtn v-if="canEdit" variant="outlined" prepend-icon="tabler-clipboard-text" @click="togglePanel('paste')">
          {{ t("Paste many") }}
        </VBtn>
      </div>
    </div>

    <VAlert v-if="error" type="error" variant="tonal" density="compact" closable class="mb-4" @click:close="error = ''">
      {{ error }}
    </VAlert>

    <!-- From examples -->
    <ExampleQuestions
      v-if="isFromExamplesOpen"
      :lesson-id="lesson.id"
      :questions="questions"
      :is-adding="isPasting"
      @add="addFromExamples"
      @close="isFromExamplesOpen = false"
    />

    <!-- Paste many -->
    <VCard v-if="isPasteOpen" variant="outlined" class="mb-4">
      <VCardText>
        <p class="text-body-1 font-weight-bold mb-1">{{ t("Paste many questions") }}</p>
        <p class="text-body-2 text-medium-emphasis mb-2">
          {{ t("One question per line. Split the answers with {'|'} and put * before the right one. Start the line with a tag for other types. After {'|'}{'|'} write the reason in English, then {'|'}{'|'} the reason in Khmer.") }}
        </p>
        <ul class="quiz-step__formats text-body-2 mb-3">
          <li v-for="format in PASTE_FORMATS" :key="format.type">
            <span class="quiz-step__format-type">{{ t(findOption(QUESTION_TYPES, format.type).title) }}</span>
            <code>{{ format.sample }}</code>
          </li>
        </ul>
        <AppTextarea v-model="pasteText" rows="5" auto-grow :placeholder="PASTE_EXAMPLE" class="quiz-step__paste" />
        <ul v-if="pasteErrors.length" class="text-error text-body-2 mt-2 mb-0 ps-4">
          <li v-for="row in pasteErrors" :key="row.line">
            {{ t("Line {n}", { n: row.line }) }}: {{ t(row.error, row.params) }}
          </li>
        </ul>
        <div class="d-flex flex-wrap gap-2 mt-3">
          <VBtn color="primary" :disabled="!pasteReady.length || pasteErrors.length > 0" :loading="isPasting" @click="addPasted">
            {{ t("Add {count} questions", { count: pasteReady.length }) }}
          </VBtn>
          <VBtn variant="text" @click="isPasteOpen = false">{{ t("Cancel") }}</VBtn>
        </div>
      </VCardText>
    </VCard>

    <!-- The questions -->
    <VCard
      v-for="(question, index) in questions"
      :key="question.id"
      variant="outlined"
      class="quiz-step__card mb-3"
      :class="{ 'quiz-step__card--dragging': dragging?.id === question.id }"
      :loading="busyId === question.id"
      @dragover.prevent="dragOver(index)"
      @drop.prevent
    >
      <!-- Editing in place -->
      <VCardText
        v-if="editing?.id === question.id"
        @focusout="leaveCard"
        @keydown.enter.ctrl.prevent="finishAndNext"
        @keydown.enter.meta.prevent="finishAndNext"
      >
        <QuestionFields ref="editFields" v-model="editing.form" />
        <div class="d-flex flex-wrap align-center gap-3 mt-2">
          <VBtn color="primary" prepend-icon="tabler-check" @click="finishEdit">{{ t("Done") }}</VBtn>
          <span v-if="saveState === 'saving'" class="text-body-2 text-medium-emphasis">{{ t("Saving…") }}</span>
          <span v-else-if="saveState === 'saved'" class="text-body-2 text-success">{{ t("Saved ✓") }}</span>
          <span v-else class="text-body-2 text-medium-emphasis">{{ t("Changes save by themselves.") }}</span>
        </div>
      </VCardText>

      <VCardText v-else>
        <div class="d-flex align-start justify-space-between gap-3">
          <div class="d-flex align-baseline gap-3 min-w-0">
            <span
              v-if="canEdit"
              class="quiz-step__handle"
              draggable="true"
              :title="t('Drag to move')"
              @dragstart="dragStart(question, index, $event)"
              @dragend="dragEnd"
            >
              <VIcon icon="tabler-grip-vertical" size="18" />
            </span>
            <span class="text-body-1 font-weight-bold text-medium-emphasis">{{ index + 1 }}</span>
            <div class="min-w-0">
              <p class="text-body-1 font-weight-medium mb-1 text-wrap">{{ question.prompt }}</p>
              <VChip size="x-small" label :prepend-icon="typeOf(question)?.icon">{{ t(typeOf(question)?.title ?? question.type) }}</VChip>
            </div>
          </div>
          <div v-if="canEdit" class="d-flex flex-shrink-0">
            <VBtn icon variant="text" size="small" :aria-label="t('Edit')" @click="startEdit(question)"><VIcon icon="tabler-pencil" size="18" /></VBtn>
            <VBtn icon variant="text" size="small" :aria-label="t('Duplicate')" @click="duplicate(question)"><VIcon icon="tabler-copy" size="18" /></VBtn>
            <VBtn icon variant="text" size="small" class="quiz-step__arrow" :aria-label="t('Move up')" :disabled="index === 0" @click="move(question, 'up')"><VIcon icon="tabler-arrow-up" size="18" /></VBtn>
            <VBtn icon variant="text" size="small" class="quiz-step__arrow" :aria-label="t('Move down')" :disabled="index === questions.length - 1" @click="move(question, 'down')"><VIcon icon="tabler-arrow-down" size="18" /></VBtn>
            <VBtn icon variant="text" size="small" color="error" :aria-label="t('Delete')" @click="remove(question)"><VIcon icon="tabler-trash" size="18" /></VBtn>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3 ps-7">
          <template v-for="option in question.options" :key="option.id">
            <VChip
              v-if="isTyped(question) || option.is_correct"
              size="small"
              color="success"
              variant="tonal"
              prepend-icon="tabler-check"
            >
              {{ option.text }}
            </VChip>
            <VChip v-else size="small" variant="outlined">{{ option.text }}</VChip>
          </template>
        </div>
        <p v-if="question.explanation || question.explanation_km" class="text-body-2 text-medium-emphasis mt-2 mb-0 ps-7">
          {{ t("Why") }}: {{ question.explanation }}<template v-if="question.explanation_km"> · {{ question.explanation_km }}</template>
        </p>
      </VCardText>
    </VCard>

    <p v-if="!questions.length" class="text-body-2 text-medium-emphasis mb-4">
      {{ t("No questions yet. Add the first one below, or paste many at once.") }}
    </p>

    <!-- New question: always ready at the bottom -->
    <VCard v-if="canEdit" variant="outlined" class="quiz-step__new">
      <VCardText @keydown.enter.ctrl.prevent="addQuestion" @keydown.enter.meta.prevent="addQuestion">
        <p class="text-body-1 font-weight-bold mb-2">{{ t("New question") }}</p>
        <QuestionFields ref="newFields" v-model="newForm" />
        <div class="d-flex flex-wrap align-center gap-3 mt-2">
          <VBtn color="primary" prepend-icon="tabler-plus" :loading="isAdding" @click="addQuestion">
            {{ t("Add question") }}
          </VBtn>
          <span class="text-body-2 text-medium-emphasis">{{ t("or press {keys}", { keys: addShortcut }) }}</span>
        </div>
      </VCardText>
    </VCard>
  </div>
</template>

<style lang="scss" scoped>
.quiz-step__bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-block-end: 16px;
}

.quiz-step__setting {
  width: 130px;
}

.quiz-step__formats {
  display: grid;
  gap: 4px;
  padding: 0;
  list-style: none;

  li {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 12px;
  }

  code {
    font-family: ui-monospace, Menlo, monospace;
    font-size: 13px;
    color: rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity));
  }
}

.quiz-step__format-type {
  min-width: 130px;
  color: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
}

.quiz-step__paste :deep(textarea) {
  font-family: ui-monospace, Menlo, monospace;
  font-size: 14px;
}

.quiz-step__handle {
  align-self: center;
  color: rgba(var(--v-theme-on-surface), var(--v-disabled-opacity));
  cursor: grab;
  margin-inline-end: -8px;

  &:hover {
    color: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
  }
}

.quiz-step__card--dragging {
  opacity: 0.5;
}

// Mouse: drag the handle. Touch screens (no drag): the up / down arrows.
@media (pointer: fine) {
  .quiz-step__arrow {
    display: none;
  }
}

@media (pointer: coarse) {
  .quiz-step__handle {
    display: none;
  }
}

.quiz-step__new {
  border-width: 2px;
  border-color: rgba(var(--v-theme-primary), 0.35);
}
</style>
