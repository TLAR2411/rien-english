<script setup>
import LessonExamples from "@/views/admin/learning/lessons/examples/LessonExamples.vue";

/** Example sentences of the lesson (with Khmer and sound). */
const lesson = defineModel("lesson", { type: Object, required: true });
</script>

<template>
  <LessonExamples :lesson-id="lesson.id" />
</template>
