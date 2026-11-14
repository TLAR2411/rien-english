<script setup>
import LessonQuiz from "@/views/admin/learning/lessons/quiz/LessonQuiz.vue";

/** The lesson's quiz: settings and questions. */
const lesson = defineModel("lesson", { type: Object, required: true });
</script>

<template>
  <LessonQuiz :lesson="lesson" />
</template>
