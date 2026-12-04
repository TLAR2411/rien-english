<script setup>
import FightArena from "@/components/games/typing-fight/FightArena.vue";
import FightResult from "@/components/games/typing-fight/FightResult.vue";
import FightRoomLobby from "@/components/games/typing-fight/FightRoomLobby.vue";
import { useFightRoom } from "@/composables/games/useFightRoom";
import {
  answerGuestTypingFight,
  answerTypingFight,
  finishTypingFight,
  getGuestTypingFight,
  getTypingFight,
  startGuestTypingFight,
  startTypingFight,
} from "@/services/games";
import { homeRoute, loginRoute } from "@/utils/siteRoutes";
import { studentDashboardRoute, typingFightRoute } from "@/utils/studentRoutes";

/**
 * Typing Fight game screen (T79, T80, T83): fight the computer by typing English words from the lessons.
 * 1 Choose what to type (words or a paragraph), a topic (or Mixed) and the computer speed → 2 Fight → 3 Result.
 * - Paragraph (T86): against the computer only, typed exactly (capitals and punctuation too). A topic shows only when it has paragraphs; the
 *   speed buttons become the computer's strength (HP a wrong key costs).
 * - Question (T87): against the computer only: questions with 3 answers, type the right one. A topic shows
 *   only when it has enough questions; the speed buttons are the computer's strength (HP a wrong answer
 *   costs). Each answer is checked by the server; a student's last answer brings the saved result.
 * The server starts each game (words + the computer's moves). Admin → Settings can turn the game off.
 * - Student (pages/student/games/typing-fight.vue): at the end only the keys typed are sent;
 *   Laravel works out the result, saves it, and it counts for the streak.
 * - Visitor, no login (guest, pages/games/typing-fight.vue): the same fight, nothing is saved;
 *   the result asks them to sign up to save their score.
 * - With a friend (T82, students only): make a room or join one with its code (?room=CODE opens it)
 *   → room (both press Ready) → fight → result → "Fight again" goes back to the room.
 */
const props = defineProps({
  guest: { type: Boolean, default: false },
});

const api = computed(() =>
  props.guest ? { load: getGuestTypingFight, start: startGuestTypingFight } : { load: getTypingFight, start: startTypingFight },
);
const home = computed(() => (props.guest ? homeRoute() : studentDashboardRoute()));

const SPEEDS = ["easy", "normal", "hard"];
const KINDS = ["words", "paragraph", "question"];
const KIND_KEY = "rien.typingFight.kind";
const SPEED_KEY = "rien.typingFight.speed";
const TOPIC_KEY = "rien.typingFight.topic";

const { t, locale } = useI18n({ useScope: "global" });

const route = useRoute();
const router = useRouter();

const step = ref("choose"); // choose → fight → saving → result; with a friend: choose → room → fight → result
const kind = ref(readKind()); // words | paragraph (T86) | question (T87)
const mode = ref("cpu"); // cpu | friend
const duel = useFightRoom();
const joinCode = ref("");
const isJoining = ref(false);
const setup = ref(null); // the choose screen: topics, settings, my best
const game = ref(null); // the game being played (from the server)
const isLoading = ref(true);
const isStarting = ref(false);
const isOff = ref(false);
const loadFailed = ref(false);
const startFailed = ref(false);
const topic = ref(readTopic()); // a topic id, or null = Mixed (all topics)
const speed = ref(readSpeed());
const result = ref(null);
const saved = ref(false);
const round = ref(0); // a new number = a fresh fight screen

// Every new screen (fight, result…) starts at the top: the Start button is low on the choose screen
watch([step, round], () => window.scrollTo({ top: 0 }));

// The last topic, remembered on this device ("mixed" or a topic id)
function readTopic() {
  try {
    const saved = localStorage.getItem(TOPIC_KEY);
    return saved && saved !== "mixed" ? Number(saved) : null;
  } catch {
    return null;
  }
}

watch(topic, (value) => {
  try {
    localStorage.setItem(TOPIC_KEY, value ?? "mixed");
  } catch {
    // Private window: the choice is not remembered
  }
});

function readKind() {
  try {
    const saved = localStorage.getItem(KIND_KEY);
    return KINDS.includes(saved) ? saved : "words";
  } catch {
    return "words";
  }
}

const isParagraph = computed(() => kind.value === "paragraph");
const isQuestion = computed(() => kind.value === "question");

// Paragraphs and questions are played against the computer, with a topic that has them
watch(
  kind,
  (value) => {
    try {
      localStorage.setItem(KIND_KEY, value);
    } catch {
      // Private window: the choice is not remembered
    }
    if (value === "words") return;
    mode.value = "cpu";
    if (topic.value && !topicList.value.some((item) => item.id === topic.value)) topic.value = null;
  },
);

/** The topics to choose from: in Paragraph / Question mode only the ones that have paragraphs / questions. */
const topicList = computed(() =>
  (setup.value?.topics ?? []).filter((item) => {
    if (isParagraph.value) return item.paragraphs_count > 0;
    if (isQuestion.value) return item.questions_count > 0;
    return true;
  }),
);

/** How many of this kind a topic has (shown under its name). */
const topicCount = (item) => {
  if (isParagraph.value) return t("{n} paragraphs", { n: item.paragraphs_count });
  if (isQuestion.value) return t("{n} questions", { n: item.questions_count });
  return t("{n} words", { n: item.words_count });
};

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
    // A remembered topic that was turned off or deleted: Mixed
    if (topic.value && !topicList.value.some((item) => item.id === topic.value)) topic.value = null;
  } catch (error) {
    if (error?.response?.status === 404) isOff.value = true;
    else loadFailed.value = true;
  } finally {
    isLoading.value = false;
  }
};

onMounted(async () => {
  await load();
  // A shared link: /student/games/typing-fight?room=KX7P2Q opens the friend's room
  if (!props.guest && route.query.room && !isOff.value) {
    kind.value = "words";
    mode.value = "friend";
    joinCode.value = String(route.query.room);
    await joinRoom();
  }
});

// ── With a friend (T82) ──

const showRoomInAddress = (code) => router.replace({ ...typingFightRoute(), query: code ? { room: code } : {} });

const makeRoom = async () => {
  if (isStarting.value) return;
  isStarting.value = true;
  if (await duel.create(topic.value)) {
    step.value = "room";
    showRoomInAddress(duel.room.value.code);
  }
  isStarting.value = false;
};

const joinRoom = async () => {
  const code = joinCode.value.trim().toUpperCase();
  if (code.length !== 6 || isJoining.value) return;
  isJoining.value = true;
  if (await duel.open(code)) {
    step.value = "room";
    showRoomInAddress(code);
  }
  isJoining.value = false;
};

const leaveRoom = async () => {
  await duel.leave();
  step.value = "choose";
  showRoomInAddress(null);
};

// The room decides the screen: playing → fight, waiting again (rematch) → room
watch(
  () => [duel.room.value?.status, step.value],
  ([status]) => {
    const room = duel.room.value;
    if (!room || mode.value !== "friend") return;
    if (status === "playing" && step.value === "room") {
      game.value = { words: room.words, round_seconds: room.round_seconds };
      result.value = null;
      round.value += 1;
      step.value = "fight";
    } else if (status === "waiting" && step.value === "result") {
      step.value = "room";
    }
  },
);

/** The server ended the friend fight: show its result (saved for both players). */
const friendFinished = async (value) => {
  result.value = { ...value, best: null };
  saved.value = true;
  step.value = "result";
  await duel.refresh(); // my best speed and wins, after this fight
  if (result.value) result.value.best = duel.room.value?.best ?? null;
};

const joinError = computed(() => {
  const message = duel.error.value;
  if (!message) return "";
  // Messages from the server (room full, closed…) are English sentences: show them in the screen language
  return message === "not-found" ? t("No room has this code. Check the code with your friend.") : t(message);
});
const friendLogin = computed(() => loginRoute(router.resolve(typingFightRoute()).fullPath));

/** A new game from the server (new words, new computer moves), then the fight. */
const start = async () => {
  if (isStarting.value) return;
  isStarting.value = true;
  startFailed.value = false;
  try {
    game.value = await api.value.start({ topic: topic.value, speed: speed.value, kind: kind.value });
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

/** Question mode: send one answer to be checked (a visitor's round has its right answers sealed in `token`). */
const checkAnswer = (index, answer) =>
  props.guest ? answerGuestTypingFight(game.value.token, index, answer) : answerTypingFight(game.value.id, index, answer);

/** The fight is over: a student sends the keys (the server's result is the one shown and saved). */
const finished = async ({ keys, server, ...seen }) => {
  if (props.guest) {
    result.value = seen;
    saved.value = false;
    step.value = "result";
    return;
  }
  // Question mode: the last answer already brought the saved result
  if (server) {
    result.value = server;
    saved.value = true;
    if (setup.value) setup.value.best = server.best;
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

const topicName = (item) => (locale.value === "km" && item.name_km ? item.name_km : item.name_en);
const speedTitle = (value) => ({ easy: t("Easy"), normal: t("Normal"), hard: t("Hard") })[value];
const speedHint = (value) => {
  if (isParagraph.value) return t("−{n} health a mistake", { n: setup.value.paragraph_hit?.[value] ?? 0 });
  if (isQuestion.value) return t("−{n} health a wrong answer", { n: setup.value.question_hit?.[value] ?? 0 });
  return t("{n} words a minute", { n: setup.value.cpu_wpm[value] });
};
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

    <!-- 1 Choose a topic and the computer speed -->
    <section v-else-if="step === 'choose'" class="choose" aria-labelledby="fight-title">
      <header class="choose__head">
        <RouterLink :to="home" class="choose__back" :aria-label="$t('Back to Home')">
          <VIcon icon="tabler-chevron-left" size="22" />
        </RouterLink>
        <h1 id="fight-title" class="choose__title">{{ $t("Typing Fight") }}</h1>
      </header>

      <fieldset class="choose__group">
        <legend class="choose__label">{{ $t("What do you want to type?") }}</legend>
        <div class="modes modes--kinds">
          <button type="button" class="mode" :aria-pressed="kind === 'words'" @click="kind = 'words'">
            <span class="mode__icon"><VIcon icon="tabler-letter-case" size="22" /></span>
            <span class="mode__text">
              <b>{{ $t("Words") }}</b>
              <span>{{ $t("One word at a time") }}</span>
            </span>
          </button>
          <button type="button" class="mode" :aria-pressed="kind === 'paragraph'" @click="kind = 'paragraph'">
            <span class="mode__icon"><VIcon icon="tabler-align-left" size="22" /></span>
            <span class="mode__text">
              <b>{{ $t("Paragraph") }}</b>
              <span>{{ $t("A short text") }}</span>
            </span>
          </button>
          <button type="button" class="mode" :aria-pressed="kind === 'question'" @click="kind = 'question'">
            <span class="mode__icon"><VIcon icon="tabler-help-circle" size="22" /></span>
            <span class="mode__text">
              <b>{{ $t("Question") }}</b>
              <span>{{ $t("Choose the answer") }}</span>
            </span>
          </button>
        </div>
      </fieldset>

      <ul v-if="isQuestion" class="rules">
        <li><i class="rules__dot rules__dot--green" />{{ $t("Type the right answer: you punch.") }}</li>
        <li><i class="rules__dot rules__dot--red" />{{ $t("A wrong answer, or time up: the computer hits you.") }}</li>
        <li><i class="rules__dot rules__dot--amber" />{{ $t("{n} seconds for each question.", { n: setup.question_seconds }) }}</li>
      </ul>
      <ul v-else-if="isParagraph" class="rules">
        <li><i class="rules__dot rules__dot--green" />{{ $t("Type a word right: you punch.") }}</li>
        <li><i class="rules__dot rules__dot--red" />{{ $t("A wrong key, or a small letter for a capital: the computer hits you.") }}</li>
        <li><i class="rules__dot rules__dot--amber" />{{ $t("Finish the paragraph before the time is up: K.O.!") }}</li>
      </ul>
      <ul v-else class="rules">
        <li><i class="rules__dot rules__dot--green" />{{ $t("Type the word right: you punch.") }}</li>
        <li><i class="rules__dot rules__dot--red" />{{ $t("Type a wrong letter: you get hit.") }}</li>
        <li><i class="rules__dot rules__dot--amber" />{{ $t("3 words with no mistakes: a super punch.") }}</li>
      </ul>

      <fieldset v-if="kind === 'words'" class="choose__group">
        <legend class="choose__label">{{ $t("Play with") }}</legend>
        <div class="modes">
          <button type="button" class="mode" :aria-pressed="mode === 'cpu'" @click="mode = 'cpu'">
            <span class="mode__icon"><VIcon icon="tabler-robot" size="22" /></span>
            <span class="mode__text">
              <b>{{ $t("The computer") }}</b>
              <span>{{ $t("Play now, any time") }}</span>
            </span>
          </button>
          <button type="button" class="mode" :aria-pressed="mode === 'friend'" @click="mode = 'friend'">
            <span class="mode__icon"><VIcon icon="tabler-users" size="22" /></span>
            <span class="mode__text">
              <b>{{ $t("A friend") }}</b>
              <span>{{ $t("Online, each on their own phone") }}</span>
            </span>
          </button>
        </div>
      </fieldset>

      <fieldset class="choose__group">
        <legend class="choose__label">{{ $t("Topic") }}</legend>
        <div class="topics">
          <button type="button" class="topic" :aria-pressed="topic === null" @click="topic = null">
            <VIcon icon="tabler-arrows-shuffle" size="24" class="topic__icon" />
            <span class="topic__name">{{ $t("Mixed") }}</span>
            <small>{{ $t("All topics") }}</small>
          </button>
          <button
            v-for="item in topicList"
            :key="item.id"
            type="button"
            class="topic"
            :aria-pressed="topic === item.id"
            @click="topic = item.id"
          >
            <VIcon :icon="item.icon" size="24" class="topic__icon" />
            <span class="topic__name" :class="{ 'site-km': locale === 'km' && item.name_km }">{{ topicName(item) }}</span>
            <small>{{ topicCount(item) }}</small>
          </button>
        </div>
      </fieldset>

      <fieldset v-if="mode === 'cpu'" class="choose__group">
        <legend class="choose__label">{{ kind === "words" ? $t("Computer speed") : $t("Computer strength") }}</legend>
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
            <small>{{ speedHint(value) }}</small>
          </button>
        </div>
      </fieldset>

      <p v-if="isQuestion" class="choose__note">
        {{ guest ? $t("Free, no account needed. Type one of the 3 answers; a key that fits no answer is not counted.") : $t("Type one of the 3 answers; a key that fits no answer is not counted.") }}
      </p>
      <p v-else-if="isParagraph" class="choose__note">
        {{ guest ? $t("Free, no account needed. Type every key as you see it: capital letters (Shift) and . , ? too.") : $t("Type every key as you see it: capital letters (Shift) and . , ? too.") }}
      </p>
      <p v-else class="choose__note">
        {{ guest ? $t("Free, no account needed. The words come in a new order every round.") : $t("The words come in a new order every round.") }}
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

      <button v-if="mode === 'cpu'" type="button" class="site-btn choose__start" :disabled="isStarting" @click="start">
        {{ isStarting ? $t("Loading...") : $t("Start fight") }}
      </button>

      <!-- With a friend: students only -->
      <div v-else-if="guest" class="friend-login">
        <p>{{ $t("Log in to play with a friend, so you both know who is who.") }}</p>
        <RouterLink :to="friendLogin" class="site-btn">{{ $t("Log in") }}</RouterLink>
      </div>
      <template v-else>
        <button type="button" class="site-btn choose__start" :disabled="isStarting" @click="makeRoom">
          {{ isStarting ? $t("Loading...") : $t("Make a room") }}
        </button>
        <p class="divider">{{ $t("or join a friend") }}</p>
        <form class="join" @submit.prevent="joinRoom">
          <label for="fight-join-code" class="join__label">{{ $t("Friend's room code") }}</label>
          <input
            id="fight-join-code"
            v-model="joinCode"
            class="join__input"
            maxlength="6"
            autocomplete="off"
            autocapitalize="characters"
            spellcheck="false"
            :placeholder="$t('CODE')"
            @input="joinCode = joinCode.replace(/[^a-z0-9]/gi, '').toUpperCase()"
          />
          <button type="submit" class="join__btn" :disabled="joinCode.length !== 6 || isJoining">{{ $t("Join") }}</button>
        </form>
        <p v-if="joinError" class="choose__error" role="alert">{{ joinError }}</p>
      </template>

      <!-- The crowd recording is CC BY 4.0: it must name the author and the licence -->
      <p class="choose__credit">
        {{ $t("Crowd sound") }}:
        <a href="https://opengameart.org/content/free-crowd-cheering-sounds" target="_blank" rel="noopener">Gregor Quendel</a>
        ({{ $t("shortened") }}),
        <a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener">CC BY 4.0</a>
      </p>
    </section>

    <!-- With a friend: the room (code, both players, Ready) -->
    <FightRoomLobby v-else-if="step === 'room' && duel.room.value" :duel="duel" @leave="leaveRoom" />

    <!-- 2 The fight -->
    <FightArena v-else-if="step === 'fight' && mode === 'friend'" :key="round" :game="game" :duel="duel" @finished="friendFinished" @quit="leaveRoom" />
    <FightArena
      v-else-if="step === 'fight'"
      :key="round"
      :game="game"
      :speed="speed"
      :check="checkAnswer"
      @finished="finished"
      @quit="step = 'choose'"
    />

    <!-- The server works out the result -->
    <section v-else-if="step === 'saving'" class="choose choose--saving" aria-live="polite">
      <VProgressCircular indeterminate color="primary" />
      <p class="choose__note">{{ $t("Saving your result...") }}</p>
    </section>

    <!-- 3 The result -->
    <FightResult
      v-else-if="result && mode === 'friend'"
      :result="result"
      saved
      :home="home"
      :opponent-name="duel.opponent.value?.name || $t('Your friend')"
      :friend-here="Boolean(duel.room.value?.players?.[duel.you.value === 'host' ? 'guest' : 'host'])"
      @again="duel.rematch()"
      @change="leaveRoom"
    />
    <FightResult v-else-if="result" :result="result" :saved="saved" :guest="guest" :home="home" @again="start" @change="step = 'choose'" />
  </div>
</template>

<style lang="scss" scoped>
.modes {
  display: grid;
  gap: 10px;

  // Words / Paragraph / Question: side by side, the icon above the name
  &--kinds {
    grid-template-columns: repeat(3, minmax(0, 1fr));

    .mode {
      flex-direction: column;
      align-items: flex-start;
      gap: 8px;
      padding: 12px 10px;
    }

    .mode__icon {
      inline-size: 36px;
      block-size: 36px;
      border-radius: 10px;
    }

    .mode__text span {
      font-size: 12px;
      line-height: 1.3;
    }
  }
}

// Topics: a grid of small cards (icon, name, words)
.topics {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(96px, 1fr));
  gap: 8px;
}

.topic {
  display: grid;
  justify-items: center;
  align-content: start;
  gap: 2px;
  min-block-size: 92px;
  padding: 10px 6px;
  border: 1.5px solid var(--brand-line);
  border-radius: 14px;
  background: var(--brand-bg);
  color: var(--brand-ink);
  font: inherit;
  text-align: center;
  cursor: pointer;

  small {
    color: var(--brand-grey);
    font-size: 11px;
  }

  &[aria-pressed="true"] {
    border-color: var(--brand-blue);
    background: var(--brand-blue-soft);
    color: var(--brand-blue);

    small {
      color: var(--brand-blue);
    }
  }
}

.topic__icon {
  margin-block-end: 2px;
}

.topic__name {
  font-size: 14px;
  font-weight: 600;
  line-height: 1.3;
}

.mode {
  display: flex;
  align-items: center;
  gap: 12px;
  inline-size: 100%;
  padding: 12px 14px;
  border: 1.5px solid var(--brand-line);
  border-radius: 14px;
  background: var(--brand-bg);
  color: var(--brand-ink);
  font: inherit;
  text-align: start;
  cursor: pointer;

  &[aria-pressed="true"] {
    border-color: var(--brand-blue);
    background: var(--brand-blue-soft);

    .mode__icon {
      background: var(--brand-blue);
      color: #fff;
    }
  }
}

.mode__icon {
  display: grid;
  flex: none;
  place-items: center;
  inline-size: 42px;
  block-size: 42px;
  border-radius: 12px;
  background: var(--brand-bg-alt);
}

.mode__text {
  display: grid;

  b {
    font-size: 15px;
  }

  span {
    color: var(--brand-grey);
    font-size: 13px;
  }
}

.divider {
  display: flex;
  align-items: center;
  gap: 10px;
  color: var(--brand-grey);
  font-size: 13px;

  &::before,
  &::after {
    flex: 1;
    block-size: 1px;
    background: var(--brand-line);
    content: "";
  }
}

.join {
  display: flex;
  gap: 8px;
}

.join__label {
  position: absolute;
  inline-size: 1px;
  block-size: 1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
}

.join__input {
  flex: 1;
  inline-size: 0;
  min-inline-size: 0;
  block-size: 50px;
  padding: 0 14px;
  border: 1.5px solid var(--brand-line);
  border-radius: 12px;
  background: var(--brand-bg);
  color: var(--brand-ink);
  font: inherit;
  font-size: 20px;
  font-weight: 700;
  letter-spacing: 0.3em;
  text-transform: uppercase;

  &:focus {
    border-color: var(--brand-blue);
    outline: none;
  }
}

.join__btn {
  padding: 0 20px;
  border: 0;
  border-radius: 12px;
  background: var(--brand-blue);
  color: #fff;
  font: inherit;
  font-weight: 600;
  cursor: pointer;

  &:disabled {
    background: var(--brand-line);
    color: var(--brand-grey);
    cursor: default;
  }
}

.friend-login {
  display: grid;
  gap: 12px;
  padding: 16px;
  border-radius: 14px;
  background: var(--brand-blue-soft);
  font-size: 15px;
}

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
  color: var(--brand-ink) !important;

  &:hover {
    background: var(--brand-bg-alt);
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
    background: var(--brand-bg-alt);
    font-size: 15px;
  }
}

.rules__dot {
  flex: none;
  inline-size: 10px;
  block-size: 10px;
  border-radius: 50%;

  &--green {
    background: var(--brand-green);
  }

  &--red {
    background: var(--brand-red);
  }

  &--amber {
    background: var(--brand-amber);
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
  color: var(--brand-grey);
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
  border: 1.5px solid var(--brand-line);
  border-radius: 12px;
  background: var(--brand-bg);
  color: var(--brand-ink);
  font: inherit;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;

  small {
    display: block;
    margin-block-start: -3px;
    color: var(--brand-grey);
    font-size: 11px;
    font-weight: 500;
  }

  &[aria-pressed="true"] {
    border-color: var(--brand-blue);
    background: var(--brand-blue-soft);
    color: var(--brand-blue);

    small {
      color: var(--brand-blue);
    }
  }

  &--speed {
    padding-block: 4px;
  }
}

.choose__note {
  color: var(--brand-grey);
  font-size: 14px;
}

.choose__error {
  color: var(--brand-red);
  font-size: 14px;
}

.choose__start {
  inline-size: 100%;
}

.choose__credit {
  color: var(--brand-grey);
  font-size: 11px;
  text-align: center;

  a {
    color: inherit;
    text-decoration: underline;
  }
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
    background: var(--brand-bg-alt);
  }

  dt {
    color: var(--brand-grey);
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
