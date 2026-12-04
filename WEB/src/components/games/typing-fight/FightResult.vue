<script setup>
import FightFighterFront from "@/components/games/typing-fight/FightFighterFront.vue";
import { hasKhmerText } from "@/constants/games";
import { signUpRoute } from "@/utils/siteRoutes";
import { studentDashboardRoute, typingFightRoute } from "@/utils/studentRoutes";

/**
 * Result of one Typing Fight: who won and how, speed, correct letters, words,
 * wrong letters, and the words the student typed wrong (with the meaning, to learn them).
 * saved = the result came from the server (T80: worked out by Laravel, counts for the streak);
 * false = the result could not be sent (it shows what the browser saw, with a note).
 * guest = a visitor without login (T83): nothing is saved, so they are asked to sign up.
 * result.kind "paragraph" (T86): the texts speak of the paragraph.
 * result.kind "question" (T87): right / wrong answers, and the questions missed with their right answer.
 * opponentName = a fight with a friend (T82): the texts name the friend; "Fight again" asks for a
 * rematch in the same room (only while the friend is still there), the second link leaves the room.
 */
const props = defineProps({
  result: { type: Object, required: true },
  saved: { type: Boolean, default: false },
  guest: { type: Boolean, default: false },
  home: { type: Object, default: () => studentDashboardRoute() },
  opponentName: { type: String, default: "" },
  friendHere: { type: Boolean, default: true },
});

const router = useRouter();
// After sign-up the new student comes back to their own game page
const signUp = computed(() => signUpRoute(router.resolve(typingFightRoute()).fullPath));
defineEmits(["again", "change"]);

const { t, locale } = useI18n({ useScope: "global" });

const isQuestion = computed(() => props.result.kind === "question");

const title = computed(() => ({ win: t("You win!"), lose: t("Good try!"), draw: t("Draw!") })[props.result.result]);

const minutes = computed(() => {
  const s = props.result.seconds;
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, "0")}`;
});

const how = computed(() => {
  const r = props.result;
  const name = props.opponentName;
  if (name) {
    if (r.left) return r.result === "win" ? t("{name} left the fight.", { name }) : t("You left the fight.");
    if (r.result === "draw") return t("Time is up. You both have the same health.");
    if (r.knock_out) return r.result === "win" ? t("Knock-out in {time}", { time: minutes.value }) : t("{name} won by knock-out in {time}", { name, time: minutes.value });
    return r.result === "win"
      ? t("Time is up. You had {n} more health.", { n: r.gap })
      : t("Time is up. {name} had {n} more health.", { name, n: r.gap });
  }
  // Question mode (T87): a knock-out, or the health after the last question
  if (r.kind === "question") {
    if (r.knock_out) {
      return r.result === "win"
        ? t("Knock-out! {n} right answers.", { n: r.words })
        : t("Too many wrong answers. The computer won by knock-out.");
    }
    if (r.result === "draw") return t("All questions done. You both have the same health.");
    return r.result === "win"
      ? t("All questions done. You had {n} more health.", { n: r.gap })
      : t("All questions done. The computer had {n} more health.", { n: r.gap });
  }
  // Paragraph mode (T86): only the whole paragraph wins
  if (r.kind === "paragraph") {
    if (r.result === "win") return t("You typed the whole paragraph in {time}. Knock-out!", { time: minutes.value });
    return r.knock_out ? t("Too many wrong letters. The computer won by knock-out.") : t("Time is up. Finish the whole paragraph to win.");
  }
  if (r.result === "draw") return t("Time is up. You both have the same health.");
  if (r.knock_out) return r.result === "win" ? t("Knock-out in {time}", { time: minutes.value }) : t("The computer won by knock-out in {time}", { time: minutes.value });
  return r.result === "win"
    ? t("Time is up. You had {n} more health.", { n: r.gap })
    : t("Time is up. The computer had {n} more health.", { n: r.gap });
});

const meaningOf = (word) => (locale.value === "en" && word.meaning_en ? word.meaning_en : word.meaning_km || word.meaning_en || "");
</script>

<template>
  <section class="result" aria-live="polite">
    <header class="result__head">
      <FightFighterFront :team="result.result === 'lose' ? 'red' : 'blue'" :win="result.result !== 'draw'" class="result__art" />
      <h1 class="result__title">{{ title }}</h1>
      <p class="result__how">{{ how }}</p>
    </header>

    <dl v-if="isQuestion" class="result__stats">
      <div>
        <dt>{{ $t("Right answers") }}</dt>
        <dd>{{ result.words }}</dd>
      </div>
      <div>
        <dt>{{ $t("Wrong answers") }}</dt>
        <dd>{{ result.mistakes }}</dd>
      </div>
      <div>
        <dt>{{ $t("Right") }}</dt>
        <dd>{{ result.accuracy }}%</dd>
      </div>
      <div>
        <dt>{{ $t("Time") }}</dt>
        <dd>{{ minutes }}</dd>
      </div>
    </dl>
    <dl v-else class="result__stats">
      <div>
        <dt>{{ $t("Words a minute") }}</dt>
        <dd>{{ result.wpm }}</dd>
      </div>
      <div>
        <dt>{{ $t("Correct letters") }}</dt>
        <dd>{{ result.accuracy }}%</dd>
      </div>
      <div>
        <dt>{{ $t("Words typed") }}</dt>
        <dd>{{ result.words }}</dd>
      </div>
      <div>
        <dt>{{ $t("Wrong letters") }}</dt>
        <dd>{{ result.mistakes }}</dd>
      </div>
    </dl>

    <p v-if="opponentName && !friendHere" class="result__not-saved">{{ $t("{name} has left the room.", { name: opponentName }) }}</p>

    <p v-if="saved" class="result__saved">
      <VIcon icon="tabler-check" size="18" />
      <span>
        {{ $t("Saved to your progress · counts for your streak") }}
        <template v-if="result.new_best_wpm"><br><b>{{ $t("New best speed!") }}</b></template>
        <template v-else-if="result.best?.best_wpm"><br>{{ $t("Your best: {wpm} words a minute · {wins} wins", { wpm: result.best.best_wpm, wins: result.best.wins }) }}</template>
      </span>
    </p>
    <div v-else-if="guest" class="result__guest">
      <p>{{ $t("Sign up free to save your score, see your best speed and keep your daily streak.") }}</p>
      <RouterLink :to="signUp" class="site-link result__guest-link">
        {{ $t("Sign up free") }}
        <VIcon icon="tabler-arrow-right" size="18" />
      </RouterLink>
    </div>
    <p v-else class="result__not-saved">{{ $t("We could not save this result. Check your internet.") }}</p>

    <!-- Question mode: the questions answered wrong, with the right answer -->
    <section v-if="isQuestion && result.missed.length" class="result__missed" aria-labelledby="fight-missed">
      <h2 id="fight-missed" class="result__label">{{ $t("Learn these answers") }}</h2>
      <ul>
        <li v-for="(item, i) in result.missed" :key="i" class="result__question">
          <span class="result__question-text" :class="{ 'site-km': hasKhmerText(item.question) }">{{ item.question }}</span>
          <b><VIcon icon="tabler-check" size="16" />{{ item.answer }}</b>
          <s v-if="item.chosen">{{ item.chosen }}</s>
          <small v-else>{{ $t("Time was up") }}</small>
        </li>
      </ul>
    </section>
    <p v-else-if="isQuestion" class="result__clean">{{ $t("No wrong answers. Well done!") }}</p>

    <section v-else-if="result.missed.length" class="result__missed" aria-labelledby="fight-missed">
      <h2 id="fight-missed" class="result__label">{{ $t("Learn these words") }}</h2>
      <ul>
        <li v-for="word in result.missed" :key="word.word">
          <b>{{ word.word }}</b>
          <span :class="{ 'site-km': locale !== 'en' || !word.meaning_en }">{{ meaningOf(word) }}</span>
        </li>
      </ul>
    </section>
    <p v-else class="result__clean">{{ $t("No wrong letters. Well done!") }}</p>

    <div class="result__actions">
      <button v-if="!opponentName || friendHere" type="button" class="site-btn" @click="$emit('again')">{{ $t("Fight again") }}</button>
      <button type="button" class="site-link" @click="$emit('change')">
        {{ opponentName ? $t("Leave room") : $t("Change level or speed") }}
      </button>
      <RouterLink :to="home" class="site-link">{{ $t("Back to Home") }}</RouterLink>
    </div>
  </section>
</template>

<style lang="scss" scoped>
.result {
  display: flex;
  flex-direction: column;
  gap: 18px;
  max-inline-size: 480px;
  margin-inline: auto;
}

.result__head {
  display: grid;
  justify-items: center;
  gap: 2px;
  text-align: center;
}

.result__art {
  inline-size: 96px;
  margin-block-end: 4px;
}

.result__title {
  font-size: 30px;
  font-weight: 800;
  letter-spacing: -0.02em;
}

.result__how {
  color: var(--brand-grey);
}

.result__stats {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  margin: 0;

  div {
    display: flex;
    flex-direction: column-reverse;
    padding: 12px 14px;
    border-radius: 14px;
    background: var(--brand-bg-alt);
  }

  dt {
    color: var(--brand-grey);
    font-size: 13px;
  }

  dd {
    margin: 0;
    font-size: 24px;
    font-variant-numeric: tabular-nums;
    font-weight: 800;
    letter-spacing: -0.01em;
  }
}

.result__saved {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  color: var(--brand-green);
  font-size: 14px;
  font-weight: 600;

  .v-icon {
    margin-block-start: 2px;
  }

  b {
    color: var(--brand-ink);
  }
}

.result__guest {
  display: grid;
  gap: 2px;
  padding: 14px 16px;
  border-radius: 14px;
  background: var(--brand-blue-soft);
  font-size: 15px;
}

.result__guest-link {
  justify-self: start;
  font-weight: 600;
}

.result__not-saved {
  color: var(--brand-red);
  font-size: 14px;
}

.result__label {
  margin-block-end: 8px !important;
  color: var(--brand-grey);
  font-size: 14px;
  font-weight: 600;
}

.result__missed ul {
  display: grid;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;

  li {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 12px;
    padding: 10px 14px;
    border: 1px solid var(--brand-line);
    border-radius: 12px;
  }

  span {
    color: var(--brand-grey);
    text-align: end;
  }
}

// A missed question: the question, the right answer (green) and what was typed (struck through)
.result__missed .result__question {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-start;
  gap: 4px 12px;

  .result__question-text {
    flex-basis: 100%;
    color: var(--brand-ink);
    text-align: start;
  }

  b {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: var(--brand-green-text);
  }

  s,
  small {
    color: var(--brand-red-text);
    font-size: 14px;
  }
}

.result__clean {
  color: var(--brand-green);
  font-weight: 600;
  text-align: center;
}

.result__actions {
  display: grid;
  justify-items: center;
  gap: 2px;

  .site-btn {
    inline-size: 100%;
  }

  button.site-link {
    border: 0;
    background: none;
    font: inherit;
    cursor: pointer;
  }
}
</style>
