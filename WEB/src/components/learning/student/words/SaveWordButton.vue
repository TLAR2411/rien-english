<script setup>
import { useSavedWords } from "@/composables/useSavedWords";
import { loginRoute, signUpRoute } from "@/utils/siteRoutes";

/**
 * ⭐ Save a lesson word to "My words" (T70).
 * - Student: tap to save / remove (the star fills in).
 * - Visitor: a small box asks them to sign up (then they come back to the lesson).
 * - Teachers / admins: no star.
 * `wordId` = the lesson word id. `lessonSlug`: where a visitor comes back after sign-up.
 */
const props = defineProps({
  wordId: { type: Number, required: true },
  lessonSlug: { type: String, default: null },
  size: { type: [Number, String], default: 44 },
});

const words = useSavedWords();
const saved = computed(() => words.isSaved(props.wordId));
const backTo = computed(() => (props.lessonSlug ? `/student/lessons/${props.lessonSlug}` : null));
</script>

<template>
  <VBtn
    v-if="words.canSave.value"
    icon
    variant="text"
    :size="size"
    class="save-word"
    :class="{ 'save-word--on': saved }"
    :aria-pressed="saved"
    :aria-label="saved ? $t('Remove from My words') : $t('Save to My words')"
    @click.stop="words.toggle(wordId)"
  >
    <VIcon :icon="saved ? 'tabler-star-filled' : 'tabler-star'" size="22" />
  </VBtn>

  <VMenu v-else-if="!words.isLoggedIn.value" location="bottom end" max-width="280">
    <template #activator="{ props: menu }">
      <VBtn v-bind="menu" icon variant="text" :size="size" class="save-word" :aria-label="$t('Save to My words')" @click.stop>
        <VIcon icon="tabler-star" size="22" />
      </VBtn>
    </template>

    <!-- The menu opens outside the page (no site colors there): Vuetify card + buttons -->
    <VCard class="save-word__box">
      <VCardText class="d-flex flex-column align-center ga-2 pa-4 text-center">
        <p class="text-body-1 mb-1">{{ $t("Sign up free to save words and review them later.") }}</p>
        <VBtn :to="signUpRoute(backTo)" color="primary" block size="large" rounded="pill">{{ $t("Sign up free") }}</VBtn>
        <VBtn :to="loginRoute(backTo)" variant="text" color="primary">{{ $t("Log in") }}</VBtn>
      </VCardText>
    </VCard>
  </VMenu>
</template>

<style lang="scss" scoped>
.save-word {
  color: var(--brand-grey);

  &--on {
    color: var(--brand-amber);
  }
}

.save-word__box {
  border-radius: 14px;
}
</style>
