<script setup>
import { useI18n } from "vue-i18n";
import AudioField from "@/components/learning/AudioField.vue";
import RichTextEditor from "@/components/learning/RichTextEditor.vue";

/** Listening lesson: the recording (needed to publish) and its transcript. */
const lesson = defineModel("lesson", { type: Object, required: true });
const { t } = useI18n();
</script>

<template>
  <VRow>
    <AppLabel title="Audio" />
    <VCol cols="12" md="8">
      <AudioField v-model="lesson.audio_url" label="Listening audio (needed to publish)" />
      <p class="text-body-2 text-medium-emphasis mt-2 mb-0">
        {{ t("mp3, clear voices, 30 seconds – 3 minutes.") }}
      </p>
    </VCol>

    <AppLabel title="Transcript" />
    <VCol cols="12">
      <RichTextEditor
        v-model="lesson.transcript"
        :placeholder="t('Every word of the audio. Write each speaker in bold, e.g. Seller: Good morning!')"
      />
    </VCol>
  </VRow>
</template>
