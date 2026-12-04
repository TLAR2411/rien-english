<script setup>
import LessonStart from "@/views/admin/learning/lessons/builder/LessonStart.vue";

definePage({
  meta: {
    title: "New Lesson",
    layout: "default",
    subject: "Auth",
    requiresAuth: true,
    permissions: "add-lessons",
  },
});
</script>

<template>
  <LessonStart />
</template>
