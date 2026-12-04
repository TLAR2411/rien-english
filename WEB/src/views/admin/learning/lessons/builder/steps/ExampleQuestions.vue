<script setup>
import { useI18n } from "vue-i18n";
import { QUESTION_TYPES, findOption } from "@/constants/learning";
import { api } from "@/utils/api";
import { DRAFT_TYPES, bareWord, draftsFromExamples, toQuestion } from "@/utils/examplesToQuestions";

/**
 * "Make questions from examples" in the lesson builder's quiz.
 * Loads the lesson's example sentences and shows one draft question per sentence
 * (utils/examplesToQuestions.js). The teacher picks the ones to keep, the type
 * (fill in the blank / word order) and, for a blank, which word. Nothing is saved here:
 * "Add" emits the questions and QuizStep saves them.
 */
const props = defineProps({
  lessonId: { type: Number, required: true },
  questions: { type: Array, default: () => [] }, // the quiz's questions (examples already used are not picked)
  isAdding: { type: Boolean, default: false },
});
const emit = defineEmits(["add", "close"]);
const { t } = useI18n();

const drafts = ref([]);
const isLoading = ref(true);

onMounted(async () => {
  try {
    const res = await api.get(`admin/lessons/${props.lessonId}/examples`, { params: { limit: 100 } });
    drafts.value = draftsFromExamples(res.data.data.data, props.questions);
  } finally {
    isLoading.value = false;
  }
});

const typeButtons = DRAFT_TYPES.map((value) => ({ value, ...findOption(QUESTION_TYPES, value) }));
const picked = computed(() => drafts.value.filter((draft) => draft.picked));

const add = () => emit("add", picked.value.map(toQuestion));
</script>

<template>
  <VCard variant="outlined" class="mb-4">
    <VCardText>
      <p class="text-body-1 font-weight-bold mb-1">{{ t("Make questions from examples") }}</p>
      <p class="text-body-2 text-medium-emphasis mb-3">
        {{ t("Each example sentence becomes a question. Pick the ones you want. For a blank, tap the word students must write.") }}
      </p>

      <VProgressLinear v-if="isLoading" indeterminate color="primary" />

      <p v-else-if="!drafts.length" class="text-body-2 text-medium-emphasis mb-0">
        {{ t("No example sentences yet. Add them in the Examples step first.") }}
      </p>

      <div v-else class="example-questions">
        <div v-for="draft in drafts" :key="draft.id" class="example-questions__row" :class="{ 'is-off': !draft.picked }">
          <VCheckbox v-model="draft.picked" density="compact" hide-details class="flex-grow-0" :aria-label="draft.sentence" />

          <div class="min-w-0 flex-grow-1">
            <VBtnToggle v-model="draft.type" mandatory density="compact" variant="outlined" divided class="mb-2" :disabled="!draft.picked">
              <VBtn v-for="type in typeButtons" :key="type.value" :value="type.value" size="small" :prepend-icon="type.icon">
                {{ t(type.title) }}
              </VBtn>
            </VBtnToggle>

            <!-- Fill in the blank: tap a word to make it the blank -->
            <div v-if="draft.type === 'fill_blank'" class="d-flex flex-wrap gap-1">
              <VChip
                v-for="(word, index) in draft.words"
                :key="index"
                size="small"
                label
                :color="index === draft.blank ? 'primary' : undefined"
                :variant="index === draft.blank ? 'flat' : 'outlined'"
                :disabled="!draft.picked || !bareWord(word)"
                @click="draft.blank = index"
              >
                {{ word }}
              </VChip>
            </div>
            <p v-else class="text-body-1 mb-0">{{ draft.sentence }}</p>

            <p v-if="draft.translationKm" class="text-body-2 text-medium-emphasis mt-1 mb-0">{{ draft.translationKm }}</p>
            <p v-if="draft.isUsed" class="text-body-2 text-warning mt-1 mb-0">{{ t("Already in the quiz") }}</p>
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap gap-2 mt-4">
        <VBtn color="primary" prepend-icon="tabler-plus" :disabled="!picked.length" :loading="isAdding" @click="add">
          {{ t("Add {count} questions", { count: picked.length }) }}
        </VBtn>
        <VBtn variant="text" @click="emit('close')">{{ t("Cancel") }}</VBtn>
      </div>
    </VCardText>
  </VCard>
</template>

<style lang="scss" scoped>
.example-questions__row {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding-block: 12px;
  border-block-end: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));

  &:last-child {
    border-block-end: none;
  }

  &.is-off {
    opacity: 0.55;
  }
}
</style>
