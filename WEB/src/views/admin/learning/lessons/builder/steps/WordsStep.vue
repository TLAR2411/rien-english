<script setup>
import LessonWords from "@/views/admin/learning/lessons/words/LessonWords.vue";

/** New words of the lesson (meaning, Khmer, example). Vocabulary: also the flashcards and matching game. */
const lesson = defineModel("lesson", { type: Object, required: true });
</script>

<template>
  <LessonWords :lesson-id="lesson.id" :skill="lesson.skill" />
</template>
