<script setup>
import SpeakingSentenceList from "@/views/admin/learning/speaking/SpeakingSentenceList.vue";

// Admin → Speaking (T97): the sentences students practise saying, by level
definePage({
  meta: {
    title: "Speaking",
    layout: "default",
    subject: "Auth",
    requiresAuth: true,
    permissions: "view-speaking",
    layoutWrapperClasses: "layout-content-height-fixed",
  },
});
</script>

<template>
  <SpeakingSentenceList />
</template>
