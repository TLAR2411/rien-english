<script setup>
import { useI18n } from "vue-i18n";
import { requiredValidator } from "@/@core/utils/validators";
import AppDialog from "@/components/AppDialog.vue";
import AudioField from "@/components/learning/AudioField.vue";
import { getCourses } from "@/services/dataService";
import { youtubeId, youtubeThumbnail, youtubeValidator } from "@/utils/youtube";

/**
 * "Title & level" of a lesson in the builder: course, titles, summary, web
 * address, and the optional video / lesson audio. Changes save by themselves
 * (the builder's auto-save), so "Done" only closes the dialog.
 */
const lesson = defineModel("lesson", { type: Object, required: true });
const isOpen = defineModel("isDialogVisible", { type: Boolean, default: false });

const { t } = useI18n();
const courses = ref([]);
onMounted(async () => {
  courses.value = await getCourses();
});

const courseTitle = (course) => `${course.level?.code ?? ""} · ${course.title}`;
const isListening = computed(() => lesson.value.skill === "listening");
const videoId = computed(() => youtubeId(lesson.value.video_url));
const videoRule = (value) => youtubeValidator(value) === true || t(youtubeValidator(value));
</script>

<template>
  <AppDialog
    v-model:is-dialog-visible="isOpen"
    title="Title & level"
    title-icon="tabler-pencil"
    :width="760"
    is-footer
    is-submit
    submit-text="Done"
    submit-color="primary"
    @on-submit="isOpen = false"
  >
    <VRow>
      <VCol cols="12">
        <AppSelect
          v-model="lesson.course_id"
          label="Course"
          :items="courses"
          :item-title="courseTitle"
          item-value="id"
          :rules="[requiredValidator]"
        />
      </VCol>
      <VCol cols="12" md="6">
        <AppTextField v-model="lesson.title_en" label="Title English" :rules="[requiredValidator]" />
      </VCol>
      <VCol cols="12" md="6">
        <AppTextField v-model="lesson.title_km" label="Title Khmer" />
      </VCol>
      <VCol cols="12">
        <AppTextarea
          v-model="lesson.summary"
          label="Summary"
          rows="2"
          auto-grow
          :placeholder="t('One or two sentences shown in the lesson list')"
        />
      </VCol>
      <VCol cols="12" md="6">
        <AppTextField
          v-model="lesson.slug"
          label="Slug"
          placeholder="present-simple"
          :hint="t('Web address name. Leave empty to make it from the title.')"
          persistent-hint
        />
      </VCol>
      <VCol v-if="!isListening" cols="12" md="6">
        <AudioField v-model="lesson.audio_url" label="Lesson audio (optional)" />
      </VCol>
      <VCol cols="12" md="6">
        <AppTextField
          v-model="lesson.video_url"
          label="YouTube video (optional)"
          placeholder="https://www.youtube.com/watch?v=…"
          prepend-inner-icon="tabler-brand-youtube"
          :rules="[videoRule]"
          :hint="t('Paste the video link. Students watch it on the lesson page.')"
          persistent-hint
          clearable
        />
      </VCol>
      <VCol v-if="videoId" cols="12" md="6" class="d-flex align-end">
        <a :href="lesson.video_url" target="_blank" rel="noopener" class="video-preview">
          <img :src="youtubeThumbnail(videoId)" alt="" />
          <span class="text-body-2">{{ t("Video added — open on YouTube") }}</span>
        </a>
      </VCol>
    </VRow>
  </AppDialog>
</template>

<style lang="scss" scoped>
.video-preview {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  color: inherit;
  text-decoration: none;

  img {
    width: 120px;
    aspect-ratio: 16 / 9;
    border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
    border-radius: 4px;
    object-fit: cover;
  }
}
</style>
