<script setup>
import LessonBuilder from "@/views/admin/learning/lessons/builder/LessonBuilder.vue";

definePage({
  meta: {
    title: "Edit Lesson",
    layout: "default",
    subject: "Auth",
    requiresAuth: true,
    permissions: "edit-lessons",
  },
});

const route = useRoute();
</script>

<template>
  <!-- The lesson builder: steps in 3 parts (Teach → Practice → Publish), saves by itself -->
  <LessonBuilder :key="route.params.id" :lesson-id="route.params.id" />
</template>
