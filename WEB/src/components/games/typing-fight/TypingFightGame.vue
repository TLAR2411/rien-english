<script setup>
import FightArena from "@/components/games/typing-fight/FightArena.vue";
import FightResult from "@/components/games/typing-fight/FightResult.vue";
import {
  finishTypingFight,
  getGuestTypingFight,
  getTypingFight,
  startGuestTypingFight,
  startTypingFight,
} from "@/services/games";
import { homeRoute } from "@/utils/siteRoutes";
import { studentDashboardRoute } from "@/utils/studentRoutes";

/**
 * Typing Fight game screen (T79, T80, T83): fight the computer by typing English words from the lessons.
 * 1 Choose the word level and the computer speed → 2 Fight → 3 Result.
 * The server starts each game (words + the computer's moves). Admin → Settings can turn the game off.
 * - Student (pages/student/games/typing-fight.vue): at the end only the keys typed are sent;
 *   Laravel works out the result, saves it, and it counts for the streak.
 * - Visitor, no login (guest, pages/games/typing-fight.vue): the same fight, nothing is saved;
 *   the result asks them to sign up to save their score.
 */
const props = defineProps({
  guest: { type: Boolean, default: false },
});

const api = computed(() =>
  props.guest ? { load: getGuestTypingFight, start: startGuestTypingFight } : { load: getTypingFight, start: startTypingFight },
);
const home = computed(() => (props.guest ? homeRoute() : studentDashboardRoute()));

const SPEEDS = ["easy", "normal", "hard"];
const SPEED_KEY = "rien.typingFight.speed";

const { t, locale } = useI18n({ useScope: "global" });

const step = ref("choose"); // choose → fight → saving → result
const setup = ref(null); // the choose screen: levels, settings, my best
const game = ref(null); // the game being played (from the server)
const isLoading = ref(true);
const isStarting = ref(false);
const isOff = ref(false);
const loadFailed = ref(false);
const startFailed = ref(false);
const level = ref(null);
const speed = ref(readSpeed());
const result = ref(null);
const saved = ref(false);
const round = ref(0); // a new number = a fresh fight screen

function readSpeed() {
  try {
    const saved = localStorage.getItem(SPEED_KEY);
    return SPEEDS.includes(saved) ? saved : "normal";
  } catch {
    return "normal";
  }
}

watch(speed, (value) => {
  try {
    localStorage.setItem(SPEED_KEY, value);
  } catch {
    // Private window: the choice is not remembered
  }
});

const load = async () => {
  loadFailed.value = false;
  isLoading.value = true;
  try {
    setup.value = await api.value.load();
    level.value ??= setup.value.level;
  } catch (error) {
    if (error?.response?.status === 404) isOff.value = true;
    else loadFailed.value = true;
  } finally {
    isLoading.value = false;
  }
};

onMounted(load);

/** A new game from the server (new words, new computer moves), then the fight. */
const start = async () => {
  if (isStarting.value) return;
  isStarting.value = true;
  startFailed.value = false;
  try {
    game.value = await api.value.start({ level: level.value, speed: speed.value });
    result.value = null;
    round.value += 1;
    step.value = "fight";
  } catch (error) {
    if (error?.response?.status === 404) isOff.value = true;
    else {
      startFailed.value = true;
      step.value = "choose";
    }
  } finally {
    isStarting.value = false;
  }
};

/** The fight is over: a student sends the keys (the server's result is the one shown and saved). */
const finished = async ({ keys, ...seen }) => {
  if (props.guest) {
    result.value = seen;
    saved.value = false;
    step.value = "result";
    return;
  }
  step.value = "saving";
  try {
    result.value = await finishTypingFight(game.value.id, keys);
    saved.value = true;
    if (setup.value) setup.value.best = result.value.best;
  } catch {
    result.value = seen;
    saved.value = false;
  }
  step.value = "result";
};

const levelName = (item) => (locale.value === "km" && item.name_km ? item.name_km : item.name);
const speedTitle = (value) => ({ easy: t("Easy"), normal: t("Normal"), hard: t("Hard") })[value];
</script>

<template>
  <div class="typing-fight">
    <VProgressLinear v-if="isLoading" indeterminate color="primary" />

    <!-- The game is off (Admin → Settings) -->
    <section v-else-if="isOff" class="choose">
      <h1 class="choose__title">{{ $t("Typing Fight") }}</h1>
      <p class="choose__note">{{ $t("This game is not open right now. Please come back later.") }}</p>
      <RouterLink :to="home" class="site-btn">{{ $t("Back to Home") }}</RouterLink>
    </section>

    <section v-else-if="loadFailed || !setup" class="choose">
      <h1 class="choose__title">{{ $t("Typing Fight") }}</h1>
      <p class="choose__note">{{ $t("We could not load the game. Check your internet and try again.") }}</p>
      <button type="button" class="site-btn" @click="load">{{ $t("Try again") }}</button>
    </section>

    <!-- 1 Choose the level and the computer speed -->
    <section v-else-if="step === 'choose'" class="choose" aria-labelledby="fight-title">
      <header class="choose__head">
        <RouterLink :to="home" class="choose__back" :aria-label="$t('Back to Home')">
          <VIcon icon="tabler-chevron-left" size="22" />
        </RouterLink>
        <h1 id="fight-title" class="choose__title">{{ $t("Typing Fight") }}</h1>
      </header>

      <ul class="rules">
        <li><i class="rules__dot rules__dot--green" />{{ $t("Type the word right: you punch.") }}</li>
        <li><i class="rules__dot rules__dot--red" />{{ $t("Type a wrong letter: you get hit.") }}</li>
        <li><i class="rules__dot rules__dot--amber" />{{ $t("3 words with no mistakes: a super punch.") }}</li>
      </ul>

      <fieldset class="choose__group">
        <legend class="choose__label">{{ $t("Words from level") }}</legend>
        <div class="chips">
          <button
            v-for="item in setup.levels"
            :key="item.code"
            type="button"
            class="chip"
            :aria-pressed="level === item.code"
            :title="levelName(item)"
            @click="level = item.code"
          >
            {{ item.code }}
          </button>
        </div>
      </fieldset>

      <fieldset class="choose__group">
        <legend class="choose__label">{{ $t("Computer speed") }}</legend>
        <div class="chips">
          <button
            v-for="value in SPEEDS"
            :key="value"
            type="button"
            class="chip chip--speed"
            :aria-pressed="speed === value"
            @click="speed = value"
          >
            {{ speedTitle(value) }}
            <small>{{ $t("{n} words a minute", { n: setup.cpu_wpm[value] }) }}</small>
          </button>
        </div>
      </fieldset>

      <p class="choose__note">
        {{ guest ? $t("Free, no account needed. The words come from the lessons at this level.") : $t("The words come from your lessons at this level.") }}
      </p>

      <dl v-if="setup.best?.games" class="best">
        <div>
          <dt>{{ $t("Best words a minute") }}</dt>
          <dd>{{ setup.best.best_wpm }}</dd>
        </div>
        <div>
          <dt>{{ $t("Wins") }}</dt>
          <dd>{{ setup.best.wins }}</dd>
        </div>
      </dl>

      <p v-if="startFailed" class="choose__error">{{ $t("We could not load the game. Check your internet and try again.") }}</p>

      <button type="button" class="site-btn choose__start" :disabled="isStarting" @click="start">
        {{ isStarting ? $t("Loading...") : $t("Start fight") }}
      </button>
    </section>

    <!-- 2 The fight -->
    <FightArena v-else-if="step === 'fight'" :key="round" :game="game" :speed="speed" @finished="finished" @quit="step = 'choose'" />

    <!-- The server works out the result -->
    <section v-else-if="step === 'saving'" class="choose choose--saving" aria-live="polite">
      <VProgressCircular indeterminate color="primary" />
      <p class="choose__note">{{ $t("Saving your result...") }}</p>
    </section>

    <!-- 3 The result -->
    <FightResult v-else-if="result" :result="result" :saved="saved" :guest="guest" :home="home" @again="start" @change="step = 'choose'" />
  </div>
</template>

<style lang="scss" scoped>
.choose {
  display: flex;
  flex-direction: column;
  gap: 18px;
  max-inline-size: 480px;
  margin-inline: auto;
}

.choose__head {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-inline-start: -10px;
}

.choose__back {
  display: grid;
  place-items: center;
  inline-size: 44px;
  block-size: 44px;
  border-radius: 22px;
  color: var(--rien-ink) !important;

  &:hover {
    background: var(--rien-bg-alt);
  }
}

.choose__title {
  font-size: clamp(26px, 4vw, 30px);
  font-weight: 700;
  letter-spacing: -0.02em;
}

.rules {
  display: grid;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;

  li {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    border-radius: 12px;
    background: var(--rien-bg-alt);
    font-size: 15px;
  }
}

.rules__dot {
  flex: none;
  inline-size: 10px;
  block-size: 10px;
  border-radius: 50%;

  &--green {
    background: var(--rien-green);
  }

  &--red {
    background: var(--rien-red);
  }

  &--amber {
    background: var(--rien-amber);
  }
}

.choose__group {
  display: grid;
  gap: 10px;
  margin: 0;
  padding: 0;
  border: 0;
}

.choose__label {
  margin-block-end: 10px;
  padding: 0;
  color: var(--rien-grey);
  font-size: 14px;
  font-weight: 600;
}

.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.chip {
  min-block-size: 44px;
  min-inline-size: 56px;
  padding: 0 16px;
  border: 1.5px solid var(--rien-line);
  border-radius: 12px;
  background: var(--rien-bg);
  color: var(--rien-ink);
  font: inherit;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;

  small {
    display: block;
    margin-block-start: -3px;
    color: var(--rien-grey);
    font-size: 11px;
    font-weight: 500;
  }

  &[aria-pressed="true"] {
    border-color: var(--rien-blue);
    background: var(--rien-blue-soft);
    color: var(--rien-blue);

    small {
      color: var(--rien-blue);
    }
  }

  &--speed {
    padding-block: 4px;
  }
}

.choose__note {
  color: var(--rien-grey);
  font-size: 14px;
}

.choose__error {
  color: var(--rien-red);
  font-size: 14px;
}

.choose__start {
  inline-size: 100%;
}

.choose--saving {
  align-items: center;
  padding-block: 64px;
}

.best {
  display: flex;
  gap: 10px;
  margin: 0;

  div {
    display: flex;
    flex: 1;
    flex-direction: column-reverse;
    padding: 10px 14px;
    border-radius: 12px;
    background: var(--rien-bg-alt);
  }

  dt {
    color: var(--rien-grey);
    font-size: 12px;
  }

  dd {
    margin: 0;
    font-size: 22px;
    font-variant-numeric: tabular-nums;
    font-weight: 800;
  }
}
</style>
