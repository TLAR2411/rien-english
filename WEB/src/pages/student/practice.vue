<script setup>
import { getPractice } from "@/services/site";
import { mistakesRoute, myWordsRoute, speakingRoute, typingFightRoute, wordReviewRoute } from "@/utils/studentRoutes";

/**
 * "Practice" tab (T91): every way to practise, one tap away —
 * review words, practise my mistakes, my words, speaking (T97), Typing Fight.
 * A blue number shows what is waiting today (words to review, mistakes to try again).
 */
definePage({
  meta: {
    title: "Practice",
    layout: "student",
    requiresAuth: true,
  },
});

const { t } = useI18n();
const data = ref(null);
const isLoading = ref(true);

onMounted(async () => {
  try {
    data.value = await getPractice();
  } catch {
    data.value = null; // the rows still work, only without numbers
  } finally {
    isLoading.value = false;
  }
});

const rows = computed(() => {
  const d = data.value ?? {};
  const game = d.typing_fight;

  return [
    {
      key: "review",
      to: wordReviewRoute(),
      icon: "tabler-cards",
      title: t("Review words"),
      sub: d.words_due
        ? t("{count} words to review today", { count: d.words_due })
        : d.words_saved
          ? t("No words to review today")
          : t("Tap the star next to a word in a lesson. It comes back here to review."),
      waiting: d.words_due,
    },
    {
      key: "mistakes",
      to: mistakesRoute(),
      icon: "tabler-arrow-back-up",
      title: t("Practice my mistakes"),
      sub: d.mistakes ? t("{count} questions to try again", { count: d.mistakes }) : t("No mistakes left. Well done!"),
      waiting: d.mistakes,
    },
    {
      key: "words",
      to: myWordsRoute(),
      icon: "tabler-star",
      title: t("My words"),
      sub: d.words_saved ? t("{count} saved words", { count: d.words_saved }) : t("Words you saved in lessons, with sound."),
    },
    {
      key: "speaking",
      to: speakingRoute(),
      icon: "tabler-microphone",
      title: t("Speaking"),
      sub: d.speaking?.sentences
        ? t("{count} sentences practised · average score {score}", { count: d.speaking.sentences, score: d.speaking.average })
        : t("Listen, say the sentence, and see each word in color."),
    },
    // Hidden when the game is off in Admin → Settings (null); shown while loading
    ...(data.value && !game
      ? []
      : [
          {
            key: "game",
            to: typingFightRoute(),
            icon: "tabler-keyboard",
            title: t("Typing Fight"),
            sub: game?.games
              ? t("Your best: {wpm} words a minute · {wins} wins", { wpm: game.best_wpm, wins: game.wins })
              : t("Type English words fast to win the fight."),
          },
        ]),
  ];
});
</script>

<template>
  <section class="practice">
    <header>
      <h1 class="practice__title">{{ $t("Practice") }}</h1>
      <p class="practice__sub">{{ $t("A few minutes a day helps you remember what you learned.") }}</p>
    </header>

    <ul class="practice__list" :aria-busy="isLoading">
      <li v-for="row in rows" :key="row.key">
        <RouterLink :to="row.to" class="practice-row" :class="{ 'practice-row--waiting': row.waiting }">
          <span class="practice-row__icon" aria-hidden="true">
            <VIcon :icon="row.icon" size="24" />
          </span>
          <span class="practice-row__text">
            <span class="practice-row__title">{{ row.title }}</span>
            <span v-if="isLoading" class="site-skeleton practice-row__skeleton" />
            <span v-else class="practice-row__sub">{{ row.sub }}</span>
          </span>
          <span v-if="row.waiting" class="practice-row__count">{{ row.waiting }}</span>
          <VIcon v-else icon="tabler-chevron-right" size="20" class="practice-row__chevron" />
        </RouterLink>
      </li>
    </ul>
  </section>
</template>

<style lang="scss" scoped>
.practice {
  display: flex;
  flex-direction: column;
  gap: 20px;
  max-width: 640px;
  margin-inline: auto;
}

.practice__title {
  font-size: clamp(28px, 4vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.practice__sub {
  margin-block-start: 4px !important;
  color: var(--brand-grey);
}

.practice__list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.practice-row {
  display: flex;
  align-items: center;
  gap: 14px;
  min-height: 76px;
  padding: 12px 16px;
  border: 1.5px solid var(--brand-line);
  border-radius: 16px;
  color: var(--brand-ink) !important;
  text-decoration: none;
  transition: border-color 0.15s;

  &:hover {
    border-color: #bfd0fa;

    .practice-row__title {
      color: var(--brand-blue);
    }
  }

  &:focus-visible {
    outline: 2px solid var(--brand-blue);
    outline-offset: 2px;
  }

  // Something is waiting today: a soft blue edge
  &--waiting {
    border-color: #bfd0fa;
  }
}

.practice-row__icon {
  display: grid;
  flex: none;
  place-items: center;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: var(--brand-blue-soft);
  color: var(--brand-blue);
}

.practice-row__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.practice-row__title {
  font-weight: 600;
  transition: color 0.15s;
}

.practice-row__sub {
  color: var(--brand-grey);
  font-size: 14px;
  line-height: 1.5;
}

.practice-row__skeleton {
  width: 60%;
  height: 14px;
  margin-block: 3px;
  border-radius: 6px;
}

.practice-row__count {
  display: grid;
  flex: none;
  place-items: center;
  min-width: 28px;
  height: 28px;
  padding-inline: 8px;
  border-radius: 14px;
  background: var(--brand-blue);
  color: #fff;
  font-size: 14px;
  font-weight: 600;
}

.practice-row__chevron {
  flex: none;
  color: var(--brand-grey);
}
</style>
