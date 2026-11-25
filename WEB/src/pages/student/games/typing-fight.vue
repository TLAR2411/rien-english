<script setup>
import TypingFightGame from "@/components/games/typing-fight/TypingFightGame.vue";

/**
 * Typing Fight for students (T79, T80): the result is worked out on the server, saved,
 * and counts for the streak. Visitors play the same game without login at /games/typing-fight (T83).
 */
definePage({
  meta: {
    title: "Typing Fight",
    layout: "student",
    requiresAuth: true,
    focus: true,
  },
});
</script>

<template>
  <TypingFightGame />
</template>
