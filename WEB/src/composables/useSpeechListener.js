/**
 * Free speaking checks (T104): the browser's own speech recognition (Web Speech API) writes down
 * what the student says, in American English. Laravel then compares the words with the sentence.
 * Works in Chrome, Edge, Safari and on Android phones (they use the internet to listen); not in Firefox.
 * Same shape as useSpeakingRecorder, so the Speaking page can use either:
 *
 *   const listener = useSpeechListener({ maxSeconds: 15, onEnd: () => finish() })
 *   await listener.start()                       // asks for the microphone the first time
 *   const { transcripts } = await listener.stop() // the browser's guesses, best first
 *   listener.state: idle | recording   listener.heard: the words heard so far (live)
 *   listener.error: null | "no_listen" | "denied" | "not_heard" | "network" | "failed"
 */
const Recognition = typeof window !== "undefined" ? window.SpeechRecognition || window.webkitSpeechRecognition : null;

export const canListen = () => !!Recognition;

const MAX_GUESSES = 3;

export function useSpeechListener({ maxSeconds = 15, onEnd = null, lang = "en-US" } = {}) {
  const state = ref("idle");
  const seconds = ref(0);
  const error = ref(null);
  const heard = ref("");

  let recognition = null;
  let guesses = [];
  let timer = null;
  let ended = null;
  let running = false;

  const clearTimer = () => {
    clearInterval(timer);
    timer = null;
  };

  /** Each result's guesses joined: guess k = the k-th guess of every part (or its best one). */
  const collect = (results) => {
    const parts = Array.from(results);
    heard.value = parts.map((r) => r[0]?.transcript ?? "").join(" ").trim();
    guesses = Array.from({ length: MAX_GUESSES }, (_, k) =>
      parts.map((r) => (r[k] ?? r[0])?.transcript ?? "").join(" ").replace(/\s+/g, " ").trim(),
    ).filter((text, k, all) => text && all.indexOf(text) === k);
  };

  const start = async () => {
    error.value = null;
    heard.value = "";
    guesses = [];
    if (!Recognition) {
      error.value = "no_listen";
      return false;
    }

    recognition = new Recognition();
    recognition.lang = lang;
    recognition.interimResults = true;
    recognition.maxAlternatives = MAX_GUESSES;
    recognition.continuous = false; // stops by itself when the student stops speaking

    recognition.onresult = (event) => collect(event.results);
    recognition.onerror = (event) => {
      error.value =
        {
          "not-allowed": "denied",
          "service-not-allowed": "denied",
          "audio-capture": "denied",
          "no-speech": "not_heard",
          network: "network",
          aborted: null,
        }[event.error] ?? "failed";
    };
    ended = new Promise((resolve) => {
      recognition.onend = () => {
        clearTimer();
        const wasRunning = running;
        running = false;
        resolve();
        // Ended by itself (silence or time limit): the page sends what was heard
        if (wasRunning) onEnd?.();
      };
    });

    try {
      recognition.start();
    } catch {
      error.value = "failed";
      return false;
    }
    running = true;
    state.value = "recording";
    seconds.value = 0;
    const startedAt = Date.now();
    timer = setInterval(() => {
      seconds.value = Math.floor((Date.now() - startedAt) / 1000);
      if (Date.now() - startedAt >= maxSeconds * 1000) recognition?.stop();
    }, 200);

    return true;
  };

  /** Stop and get { transcripts }, or null when nothing was heard (error says why). */
  const stop = async () => {
    if (!recognition) return null;
    if (running) {
      running = false;
      recognition.stop();
    }
    await ended;
    recognition = null;
    state.value = "idle";
    if (!guesses.length) {
      error.value ??= "not_heard";
      return null;
    }

    return { transcripts: guesses };
  };

  /** Leave without sending. */
  const cancel = () => {
    running = false;
    clearTimer();
    recognition?.abort();
    recognition = null;
    state.value = "idle";
  };

  onBeforeUnmount(cancel);

  return { state, seconds, error, heard, start, stop, cancel, maxSeconds };
}
