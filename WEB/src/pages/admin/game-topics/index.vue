<script setup>
import GameTopicList from "@/views/admin/learning/game-topics/GameTopicList.vue";

// Admin → Game topics (T84): Typing Fight topics and their words
definePage({
  meta: {
    title: "Game Topics",
    layout: "default",
    subject: "Auth",
    requiresAuth: true,
    permissions: "view-game-topics",
    layoutWrapperClasses: "layout-content-height-fixed",
  },
});
</script>

<template>
  <GameTopicList />
</template>
