<script setup>
import { useLearningSounds } from "@/composables/useLearningSounds";
import { useSpeech } from "@/composables/useSpeech";
import { canListen, useSpeechListener } from "@/composables/useSpeechListener";
import { canRecord, useSpeakingRecorder } from "@/composables/useSpeakingRecorder";
import { getSpeaking, sendHeard, sendSpeaking, speakingError } from "@/services/speaking";
import { practiceRoute } from "@/utils/studentRoutes";

/**
 * Speaking practice (T97): choose a sentence, hear it, record it, and see a score with each
 * word in green (good), yellow (almost) or red (practise it). Try again as often as you like.
 * Laravel sends the recording to the scoring service (Azure) and saves the score, like a quiz.
 * Browser mode (T104, free, the default without an Azure key): the browser's speech recognition
 * writes down the words; Laravel compares them with the sentence and saves the score.
 */
definePage({
  meta: {
    title: "Speaking",
    layout: "student",
    requiresAuth: true,
  },
});

const MAX_SECONDS = 15;
const GREAT_SCORE = 90;
const GOOD_SCORE = 80;
const OK_SCORE = 60;

const { t, locale } = useI18n({ useScope: "global" });
const speech = useSpeech();
const sounds = useLearningSounds();

const isLoading = ref(true);
const loadFailed = ref(false);
const data = ref(null);
const currentIndex = ref(null); // the sentence being practised (null = the list)
const result = ref(null);
const isSending = ref(false);
const problem = ref(null); // why the last recording did not work (a reason key)
const myVoiceUrl = ref(null);
let myVoice = null;

const audioRecorder = useSpeakingRecorder({ maxSeconds: MAX_SECONDS, onLimit: () => finishRecording() });
const speechListener = useSpeechListener({ maxSeconds: MAX_SECONDS, onEnd: () => finishRecording() });

const isKhmer = computed(() => locale.value === "km");
const sentences = computed(() => data.value?.sentences ?? []);
const sentence = computed(() => (currentIndex.value === null ? null : sentences.value[currentIndex.value] ?? null));
const isReady = computed(() => !!data.value?.ready);
// Browser mode: the browser listens and writes down the words (no recording is sent)
const isBrowserMode = computed(() => data.value?.mode === "browser");
const recorder = computed(() => (isBrowserMode.value ? speechListener : audioRecorder));
const browserCanRecord = computed(() => (isBrowserMode.value ? canListen() : canRecord()));

const load = async (level = null) => {
  isLoading.value = true;
  loadFailed.value = false;
  try {
    data.value = await getSpeaking(level);
  } catch {
    loadFailed.value = true;
  } finally {
    isLoading.value = false;
  }
};
onMounted(() => load());

const chooseLevel = (code) => {
  if (code !== data.value?.level?.code) load(code);
};

const forgetVoice = () => {
  myVoice?.pause();
  myVoice = null;
  if (myVoiceUrl.value) URL.revokeObjectURL(myVoiceUrl.value);
  myVoiceUrl.value = null;
};
onBeforeUnmount(forgetVoice);

const open = (index) => {
  recorder.value.cancel();
  speech.stop();
  forgetVoice();
  result.value = null;
  problem.value = null;
  wordTry.value = null;
  wordListener.cancel();
  currentIndex.value = index;
  window.scrollTo({ top: 0, behavior: "smooth" });
};

const backToList = () => {
  recorder.value.cancel();
  speech.stop();
  forgetVoice();
  currentIndex.value = null;
  result.value = null;
  problem.value = null;
  wordTry.value = null;
  wordListener.cancel();
};

const hasNext = computed(() => currentIndex.value !== null && currentIndex.value < sentences.value.length - 1);

// ---- Listen -------------------------------------------------------------------------------
const sentenceSound = computed(() => sentence.value && { id: `say-${sentence.value.id}`, sentence: sentence.value.text });
// "Slow": the same sentence read slowly, to hear each word
const slowSound = computed(() => sentence.value && { id: `slow-${sentence.value.id}`, sentence: sentence.value.text, rate: 0.6 });
const wordSound = (word, i) => ({ id: `word-${i}`, sentence: word.text.replace(/[^A-Za-z' -]/g, "") });

// ---- Record → score -----------------------------------------------------------------------
const startRecording = async () => {
  speech.stop();
  myVoice?.pause();
  problem.value = null;
  wordTry.value = null;
  wordListener.cancel();
  const started = await recorder.value.start();
  if (!started) problem.value = recorder.value.error.value;
};

async function finishRecording() {
  if (recorder.value.state.value !== "recording") return;
  const recording = await recorder.value.stop();
  if (!recording) {
    problem.value = recorder.value.error.value ?? "failed";
    return;
  }

  forgetVoice();
  if (recording.url) myVoiceUrl.value = recording.url;

  const asked = sentence.value;
  isSending.value = true;
  try {
    const scored = recording.transcripts
      ? await sendHeard(asked.id, recording.transcripts)
      : await sendSpeaking(asked.id, recording.wav);
    if (sentence.value?.id !== asked.id) return; // the student moved on meanwhile
    result.value = scored;
    asked.best_score = scored.best_score;
    asked.tries++;
    data.value.tries_left_today = scored.tries_left_today;
    celebrate(scored);
  } catch (error) {
    problem.value = speakingError(error);
    if (problem.value === "not_set_up" || problem.value === "off") data.value.ready = false;
    // The way of scoring changed on the server (e.g. a key was added): load the page again
    if (problem.value === "mode_changed") {
      problem.value = null;
      const index = currentIndex.value;
      await load(data.value.level?.code);
      currentIndex.value = index;
    }
  } finally {
    isSending.value = false;
  }
}

// ---- Celebrate a great try: a few sparks + a happy sound (calm; no movement with "reduce motion")
const isCelebrating = ref(false);
const sparks = Array.from({ length: 10 }, (_, i) => ({ angle: `${i * 36}deg`, color: ["var(--brand-blue)", "var(--brand-amber)", "var(--brand-green)", "var(--brand-orange)"][i % 4] }));
let celebrateTimer = null;
const celebrate = (scored) => {
  if (scored.score >= GREAT_SCORE || (scored.is_new_best && scored.score >= GOOD_SCORE && scored.best_score > 0)) {
    sounds.play(scored.score >= GREAT_SCORE ? "done" : "right");
    isCelebrating.value = true;
    clearTimeout(celebrateTimer);
    celebrateTimer = setTimeout(() => (isCelebrating.value = false), 1400);
  } else if (scored.score >= GOOD_SCORE) {
    sounds.play("right");
  }
};
onBeforeUnmount(() => clearTimeout(celebrateTimer));

// ---- Practise one word on its own (browser mode): say it, the browser checks it at once.
// Just practice: nothing is sent or saved.
const wordTry = ref(null); // { i, state: listening | ok | again, heard }
// Keeps listening through short pauses, for up to 8 seconds, and stops as soon as the word is heard
const wordListener = useSpeechListener({
  maxSeconds: 8,
  continuous: true,
  onEnd: () => finishWord(),
  onResult: (guesses) => wordTry.value && guesses.some((g) => matchesWord(g, wordTarget.value)) && finishWord(),
});
const plainWord = (text) => text.toLowerCase().replace(/[’‘]/g, "'").replace(/[^a-z0-9']/g, "");
const canPractiseWords = computed(() => isBrowserMode.value && canListen());
const wordTarget = computed(() => plainWord(result.value?.words?.[wordTry.value?.i]?.text ?? ""));

/** Letters alike, 0–1 (1 = the same word). */
const likeness = (a, b) => {
  if (a === b) return 1;
  const rows = Array.from({ length: a.length + 1 }, (_, i) => [i, ...Array(b.length).fill(0)]);
  for (let j = 1; j <= b.length; j++) rows[0][j] = j;
  for (let i = 1; i <= a.length; i++)
    for (let j = 1; j <= b.length; j++)
      rows[i][j] = Math.min(rows[i - 1][j] + 1, rows[i][j - 1] + 1, rows[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
  return 1 - rows[a.length][b.length] / Math.max(a.length, b.length, 1);
};

/** Heard the word? The word itself, a very close word ("mothers"), or the word written in two parts. */
const matchesWord = (guess, target) => {
  if (!target) return false;
  const words = guess.split(/\s+/).map(plainWord).filter(Boolean);
  if (words.join("") === target) return true;
  return words.some((w) => w === target || (target.length >= 4 && likeness(w, target) >= 0.75));
};

const sayWord = async (word) => {
  if (wordTry.value?.state === "listening") return;
  speech.stop();
  wordTry.value = { i: word.i, state: "listening", heard: "" };
  if (!(await wordListener.start())) wordTry.value = { i: word.i, state: "again", heard: "" };
};

async function finishWord() {
  const asked = wordTry.value;
  if (!asked || asked.state !== "listening") return;
  wordTry.value = { ...asked, state: "checking" };
  const heard = await wordListener.stop();
  const guesses = heard?.transcripts ?? [];
  const ok = guesses.some((g) => matchesWord(g, wordTarget.value || plainWord(result.value?.words?.[asked.i]?.text ?? "")));
  wordTry.value = { i: asked.i, state: ok ? "ok" : "again", heard: guesses[0] ?? "" };
  if (ok) sounds.play("right");
}

// ---- Stars and level progress: 3 stars from 90, 2 from 80, 1 from 60 (best score)
const starsFor = (score) => (score === null || score === undefined ? 0 : score >= GREAT_SCORE ? 3 : score >= GOOD_SCORE ? 2 : score >= OK_SCORE ? 1 : 0);
const mastered = computed(() => sentences.value.filter((item) => (item.best_score ?? 0) >= GOOD_SCORE).length);

const onRecordButton = () => (recorder.value.state.value === "recording" ? finishRecording() : startRecording());

const playMyVoice = () => {
  if (!myVoiceUrl.value) return;
  speech.stop();
  myVoice?.pause();
  myVoice = new Audio(myVoiceUrl.value);
  myVoice.play().catch(() => {});
};

// ---- Words -------------------------------------------------------------------------------
/** The sentence's words: colored after a recording, plain before. */
const shownWords = computed(() =>
  result.value?.words ?? (sentence.value?.text.split(/\s+/) ?? []).map((text) => ({ text, color: null })),
);

const wordsToPractise = computed(() => (result.value?.words ?? []).map((word, i) => ({ ...word, i })).filter((w) => w.color !== "green"));

/** The small scores under the big one. Browser mode only knows which words were said. */
const scoreParts = computed(() => {
  const r = result.value;
  if (!r) return [];
  if (r.source === "browser") {
    const said = r.words.filter((w) => w.error !== "missed").length;
    const exact = r.words.filter((w) => w.color === "green").length;
    return [
      { label: t("Words clear"), value: `${exact} / ${r.words.length}` },
      { label: t("All words said"), value: `${said} / ${r.words.length}` },
    ];
  }
  return [
    { label: t("Clear sounds"), value: r.accuracy },
    { label: t("Smooth speaking"), value: r.fluency },
    { label: t("All words said"), value: r.completeness },
  ];
});

const wordNote = (word) => {
  if (word.error === "missed") return t("You did not say this word.");
  if (word.sounds?.length) return t("Listen to the sound {sounds} and try again.", { sounds: word.sounds.map((s) => `/${s.sound}/`).join(" ") });
  return word.color === "yellow" ? t("Almost right. Say it a little more clearly.") : t("Listen to this word and try again.");
};

const scoreColor = (score) => (score === null || score === undefined ? null : score >= GOOD_SCORE ? "green" : score >= OK_SCORE ? "yellow" : "red");

const scoreTitle = computed(() => {
  const score = result.value?.score ?? 0;
  if (score >= GOOD_SCORE) return t("Great speaking!");
  if (score >= OK_SCORE) return t("Good. Try again to make it even better.");
  return t("Keep practising. Listen again, then try.");
});

// ---- Messages ------------------------------------------------------------------------------
const PROBLEMS = {
  denied: "Please allow the microphone. Tap the lock icon next to the web address, then allow Microphone.",
  no_support: "This browser cannot record your voice. Please use Chrome on your phone or computer.",
  no_listen: "This browser cannot check your speaking. Please open this page in Chrome, Edge or Safari.",
  failed: "Recording did not work. Please try again.",
  not_heard: "We could not hear you. Speak a little louder and try again.",
  invalid: "The recording was too short or too long. Tap the microphone, say the whole sentence, then tap again.",
  not_set_up: "Speaking scores are not switched on yet. You can still listen and say the sentences.",
  off: "Speaking scores are not switched on yet. You can still listen and say the sentences.",
  busy: "The scoring service is busy. Please try again in a minute.",
  network: "No internet connection. Please check it and try again.",
  daily_limit: "You practised a lot today. Come back tomorrow!",
};
// SPEAKING_DRIVER=fake: random sample scores that never listen — say so clearly (owner testing only)
const TEST_MODE = "Test mode: this score is random. It did not listen to your voice. To check real speaking, set SPEAKING_DRIVER=browser in API/.env.";
const problemText = computed(() => (problem.value ? t(PROBLEMS[problem.value] ?? PROBLEMS.failed) : null));

const recordLabel = computed(() => {
  if (isSending.value || recorder.value.state.value === "working") return t("Checking…");
  if (recorder.value.state.value === "recording") {
    if (!isBrowserMode.value) return t("Recording… tap to stop");
    return speechListener.isListening.value ? t("Speak now… tap to stop") : t("Wait… the microphone is starting.");
  }
  return result.value ? t("Tap to try again") : t("Tap and say the sentence");
});

const canUseRecorder = computed(() => isReady.value && browserCanRecord.value && (data.value?.tries_left_today ?? 0) > 0);
const timeLeft = computed(() => Math.max(0, MAX_SECONDS - recorder.value.seconds.value));
</script>

<template>
  <section class="speak">
    <VProgressLinear v-if="isLoading && !data" indeterminate color="primary" />

    <div v-else-if="loadFailed && !data" class="speak__empty">
      <p>{{ $t("We could not load this page. Check your internet and try again.") }}</p>
      <button type="button" class="site-btn" @click="load()">{{ $t("Try again") }}</button>
    </div>

    <!-- ===== The list of sentences ===== -->
    <template v-else-if="!sentence">
      <header>
        <RouterLink :to="practiceRoute()" class="speak__back">
          <VIcon icon="tabler-chevron-left" size="18" />{{ $t("Practice") }}
        </RouterLink>
        <h1 class="speak__title">{{ $t("Speaking") }}</h1>
        <p class="speak__sub">{{ $t("Listen to a sentence, say it, and see which words were clear.") }}</p>
      </header>

      <p v-if="!isReady" class="speak__note" role="status">
        <VIcon icon="tabler-info-circle" size="20" />
        <span>{{ $t(PROBLEMS[data.not_ready_reason] ?? PROBLEMS.off) }}</span>
      </p>

      <p v-if="data.is_sample && isReady" class="speak__note speak__note--test" role="status">
        <VIcon icon="tabler-alert-triangle" size="20" />
        <span>{{ $t(TEST_MODE) }}</span>
      </p>

      <div v-if="data.levels.length > 1" class="speak__levels" role="group" :aria-label="$t('Level')">
        <button
          v-for="level in data.levels"
          :key="level.id"
          type="button"
          class="speak__level"
          :class="{ 'speak__level--on': level.code === data.level?.code }"
          :aria-pressed="level.code === data.level?.code"
          :disabled="isLoading"
          @click="chooseLevel(level.code)"
        >
          {{ level.code }}
        </button>
      </div>

      <div v-if="sentences.length && isReady" class="speak-progress" role="status">
        <span class="speak-progress__text">{{ $t("{done} of {total} sentences said well", { done: mastered, total: sentences.length }) }}</span>
        <span class="speak-progress__bar"><i :style="{ width: `${(mastered / sentences.length) * 100}%` }" /></span>
      </div>

      <p v-if="!sentences.length" class="speak__sub">{{ $t("No sentences to practise yet. Please come back soon.") }}</p>

      <ol class="speak__list" :aria-busy="isLoading">
        <li v-for="(item, index) in sentences" :key="item.id">
          <button type="button" class="speak-row" @click="open(index)">
            <span class="speak-row__text">
              <span class="speak-row__en" lang="en">{{ item.text }}</span>
              <span v-if="item.meaning_km" class="speak-row__km" lang="km">{{ item.meaning_km }}</span>
            </span>
            <span v-if="item.best_score !== null" class="speak-row__best" :title="$t('Your best score')">
              <span class="speak-stars" :aria-label="$t('{n} of 3 stars', { n: starsFor(item.best_score) })">
                <VIcon v-for="n in 3" :key="n" :icon="n <= starsFor(item.best_score) ? 'tabler-star-filled' : 'tabler-star'" size="14" :class="{ 'speak-stars--on': n <= starsFor(item.best_score) }" />
              </span>
              <span class="speak-score" :class="`speak-score--${scoreColor(item.best_score)}`">{{ item.best_score }}</span>
            </span>
            <VIcon v-else icon="tabler-microphone" size="20" class="speak-row__mic" />
          </button>
        </li>
      </ol>


    </template>

    <!-- ===== Practise one sentence ===== -->
    <template v-else>
      <header class="speak__head">
        <button type="button" class="speak__back" @click="backToList">
          <VIcon icon="tabler-chevron-left" size="18" />{{ $t("All sentences") }}
        </button>
        <span class="speak__count">{{ currentIndex + 1 }} / {{ sentences.length }}</span>
      </header>

      <div class="speak-card">
        <p class="speak-card__sentence" lang="en" aria-live="polite">
          <template v-for="(word, i) in shownWords" :key="i">
            <button
              v-if="word.color"
              type="button"
              class="speak-word"
              :class="`speak-word--${word.color}`"
              :aria-label="`${word.text} ${word.score}`"
              @click="speech.toggle(wordSound(word, i))"
            >{{ word.text }}</button>
            <span v-else>{{ word.text }}</span>{{ " " }}
          </template>
        </p>
        <p v-if="sentence.meaning_km" class="speak-card__km" lang="km">{{ sentence.meaning_km }}</p>

        <div class="speak-card__sounds">
          <button type="button" class="speak-card__listen" :disabled="!speech.canPlay(sentenceSound)" @click="speech.toggle(sentenceSound)">
            <VIcon :icon="speech.isPlaying(sentenceSound) ? 'tabler-player-stop' : 'tabler-volume'" size="20" />
            {{ $t("Listen") }}
          </button>
          <button type="button" class="speak-card__listen speak-card__listen--slow" :disabled="!speech.canPlay(slowSound)" @click="speech.toggle(slowSound)">
            <VIcon :icon="speech.isPlaying(slowSound) ? 'tabler-player-stop' : 'tabler-dots'" size="20" />
            {{ $t("Slow") }}
          </button>
        </div>
      </div>

      <!-- Record -->
      <div class="speak-rec">
        <button
          type="button"
          class="speak-rec__button"
          :class="{ 'speak-rec__button--on': recorder.state.value === 'recording' }"
          :disabled="!canUseRecorder || isSending || recorder.state.value === 'working'"
          :aria-label="recordLabel"
          @click="onRecordButton"
        >
          <VProgressCircular v-if="isSending || recorder.state.value === 'working'" indeterminate size="28" width="3" />
          <VIcon v-else :icon="recorder.state.value === 'recording' ? 'tabler-player-stop-filled' : 'tabler-microphone'" size="32" />
        </button>
        <p class="speak-rec__label" aria-live="polite">
          {{ recordLabel }}
          <span v-if="recorder.state.value === 'recording'" class="speak-rec__time">{{ timeLeft }}s</span>
        </p>
        <p v-if="isBrowserMode && recorder.state.value === 'recording' && recorder.heard.value" class="speak-rec__heard" lang="en">
          “{{ recorder.heard.value }}”
        </p>
        <p v-if="problemText" class="speak__problem" role="alert">{{ problemText }}</p>
        <p v-else-if="!isReady" class="speak__problem speak__problem--calm">{{ $t(PROBLEMS[data.not_ready_reason] ?? PROBLEMS.off) }}</p>
        <p v-else-if="!browserCanRecord" class="speak__problem">{{ $t(isBrowserMode ? PROBLEMS.no_listen : PROBLEMS.no_support) }}</p>
        <p v-else-if="!data.tries_left_today" class="speak__problem speak__problem--calm">{{ $t(PROBLEMS.daily_limit) }}</p>
      </div>

      <!-- Result -->
      <div v-if="result" class="speak-result">
        <p v-if="result.is_sample" class="speak__note speak__note--test" role="status">
          <VIcon icon="tabler-alert-triangle" size="20" />
          <span>{{ $t(TEST_MODE) }}</span>
        </p>
        <div class="speak-result__top">
          <span class="speak-result__score" :class="[`speak-result__score--${scoreColor(result.score)}`, { 'speak-result__score--party': isCelebrating }]">
            {{ result.score }}
            <i v-for="(spark, i) in sparks" v-show="isCelebrating" :key="i" class="speak-spark" :style="{ '--angle': spark.angle, '--color': spark.color }" aria-hidden="true" />
          </span>
          <div>
            <p class="speak-result__title">{{ scoreTitle }}</p>
            <span class="speak-stars speak-stars--big" :aria-label="$t('{n} of 3 stars', { n: starsFor(result.score) })">
              <VIcon v-for="n in 3" :key="n" :icon="n <= starsFor(result.score) ? 'tabler-star-filled' : 'tabler-star'" size="20" :class="{ 'speak-stars--on': n <= starsFor(result.score) }" />
            </span>
            <p v-if="result.is_new_best && sentence.tries > 1" class="speak-result__best">{{ $t("Your best score for this sentence!") }}</p>
            <p v-else-if="sentence.tries > 1" class="speak-result__best">{{ $t("Your best: {score}", { score: result.best_score }) }}</p>
          </div>
        </div>

        <!-- Browser mode: what the sentence says and what the browser heard, one under the other -->
        <div v-if="result.heard" class="speak-compare">
          <p class="speak-compare__row">
            <span class="speak-compare__label">{{ $t("Sentence") }}</span>
            <span lang="en">
              <template v-for="(word, i) in result.words" :key="i">
                <span class="speak-compare__word" :class="`speak-compare__word--${word.color}`">{{ word.text }}</span>{{ " " }}
              </template>
            </span>
          </p>
          <p class="speak-compare__row">
            <span class="speak-compare__label">{{ $t("You said") }}</span>
            <span lang="en" class="speak-compare__heard">{{ result.heard }}</span>
          </p>
        </div>

        <dl class="speak-result__parts" :class="{ 'speak-result__parts--two': scoreParts.length === 2 }">
          <div v-for="part in scoreParts" :key="part.label">
            <dt>{{ part.label }}</dt>
            <dd>{{ part.value }}</dd>
          </div>
        </dl>

        <ul class="speak-result__legend" :aria-label="$t('Colors')">
          <li><span class="speak-dot speak-dot--green" />{{ $t("Good") }}</li>
          <li><span class="speak-dot speak-dot--yellow" />{{ $t("Almost") }}</li>
          <li><span class="speak-dot speak-dot--red" />{{ $t("Practise it") }}</li>
        </ul>

        <div v-if="wordsToPractise.length" class="speak-result__words">
          <h2 class="speak-result__heading">{{ $t("Words to practise") }}</h2>
          <ul>
            <li v-for="word in wordsToPractise" :key="word.i" class="speak-fix">
              <button type="button" class="speak-fix__listen" :aria-label="$t('Listen')" @click="speech.toggle(wordSound(word, word.i))">
                <VIcon :icon="speech.isPlaying(wordSound(word, word.i)) ? 'tabler-player-stop' : 'tabler-volume'" size="18" />
              </button>
              <span class="speak-fix__text">
                <span class="speak-fix__word" :class="`speak-fix__word--${word.color}`" lang="en">{{ word.text.replace(/[.,!?;:"]/g, "") }}</span>
                <span class="speak-fix__note">{{ wordNote(word) }}</span>
              </span>
              <button
                v-if="canPractiseWords"
                type="button"
                class="speak-fix__say"
                :class="{ 'speak-fix__say--on': wordTry?.i === word.i && wordTry.state === 'listening', 'speak-fix__say--ok': wordTry?.i === word.i && wordTry.state === 'ok' }"
                :aria-label="$t('Say this word')"
                @click="wordTry?.i === word.i && wordTry.state === 'listening' ? finishWord() : sayWord(word)"
              >
                <VIcon :icon="wordTry?.i === word.i && wordTry.state === 'ok' ? 'tabler-check' : 'tabler-microphone'" size="18" />
              </button>
              <span v-else class="speak-score" :class="`speak-score--${word.color}`">{{ word.score }}</span>
            </li>
            <li v-if="wordTry && !['listening', 'checking'].includes(wordTry.state)" class="speak-fix__result" :class="`speak-fix__result--${wordTry.state}`" aria-live="polite">
              {{ wordTry.state === "ok" ? $t("Yes! That word was clear.") : wordTry.heard ? $t("We heard “{words}”. Listen, then try again.", { words: wordTry.heard }) : $t("We could not hear the word. Tap the mic, wait for “Speak now”, then say it clearly.") }}
            </li>
            <li v-else-if="wordTry" class="speak-fix__result" :class="{ 'speak-fix__result--wait': !wordListener.isListening.value }" aria-live="polite">
              {{ wordListener.isListening.value ? $t("Speak now: say the word.") : $t("Wait… the microphone is starting.") }}
            </li>
          </ul>
        </div>
        <p v-else class="speak-result__all-good">{{ $t("Every word was clear. Well done!") }}</p>

        <p v-if="!result.heard && result.extra_words?.length" class="speak-result__extra">
          {{ $t("You also said: {words}", { words: result.extra_words.join(", ") }) }}
        </p>
      </div>

      <div class="speak__actions">
        <button v-if="myVoiceUrl" type="button" class="site-link speak__link" @click="playMyVoice">
          <VIcon icon="tabler-player-play" size="18" />{{ $t("Hear my voice") }}
        </button>
        <!-- A good try: the next sentence becomes the main button -->
        <button v-if="hasNext && (result?.score ?? 0) >= GOOD_SCORE" type="button" class="site-btn speak__next" @click="open(currentIndex + 1)">
          {{ $t("Next sentence") }}
        </button>
        <button v-else-if="hasNext" type="button" class="site-link speak__link" @click="open(currentIndex + 1)">
          {{ $t("Next sentence") }}<VIcon icon="tabler-chevron-right" size="18" />
        </button>
        <button v-else type="button" class="site-link speak__link" @click="backToList">{{ $t("All sentences") }}</button>
      </div>
    </template>
  </section>
</template>

<style lang="scss" scoped>
.speak {
  display: flex;
  flex-direction: column;
  gap: 20px;
  max-width: 640px;
  margin-inline: auto;
}

.speak__title {
  font-size: clamp(28px, 4vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.speak__sub {
  margin-block-start: 4px !important;
  color: var(--brand-grey);
}

.speak__back {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  min-height: 44px;
  padding: 0;
  border: 0;
  background: none;
  color: var(--brand-blue) !important;
  font: inherit;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}

.speak__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.speak__count {
  color: var(--brand-grey);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.speak__note {
  display: flex;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 12px;
  background: var(--brand-blue-soft);
  color: var(--brand-ink);
  font-size: 15px;

  .v-icon {
    flex: none;
    margin-block-start: 2px;
    color: var(--brand-blue);
  }
}

.speak__note--test {
  background: var(--brand-orange-soft, #fff4ea);

  .v-icon {
    color: var(--brand-orange-text, #b4541a);
  }
}

.speak-progress {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.speak-progress__text {
  color: var(--brand-grey);
  font-size: 14px;
  font-weight: 600;
}

.speak-progress__bar {
  overflow: hidden;
  height: 8px;
  border-radius: 999px;
  background: var(--brand-line);

  i {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--brand-green);
    transition: width 0.4s ease;
  }
}

.speak-row__best {
  display: flex;
  flex: none;
  flex-direction: column;
  align-items: center;
  gap: 2px;
}

.speak-stars {
  display: inline-flex;
  gap: 1px;
  color: var(--brand-line);

  &--big {
    margin-block-start: 4px;
  }

  .speak-stars--on {
    color: var(--brand-amber);
  }
}

.speak-card__sounds {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.speak-card__listen--slow {
  background: transparent !important;
  box-shadow: inset 0 0 0 1.5px var(--brand-blue-soft);
}

.speak-compare {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 12px 14px;
  border-radius: 12px;
  background: var(--brand-bg-alt);
}

.speak-compare__row {
  display: grid;
  grid-template-columns: 84px 1fr;
  gap: 8px;
  line-height: 1.5;
}

.speak-compare__label {
  color: var(--brand-grey);
  font-size: 14px;
}

.speak-compare__word {
  font-weight: 600;

  &--green {
    color: var(--brand-green-text);
  }

  &--yellow {
    color: var(--brand-orange-text);
  }

  &--red {
    color: var(--brand-red-text);
    text-decoration: underline wavy;
    text-underline-offset: 3px;
  }
}

.speak-compare__heard {
  font-style: italic;
}

.speak-fix__say {
  display: grid;
  flex: none;
  place-items: center;
  width: 44px;
  height: 44px;
  border: 1.5px solid var(--brand-line);
  border-radius: 50%;
  background: var(--brand-bg);
  color: var(--brand-blue);
  cursor: pointer;

  &--on {
    border-color: var(--brand-red);
    background: var(--brand-red);
    color: #fff;
  }

  &--ok {
    border-color: var(--brand-green);
    background: var(--brand-green-soft);
    color: var(--brand-green-text);
  }
}

.speak-fix__result--wait {
  color: var(--brand-grey);
}

.speak-fix__result {
  padding: 8px 12px;
  border-radius: 10px;
  background: var(--brand-bg-alt);
  font-size: 14px;

  &--ok {
    background: var(--brand-green-soft);
    color: var(--brand-green-text);
  }
}

.speak-result__score {
  position: relative;
}

// Celebration: a short pop and a few sparks (no movement with "reduce motion")
.speak-result__score--party {
  animation: speak-pop 0.5s ease-out;
}

.speak-spark {
  position: absolute;
  inset-block-start: 50%;
  inset-inline-start: 50%;
  width: 7px;
  height: 7px;
  margin: -3.5px;
  border-radius: 50%;
  background: var(--color);
  animation: speak-spark 0.9s ease-out both;
}

@keyframes speak-pop {
  50% {
    transform: scale(1.12);
  }
}

@keyframes speak-spark {
  from {
    opacity: 1;
    transform: rotate(var(--angle)) translateY(0);
  }

  to {
    opacity: 0;
    transform: rotate(var(--angle)) translateY(-54px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .speak-result__score--party,
  .speak-spark {
    animation: none;
  }

  .speak-spark {
    display: none;
  }
}

.speak__next {
  width: 100%;
  max-width: 360px;
}

.speak__levels {
  display: flex;
  gap: 8px;
  overflow-x: auto;
}

.speak__level {
  min-width: 56px;
  min-height: 40px;
  padding-inline: 16px;
  border: 1.5px solid var(--brand-line);
  border-radius: 999px;
  background: var(--brand-bg);
  color: var(--brand-ink);
  font: inherit;
  font-weight: 600;
  cursor: pointer;

  &--on {
    border-color: var(--brand-blue);
    background: var(--brand-blue);
    color: #fff;
  }

  &:focus-visible {
    outline: 2px solid var(--brand-blue);
    outline-offset: 2px;
  }
}

.speak__list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.speak-row {
  display: flex;
  align-items: center;
  gap: 14px;
  width: 100%;
  min-height: 64px;
  padding: 12px 16px;
  border: 1.5px solid var(--brand-line);
  border-radius: 16px;
  background: var(--brand-bg);
  color: var(--brand-ink);
  font: inherit;
  text-align: start;
  cursor: pointer;
  transition: border-color 0.15s;

  &:hover {
    border-color: #bfd0fa;
  }

  &:focus-visible {
    outline: 2px solid var(--brand-blue);
    outline-offset: 2px;
  }
}

.speak-row__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.speak-row__en {
  font-weight: 600;
}

.speak-row__km,
.speak-card__km {
  color: var(--brand-grey);
  font-size: 15px;
  line-height: 1.7;
}

.speak-row__mic {
  flex: none;
  color: var(--brand-grey);
}

// A score in a small round box: green / yellow (almost) / red
.speak-score {
  display: grid;
  flex: none;
  place-items: center;
  min-width: 40px;
  height: 32px;
  padding-inline: 8px;
  border-radius: 10px;
  font-size: 15px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;

  &--green {
    background: var(--brand-green-soft);
    color: var(--brand-green-text);
  }

  &--yellow {
    background: var(--brand-orange-soft);
    color: var(--brand-orange-text);
  }

  &--red {
    background: var(--brand-red-soft);
    color: var(--brand-red-text);
  }
}

.speak-card {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 24px 20px;
  border-radius: 20px;
  background: var(--brand-bg-alt);
}

.speak-card__sentence {
  font-size: clamp(24px, 6vw, 30px);
  font-weight: 700;
  letter-spacing: -0.01em;
  line-height: 1.45;
}

// A scored word: tap it to hear it
.speak-word {
  padding: 0 4px;
  border: 0;
  border-block-end: 3px solid transparent;
  border-radius: 6px;
  background: none;
  color: inherit;
  font: inherit;
  cursor: pointer;

  &--green {
    background: var(--brand-green-soft);
    border-block-end-color: var(--brand-green);
    color: var(--brand-green-text);
  }

  &--yellow {
    background: var(--brand-orange-soft);
    border-block-end-color: var(--brand-amber);
    color: var(--brand-orange-text);
  }

  &--red {
    background: var(--brand-red-soft);
    border-block-end-color: var(--brand-red);
    color: var(--brand-red-text);
  }

  &:focus-visible {
    outline: 2px solid var(--brand-blue);
    outline-offset: 2px;
  }
}

.speak-card__listen {
  display: inline-flex;
  align-self: flex-start;
  align-items: center;
  gap: 6px;
  min-height: 44px;
  padding-inline: 16px;
  border: 0;
  border-radius: 999px;
  background: var(--brand-blue-soft);
  color: var(--brand-blue);
  font: inherit;
  font-weight: 600;
  cursor: pointer;

  &:disabled {
    opacity: 0.5;
    cursor: default;
  }
}

.speak-rec {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  text-align: center;
}

.speak-rec__button {
  display: grid;
  place-items: center;
  width: 80px;
  height: 80px;
  border: 0;
  border-radius: 50%;
  background: var(--brand-blue);
  color: #fff;
  cursor: pointer;
  transition: background 0.15s, transform 0.15s;

  &:hover:not(:disabled) {
    background: var(--brand-blue-dark);
  }

  &:focus-visible {
    outline: 3px solid var(--brand-blue);
    outline-offset: 3px;
  }

  &:disabled {
    background: var(--brand-line);
    color: var(--brand-grey);
    cursor: default;
  }

  // Recording: red, with a soft ring that grows and fades
  &--on {
    background: var(--brand-red);
    animation: speak-pulse 1.4s ease-out infinite;

    &:hover:not(:disabled) {
      background: var(--brand-red-text);
    }
  }
}

@keyframes speak-pulse {
  from {
    box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.35);
  }

  to {
    box-shadow: 0 0 0 18px rgba(220, 38, 38, 0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .speak-rec__button--on {
    animation: none;
  }
}

.speak-rec__label {
  color: var(--brand-ink);
  font-weight: 600;
}

.speak-rec__time {
  margin-inline-start: 6px;
  color: var(--brand-grey);
  font-variant-numeric: tabular-nums;
}

.speak__problem {
  max-width: 440px;
  color: var(--brand-red-text);
  font-size: 15px;

  &--calm {
    color: var(--brand-grey);
  }
}

.speak-result {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 20px;
  border: 1.5px solid var(--brand-line);
  border-radius: 20px;
}

.speak-result__top {
  display: flex;
  align-items: center;
  gap: 16px;
}

.speak-result__score {
  display: grid;
  flex: none;
  place-items: center;
  width: 72px;
  height: 72px;
  border: 4px solid currentColor;
  border-radius: 50%;
  font-size: 26px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;

  &--green {
    color: var(--brand-green-text);
  }

  &--yellow {
    color: var(--brand-orange-text);
  }

  &--red {
    color: var(--brand-red-text);
  }
}

.speak-result__title {
  font-size: 18px;
  font-weight: 700;
  line-height: 1.4;
}

.speak-result__best {
  margin-block-start: 2px !important;
  color: var(--brand-grey);
  font-size: 14px;
}

.speak-result__parts {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  margin: 0;

  div {
    padding: 10px 8px;
    border-radius: 12px;
    background: var(--brand-bg-alt);
    text-align: center;
  }

  dt {
    color: var(--brand-grey);
    font-size: 13px;
    line-height: 1.3;
  }

  dd {
    margin: 2px 0 0;
    font-size: 20px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
  }
}

.speak-result__parts--two {
  grid-template-columns: repeat(2, 1fr);
}

.speak-rec__heard {
  max-width: 440px;
  color: var(--brand-grey);
  font-style: italic;
}

.speak-result__legend {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  margin: 0;
  padding: 0;
  color: var(--brand-grey);
  font-size: 14px;
  list-style: none;

  li {
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
}

.speak-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;

  &--green {
    background: var(--brand-green);
  }

  &--yellow {
    background: var(--brand-amber);
  }

  &--red {
    background: var(--brand-red);
  }
}

.speak-result__heading {
  margin-block-end: 8px;
  font-size: 16px;
  font-weight: 700;
}

.speak-result__words ul {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.speak-fix {
  display: flex;
  align-items: center;
  gap: 12px;
}

.speak-fix__listen {
  display: grid;
  flex: none;
  place-items: center;
  width: 44px;
  height: 44px;
  border: 0;
  border-radius: 12px;
  background: var(--brand-blue-soft);
  color: var(--brand-blue);
  cursor: pointer;
}

.speak-fix__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.speak-fix__word {
  font-weight: 700;

  &--yellow {
    color: var(--brand-orange-text);
  }

  &--red {
    color: var(--brand-red-text);
  }
}

.speak-fix__note {
  color: var(--brand-grey);
  font-size: 14px;
  line-height: 1.5;
}

.speak-result__all-good {
  color: var(--brand-green-text);
  font-weight: 600;
}

.speak-result__extra {
  color: var(--brand-grey);
  font-size: 14px;
}

.speak__actions {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
}

.speak__link {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  min-height: 44px;
  border: 0;
  background: none;
  font: inherit;
  cursor: pointer;
}

.speak__empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding-block: 40px;
  text-align: center;
}
</style>
