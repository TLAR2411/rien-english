<script setup>
import SaveWordButton from "@/components/learning/student/words/SaveWordButton.vue";
import { useSavedWords } from "@/composables/useSavedWords";
import { useSpeech } from "@/composables/useSpeech";
import { getSavedWords } from "@/services/site";
import { practiceRoute, studentLessonRoute, studentLessonsRoute, wordReviewRoute } from "@/utils/studentRoutes";

/**
 * My words (T70): every word the student saved with ⭐ in lessons, newest first.
 * Each word: the word, its meaning (Khmer when the site is in Khmer), the example,
 * 🔊, the lesson it comes from, and ⭐ to remove it. A removed word stays on the
 * page (star off) until the page is left, so a wrong tap is easy to undo.
 * Words due today (T71): a "Review" button at the top.
 */
definePage({
  meta: {
    title: "My words",
    layout: "student",
    requiresAuth: true,
  },
});

const { locale } = useI18n({ useScope: "global" });
const saved = useSavedWords();
const speech = useSpeech();

const words = ref([]);
const isLoading = ref(true);
const search = ref("");

onMounted(async () => {
  try {
    words.value = await getSavedWords();
    saved.remember(words.value.map((word) => word.id));
  } finally {
    isLoading.value = false;
  }
});

const isKhmer = computed(() => locale.value === "km");
const count = computed(() => words.value.filter((word) => saved.isSaved(word.id)).length);

// Today as YYYY-MM-DD (this device's day), to count the words due for review
const today = new Date().toLocaleDateString("en-CA");
const dueCount = computed(() => words.value.filter((word) => saved.isSaved(word.id) && word.due_at && word.due_at <= today).length);

const shown = computed(() => {
  const text = search.value.trim().toLowerCase();
  return words.value
    .filter((word) => !text || [word.word, word.meaning_en, word.meaning_km].some((value) => value?.toLowerCase().includes(text)))
    .map((word) => ({
      ...word,
      // useSpeech reads `sentence`; the "word-" id keeps it apart from example sentences
      sound: { id: `word-${word.id}`, sentence: word.word, audio_url: word.audio_url },
      meaning: (isKhmer.value && word.meaning_km) || word.meaning_en || word.meaning_km,
      other: isKhmer.value && word.meaning_km ? word.meaning_en : null,
    }));
});
</script>

<template>
  <section class="my-words">
    <RouterLink :to="practiceRoute()" class="site-link my-words__back">
      <VIcon icon="tabler-arrow-left" size="18" />
      {{ $t("Practice") }}
    </RouterLink>

    <header class="my-words__head">
      <h1 class="my-words__title">{{ $t("My words") }}</h1>
      <p v-if="!isLoading && words.length" class="my-words__sub">{{ $t("{count} saved words", { count }) }}</p>
    </header>

    <RouterLink v-if="dueCount" :to="wordReviewRoute()" class="site-btn my-words__review">
      <VIcon icon="tabler-cards" size="20" />
      {{ $t("Review {count} words now", { count: dueCount }) }}
    </RouterLink>

    <VProgressLinear v-if="isLoading" indeterminate color="primary" />

    <!-- Nothing saved yet -->
    <div v-else-if="!words.length" class="my-words__empty">
      <VIcon icon="tabler-star" size="40" class="my-words__empty-icon" />
      <p>{{ $t("No saved words yet. Tap the star next to a word in a lesson to keep it here.") }}</p>
      <RouterLink :to="studentLessonsRoute({ skill: 'vocabulary' })" class="site-btn">{{ $t("See vocabulary lessons") }}</RouterLink>
    </div>

    <template v-else>
      <VTextField
        v-if="words.length > 8"
        v-model="search"
        :placeholder="$t('Find a word')"
        prepend-inner-icon="tabler-search"
        clearable
        hide-details
        class="my-words__search"
      />

      <ul class="my-words__list">
        <li v-for="word in shown" :key="word.id" class="word" :class="{ 'word--removed': !saved.isSaved(word.id) }">
          <div class="word__text">
            <p class="word__name" lang="en">{{ word.word }}</p>
            <p v-if="word.meaning" class="word__meaning" :lang="isKhmer && word.meaning_km ? 'km' : 'en'">{{ word.meaning }}</p>
            <p v-if="word.other" class="word__other" lang="en">{{ word.other }}</p>
            <p v-if="word.example" class="word__example" lang="en">“{{ word.example }}”</p>
            <RouterLink v-if="word.lesson" :to="studentLessonRoute(word.lesson.slug)" class="word__lesson">
              {{ word.lesson.title_en }}
            </RouterLink>
          </div>

          <div class="word__actions">
            <VBtn
              v-if="speech.canPlay(word.sound)"
              icon
              variant="text"
              color="primary"
              size="44"
              :aria-label="$t('Listen')"
              @click="speech.toggle(word.sound)"
            >
              <VIcon :icon="speech.isPlaying(word.sound) ? 'tabler-player-stop' : 'tabler-volume'" size="22" />
            </VBtn>
            <SaveWordButton :word-id="word.id" />
          </div>
        </li>
      </ul>

      <p v-if="!shown.length" class="my-words__none">{{ $t("No word matches “{text}”.", { text: search }) }}</p>
    </template>
  </section>
</template>

<style lang="scss" scoped>
.my-words {
  display: flex;
  flex-direction: column;
  gap: 16px;
  max-width: 640px;
  margin-inline: auto;
}

.my-words__back {
  align-self: flex-start;
  margin-inline-start: -4px;
}

.my-words__title {
  font-size: clamp(28px, 4vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.my-words__sub {
  margin-block-start: 4px !important;
  color: var(--brand-grey);
}

.my-words__review {
  align-self: flex-start;
}

.my-words__empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
  padding-block: 40px;
  color: var(--brand-grey);
  font-size: 17px;
  text-align: center;
}

.my-words__empty-icon {
  color: var(--brand-amber);
}

.my-words__list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.word {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding-block: 16px;
  border-block-end: 1px solid var(--brand-line);
  transition: opacity 0.2s;

  &--removed {
    opacity: 0.45;
  }
}

.word__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.word__name {
  font-size: 19px;
  font-weight: 700;
}

.word__meaning {
  font-size: 17px;
}

.word__other,
.word__example {
  color: var(--brand-grey);
  font-size: 15px;
}

.word__example {
  font-style: italic;
}

.word__lesson {
  align-self: flex-start;
  margin-block-start: 4px;
  color: var(--brand-blue) !important;
  font-size: 14px;
  text-decoration: none;

  &:hover {
    text-decoration: underline;
  }
}

.word__actions {
  display: flex;
  flex: 0 0 auto;
  align-items: center;
}

.my-words__none {
  color: var(--brand-grey);
  text-align: center;
}
</style>
