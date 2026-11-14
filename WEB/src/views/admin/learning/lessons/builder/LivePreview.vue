<script setup>
import { useI18n } from "vue-i18n";
import LessonView from "@/components/learning/student/LessonView.vue";
import QuizView from "@/components/learning/student/QuizView.vue";
import WritingTask from "@/components/learning/student/WritingTask.vue";
import { api } from "@/utils/api";
import { youtubeId } from "@/utils/youtube";

/**
 * The lesson builder's live preview: the lesson in a phone-size frame, as a
 * student sees it. The text fields follow the builder while the teacher types;
 * examples, words and quiz questions come from the API (`reloadKey` changes
 * after they are edited, so the preview loads them again).
 */
const props = defineProps({
  lesson: { type: Object, required: true },
  reloadKey: { type: String, default: "" },
});

const { t } = useI18n();
const saved = ref(null); // the student's copy from the API (examples, words, quiz)
const language = ref("km");

const load = async () => {
  try {
    saved.value = (await api.get(`admin/lessons/${props.lesson.id}/preview`)).data.data;
  } catch {
    saved.value = null;
  }
};
watch(() => props.reloadKey, load, { immediate: true });

// The saved lesson with the builder's text on top (live)
const LIVE_FIELDS = [
  "skill",
  "title_en",
  "title_km",
  "summary",
  "content",
  "content_km",
  "transcript",
  "audio_url",
  "writing_prompt",
  "checklist",
  "min_words",
  "max_words",
];
const shown = computed(() =>
  saved.value
    ? {
        ...saved.value,
        ...Object.fromEntries(LIVE_FIELDS.map((key) => [key, props.lesson[key]])),
        youtube_id: youtubeId(props.lesson.video_url) || null,
      }
    : null,
);
</script>

<template>
  <div class="live-preview">
    <div class="live-preview__bar">
      <span class="text-body-2 font-weight-medium">{{ t("Student view · live") }}</span>
      <VBtnToggle v-model="language" mandatory density="compact" variant="outlined" divided color="primary">
        <VBtn value="en" size="small">EN</VBtn>
        <VBtn value="km" size="small">ខ្មែរ</VBtn>
      </VBtnToggle>
    </div>

    <div class="live-preview__phone">
      <LessonView v-if="shown" :lesson="shown" :language="language" :fit-screen="false" compact show-transcript>
        <WritingTask
          v-if="shown.skill === 'writing'"
          :lesson="shown"
          :sample-answer="lesson.sample_answer"
          preview
          class="mb-6"
        />
        <QuizView v-if="shown.quiz?.questions?.length" :quiz="shown.quiz" preview />
      </LessonView>
      <VProgressLinear v-else indeterminate color="primary" />
    </div>
  </div>
</template>

<style lang="scss" scoped>
.live-preview {
  display: flex;
  flex-direction: column;
  gap: 10px;
  height: 100%;
}

.live-preview__bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

// A phone-size frame; only its inside scrolls
.live-preview__phone {
  flex: 1 1 auto;
  width: 100%;
  max-width: 390px;
  min-height: 0;
  margin-inline: auto;
  overflow-y: auto;
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  border-radius: 28px;
  padding-block: 12px;
  background: rgb(var(--v-theme-surface));
  overscroll-behavior: contain;
}
</style>
