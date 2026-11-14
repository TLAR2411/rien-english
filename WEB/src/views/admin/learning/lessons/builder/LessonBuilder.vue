<script setup>
import { useI18n } from "vue-i18n";
import StatusChip from "@/components/learning/StatusChip.vue";
import { RECOMMENDED_EXAMPLES, RECOMMENDED_QUESTIONS, RECOMMENDED_VOCABULARY_WORDS, RECOMMENDED_WORDS, SKILLS, findOption } from "@/constants/learning";
import { builderParts } from "@/constants/lessonBuilder";
import { LESSON_FIELDS, useLessonAutosave } from "@/composables/useLessonAutosave";
import { useFitToScreen } from "@/composables/useFitToScreen";
import { useDisplay } from "vuetify";
import { api } from "@/utils/api";
import BuilderStepList from "./BuilderStepList.vue";
import DetailsDialog from "./DetailsDialog.vue";
import LivePreview from "./LivePreview.vue";
import { stepState } from "./stepState";
import AudioStep from "./steps/AudioStep.vue";
import ExamplesStep from "./steps/ExamplesStep.vue";
import PublishStep from "./steps/PublishStep.vue";
import QuizStep from "./steps/QuizStep.vue";
import SampleStep from "./steps/SampleStep.vue";
import TextStep from "./steps/TextStep.vue";
import WordsStep from "./steps/WordsStep.vue";
import WritingStep from "./steps/WritingStep.vue";

/**
 * The lesson builder: one lesson, step by step.
 * Left: "Title & level" and the steps in 3 parts (Teach → Practice → Publish),
 * each with ✓ when done. Middle: the open step (?step=…), "Back" / "Next step".
 * Right: the live student view — beside the step on very wide screens (so the editor
 * keeps its room), else a panel that opens with "Student view".
 * Everything saves by itself (useLessonAutosave): no Save button.
 */
const props = defineProps({
  lessonId: { type: [Number, String], required: true },
});

const { t } = useI18n();
const route = useRoute();
const router = useRouter();

const STEP_COMPONENTS = {
  text: TextStep,
  examples: ExamplesStep,
  words: WordsStep,
  audio: AudioStep,
  sample: SampleStep,
  quiz: QuizStep,
  writing: WritingStep,
  publish: PublishStep,
};

// ---- The lesson (form) and the counts that tick steps off ----
const lesson = ref(null);
const counts = ref({ examples_count: 0, words_count: 0, questions_count: 0 });
const isLoading = ref(true);
const autosave = useLessonAutosave(() => props.lessonId, lesson);

const loadCounts = async () => {
  const data = (await api.get(`admin/lessons/${props.lessonId}`)).data.data;
  counts.value = { examples_count: data.examples_count ?? 0, words_count: data.words_count ?? 0, questions_count: data.questions_count ?? 0 };
  return data;
};

onMounted(async () => {
  try {
    const data = await loadCounts();
    lesson.value = {
      id: data.id,
      course: data.course,
      ...Object.fromEntries(LESSON_FIELDS.map((key) => [key, data[key] ?? null])),
      checklist: [...(data.checklist ?? [])],
    };
    await nextTick();
    autosave.reset();
  } finally {
    isLoading.value = false;
  }
});

// ---- Steps ----
const withCounts = computed(() => (lesson.value ? { ...lesson.value, ...counts.value } : null));
const parts = computed(() =>
  lesson.value
    ? builderParts(lesson.value.skill).map((part) => ({
        ...part,
        steps: part.steps.map((step) => ({ ...step, state: stepState(step.key, withCounts.value), note: noteFor(step.key) })),
      }))
    : [],
);
const steps = computed(() => parts.value.flatMap((part) => part.steps));

// "have / recommended" beside the steps that count things (e.g. examples 3 / 8)
const noteFor = (key) => {
  const words = lesson.value?.skill === "vocabulary" ? RECOMMENDED_VOCABULARY_WORDS : RECOMMENDED_WORDS;
  return (
    {
      examples: `${counts.value.examples_count} / ${RECOMMENDED_EXAMPLES.min}`,
      words: `${counts.value.words_count} / ${words.min}`,
      quiz: `${counts.value.questions_count} / ${RECOMMENDED_QUESTIONS.min}`,
    }[key] ?? null
  );
};

const stepKey = computed(() => {
  const asked = steps.value.find((step) => step.key === route.query.step);
  return (asked ?? steps.value.find((step) => step.state !== "done") ?? steps.value[0])?.key ?? null;
});
const stepIndex = computed(() => steps.value.findIndex((step) => step.key === stepKey.value));
const step = computed(() => steps.value[stepIndex.value] ?? null);
const prevStep = computed(() => steps.value[stepIndex.value - 1] ?? null);
const nextStep = computed(() => steps.value[stepIndex.value + 1] ?? null);
const partOf = computed(() => parts.value.find((part) => part.steps.some((item) => item.key === stepKey.value)));

const goTo = async (key) => {
  await autosave.flush();
  router.replace({ query: { ...route.query, step: key } });
};
// Tables (examples, words, questions) save on their own: count again when leaving their step
watch(stepKey, (key, old) => ["examples", "words", "quiz"].includes(old) && loadCounts());

// ---- Header ----
const isDetailsOpen = ref(false);
const SAVE_STATES = {
  saved: { icon: "tabler-circle-check", color: "success", text: "All changes saved" },
  waiting: { icon: "tabler-pencil", color: "secondary", text: "Editing…" },
  saving: { icon: "tabler-loader-2", color: "secondary", text: "Saving…" },
  error: { icon: "tabler-alert-triangle", color: "error", text: "Not saved" },
};
const saveState = computed(() => SAVE_STATES[autosave.state.value]);

// Big screens: the step list and the step's frame stay still, only the step's inside scrolls
const { box: frameBox, isFit, height: frameHeight } = useFitToScreen({ minHeight: 480 });

// ---- Live student view ----
const { xlAndUp } = useDisplay();
const isPreviewOpen = ref(xlAndUp.value);
const previewBeside = computed(() => isPreviewOpen.value && xlAndUp.value);
// Load examples, words and questions again after they change
const previewKey = computed(() => JSON.stringify(counts.value));
</script>

<template>
  <VProgressLinear v-if="isLoading" indeterminate color="primary" />

  <div v-else-if="lesson" class="builder">
    <!-- Top: the lesson, its status and the save state -->
    <div class="builder__top">
      <div class="d-flex align-center flex-wrap gap-2 min-w-0">
        <VBtn :to="{ name: 'admin-lessons' }" variant="text" icon size="small" :aria-label="t('Lessons')">
          <VIcon icon="tabler-arrow-left" />
        </VBtn>
        <h1 class="text-h5 font-weight-bold text-truncate mb-0">{{ lesson.title_en }}</h1>
        <StatusChip :status="lesson.status" />
        <span class="text-body-2 text-medium-emphasis">
          {{ lesson.course?.level?.code }} · {{ t(findOption(SKILLS, lesson.skill)?.title ?? lesson.skill) }}
        </span>
      </div>
      <div class="d-flex align-center gap-3">
      <VBtn
        :variant="isPreviewOpen ? 'tonal' : 'outlined'"
        size="small"
        prepend-icon="tabler-device-mobile"
        :aria-pressed="isPreviewOpen"
        @click="isPreviewOpen = !isPreviewOpen"
      >
        {{ t("Student view") }}
      </VBtn>
      <span class="builder__save" :class="`text-${saveState.color}`" role="status">
        <VIcon :icon="saveState.icon" size="18" :class="{ 'builder__spin': autosave.state.value === 'saving' }" />
        {{ t(saveState.text) }}<template v-if="autosave.state.value === 'error'">: {{ autosave.error.value }}</template>
      </span>
      </div>
    </div>

    <VRow>
      <!-- Steps -->
      <VCol cols="12" md="3" lg="2">
        <BuilderStepList :parts="parts" :current="stepKey" @select="goTo" @details="isDetailsOpen = true" />
      </VCol>

      <!-- The open step -->
      <VCol cols="12" md="9" lg="10" :xl="previewBeside ? 7 : 10">
        <div ref="frameBox" :style="{ height: isFit ? frameHeight : null }" class="builder__frame-box">
          <VCard flat border class="builder__frame">
            <div class="builder__head">
              <div class="d-flex align-center flex-wrap gap-2">
                <h2 class="text-h5 font-weight-bold mb-0">{{ t(step.title) }}</h2>
                <VChip size="x-small" color="primary" variant="tonal" label>
                  {{ t("Part {n} · {name}", { n: parts.indexOf(partOf) + 1, name: t(partOf?.title ?? "") }) }}
                </VChip>
                <VChip v-if="step.optional" size="x-small" variant="outlined" label>{{ t("optional") }}</VChip>
              </div>
              <p class="text-body-2 text-medium-emphasis mt-1 mb-0">{{ t(step.hint) }}</p>
            </div>
            <VDivider />

            <div class="builder__body">
              <component
                :is="STEP_COMPONENTS[step.key]"
                v-model:lesson="lesson"
                :counts="counts"
                @counts="loadCounts"
                @go="goTo"
                @published="autosave.reset()"
              />
            </div>

            <VDivider />
            <div class="builder__foot">
              <VBtn v-if="prevStep" variant="text" prepend-icon="tabler-arrow-left" @click="goTo(prevStep.key)">
                {{ t("Back") }}
              </VBtn>
              <span v-else />
              <VBtn v-if="nextStep" color="primary" append-icon="tabler-arrow-right" @click="goTo(nextStep.key)">
                {{ nextStep.key === "publish" ? t("Next: Check & publish") : t("Next step") }}
              </VBtn>
            </div>
          </VCard>
        </div>
      </VCol>

      <!-- Live student view, beside the step (big screens) -->
      <VCol v-if="previewBeside" cols="12" xl="3">
        <div :style="{ height: isFit ? frameHeight : null }">
          <LivePreview :lesson="lesson" :reload-key="previewKey" />
        </div>
      </VCol>
    </VRow>

    <!-- Other screens: the student view opens as a panel over the right side -->
    <VNavigationDrawer
      v-if="!xlAndUp"
      v-model="isPreviewOpen"
      location="end"
      temporary
      width="420"
      class="pa-4"
    >
      <LivePreview v-if="isPreviewOpen" :lesson="lesson" :reload-key="previewKey" />
    </VNavigationDrawer>

    <DetailsDialog v-model:lesson="lesson" v-model:is-dialog-visible="isDetailsOpen" />
  </div>
</template>

<style lang="scss" scoped>
.builder__top {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px 16px;
  margin-block-end: 16px;
}

.builder__save {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 14px;
}

.builder__spin {
  animation: builder-spin 1s linear infinite;
}

@keyframes builder-spin {
  to {
    transform: rotate(360deg);
  }
}

.builder__frame {
  display: flex;
  flex-direction: column;
  height: 100%;
}

.builder__head {
  padding: 14px 24px 12px;
}

// Only the step's inside scrolls (big screens); phones scroll the page
.builder__body {
  flex: 1 1 auto;
  min-height: 0;
  padding: 20px 24px;
  overflow-y: auto;
}

.builder__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 24px;
}
</style>
