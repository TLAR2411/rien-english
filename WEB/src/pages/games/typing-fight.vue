<script setup>
import TypingFightGame from "@/components/games/typing-fight/TypingFightGame.vue";
import { useAuthStore } from "@/stores/authStore";
import { typingFightRoute } from "@/utils/studentRoutes";

/**
 * Typing Fight for visitors, no login (T83): try the game against the computer.
 * Nothing is saved; the result asks the visitor to sign up to save their score.
 * Logged-in students are sent to their own game page (saved results, streak, best).
 */
definePage({
  meta: {
    title: "Typing Fight",
    layout: "public",
    public: true,
    seo: true, // Google may list this page (src/utils/seo.js)
  },
});

const auth = useAuthStore();
const router = useRouter();

const isStudent = computed(() => auth.isAuthenticated && auth.user?.default_part === "student");
watch(isStudent, (student) => student && router.replace(typingFightRoute()), { immediate: true });
</script>

<template>
  <div class="site-section guest-fight">
    <div class="site-container">
      <TypingFightGame guest />
    </div>
  </div>
</template>

<style lang="scss" scoped>
.guest-fight {
  padding-block-start: clamp(20px, 3vw, 32px);

  // Short screens: the fight needs the space (it fills the screen below the header)
  @media (max-height: 720px) {
    padding-block-start: 8px;
  }
}
</style>
