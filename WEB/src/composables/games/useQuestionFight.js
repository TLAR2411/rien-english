import { FIGHT, moveFor } from "@/composables/games/useTypingFight";
import { normalizeAnswer } from "@/constants/games";

/**
 * Typing Fight "Question" mode rules (T87), to show the fight live. Against the computer only.
 * Laravel checks every answer (API TypingFightQuestions) — the browser never knows the right answer
 * before it is sent. Keep the rules the same as the server:
 *
 * - A question with 3 answers (one is right) and a clock (`round_seconds` for each question).
 * - The student types one answer: only keys that fit one of the 3 answers are taken (a typo never
 *   costs the question; Backspace to change). When the typed text is a whole answer, it is sent.
 * - Right → the computer loses `damage` HP (20). Wrong, or time up → the student loses `hit` HP
 *   (Easy / Normal / Hard), and the right answer shows for a moment.
 * - HP 0 = knock-out. After the last question more HP wins (same HP = draw).
 * - A student's game: the server's HP is used, and the answer that ends the fight brings the saved
 *   result (`server` in onEnd).
 *
 * Gives the same parts as useTypingFight that the fight screen uses (phase, clock, you, cpu, type…).
 */

/** Keys an answer can have besides the letters and space. */
export const ANSWER_MARKS = ["'", "-"];

/** A key Question mode takes: a letter, a space, ' or -. */
export const isAnswerKey = (key) => /^[A-Za-z ]$/.test(key ?? "") || ANSWER_MARKS.includes(key);

// How long the answer stays on screen before the next question (a wrong one: time to read the right answer)
const RIGHT_PAUSE_MS = 1400;
const WRONG_PAUSE_MS = 2800;

/**
 * @param {(hit: { by: "you" | "cpu", move: string, damage: number }) => void} onHit
 * @param {(result: object) => void} onEnd  the result seen in the browser (+ `server`: the saved result, students)
 * @param {(index: number, answer: string | null) => Promise<{ right: boolean, answer: string, hp?: object, result?: object }>} check
 */
export function useQuestionFight({ onHit = () => {}, onEnd = () => {}, check }) {
  const phase = ref("ready"); // ready → play → over
  const status = ref("ask"); // ask → sending → shown (or failed: the answer could not be checked)
  const secondsLeft = ref(0);
  const index = ref(0);
  const typed = ref("");
  // The answer just checked: right or not, the right answer, what was typed (null = time up)
  const shown = reactive({ right: false, answer: "", chosen: null });

  // The same shape as useTypingFight (the fight screen reads it); there is no word here
  const you = reactive({ hp: FIGHT.maxHp, word: null, index: 0, letter: 0, wrong: false, clean: 0, wait: "" });
  const cpu = reactive({ hp: FIGHT.maxHp, word: null, letter: 0, wait: "" });
  const stats = { right: 0, wrong: 0, missed: [] };

  let seconds = 15;
  let hit = 0;
  let damage = 0;
  let startedAt = 0;
  let deadline = 0;
  let clock = null;
  let pause = null;
  let sent = null; // the answer being checked (to send again after a failure)
  let serverResult = null;

  const questions = shallowRef([]); // from the server: [{ question, answers: [3] }]
  const question = computed(() => questions.value[index.value] ?? null);
  const count = computed(() => questions.value.length);

  /** The answers that still fit what was typed (indexes). */
  const fitting = computed(() => {
    const start = normalizeAnswer(typed.value);
    return (question.value?.answers ?? []).flatMap((answer, i) => (normalizeAnswer(answer).startsWith(start) ? [i] : []));
  });

  const now = () => Math.round(performance.now() - startedAt);

  /** Start a round: game = { questions, round_seconds (one question), hit, damage } from the server. */
  const start = (game) => {
    stop();
    questions.value = game.questions ?? [];
    seconds = game.round_seconds;
    hit = game.hit;
    damage = game.damage;
    serverResult = null;
    Object.assign(you, { hp: FIGHT.maxHp, wrong: false });
    cpu.hp = FIGHT.maxHp;
    Object.assign(stats, { right: 0, wrong: 0, missed: [] });
    startedAt = performance.now();
    phase.value = "play";
    ask(0);
  };

  /** Show question `i` and start its clock. */
  function ask(i) {
    index.value = i;
    typed.value = "";
    you.wrong = false;
    status.value = "ask";
    secondsLeft.value = seconds;
    deadline = performance.now() + seconds * 1000;
    clearInterval(clock);
    clock = setInterval(() => {
      const left = Math.max(0, Math.ceil((deadline - performance.now()) / 1000));
      secondsLeft.value = left;
      if (left <= 0) send(null); // time up
    }, 250);
  }

  /** The player typed a key (a letter, a space, ' or -). A key that fits no answer is not taken. */
  const type = (key) => {
    if (phase.value !== "play" || status.value !== "ask") return;
    // Two spaces, or a space first, would never fit: ignore
    if (key === " " && (typed.value === "" || typed.value.endsWith(" "))) return;
    const next = typed.value + key.toLowerCase();
    const answers = question.value.answers.map(normalizeAnswer);
    if (!answers.some((answer) => answer.startsWith(next))) {
      // A small nudge: the key shakes, nothing is lost
      you.wrong = false;
      nextTick(() => (you.wrong = true));
      return;
    }
    you.wrong = false;
    typed.value = next;
    const whole = answers.indexOf(next);
    if (whole !== -1) send(question.value.answers[whole]);
  };

  const backspace = () => {
    if (phase.value !== "play" || status.value !== "ask") return;
    typed.value = typed.value.slice(0, -1);
    you.wrong = false;
  };

  /** Send the answer (null = time up) to be checked. */
  function send(answer) {
    if (status.value !== "ask" && status.value !== "failed") return;
    clearInterval(clock);
    status.value = "sending";
    sent = answer;
    const at = index.value;
    check(at, answer)
      .then((reply) => apply(at, answer, reply))
      .catch(() => {
        if (phase.value === "play" && index.value === at) status.value = "failed";
      });
  }

  /** Send the same answer again (after the internet failed). */
  const retry = () => status.value === "failed" && send(sent);

  /** The server checked the answer: show it, the right boxer hits, then the next question or the end. */
  function apply(at, answer, reply) {
    if (phase.value !== "play" || index.value !== at) return;
    Object.assign(shown, { right: reply.right, answer: reply.answer, chosen: answer });
    status.value = "shown";
    if (reply.result) serverResult = reply.result;

    const before = { you: you.hp, cpu: cpu.hp };
    if (reply.right) {
      stats.right += 1;
      cpu.hp = Math.max(0, cpu.hp - damage);
    } else {
      stats.wrong += 1;
      stats.missed.push({ question: question.value.question, answer: reply.answer, chosen: answer });
      you.hp = Math.max(0, you.hp - hit);
    }
    // A student's game: the server's health is the real one
    if (reply.hp) {
      you.hp = reply.hp.you;
      cpu.hp = reply.hp.cpu;
    }

    if (reply.right) onHit({ by: "you", move: moveFor(reply.answer.replace(/[^a-z]/gi, "")), damage: before.cpu - cpu.hp });
    else onHit({ by: "cpu", move: "punch", damage: before.you - you.hp });

    // A knock-out ends the fight at once (that blow is the finisher)
    if (you.hp <= 0 || cpu.hp <= 0) return end(true);
    const last = at >= questions.value.length - 1;
    pause = setTimeout(() => (last ? end(false) : ask(at + 1)), reply.right ? RIGHT_PAUSE_MS : WRONG_PAUSE_MS);
  }

  function end(knockOut) {
    if (phase.value !== "play") return;
    clearInterval(clock);
    clearTimeout(pause);
    phase.value = "over";
    const played = stats.right + stats.wrong;
    let result = "draw";
    if (cpu.hp <= 0 || you.hp > cpu.hp) result = "win";
    else if (you.hp < cpu.hp) result = "lose";
    onEnd({
      kind: "question",
      result,
      knock_out: knockOut,
      seconds: Math.max(1, Math.round(now() / 1000)),
      gap: Math.abs(you.hp - cpu.hp),
      wpm: 0,
      accuracy: played ? Math.round((stats.right / played) * 100) : 0,
      words: stats.right,
      mistakes: stats.wrong,
      missed: [...stats.missed],
      keys: [],
      server: serverResult,
    });
  }

  /** Stop without a result (the player left). */
  function stop() {
    clearInterval(clock);
    clearTimeout(pause);
    phase.value = "ready";
  }

  onBeforeUnmount(stop);

  const elapsed = () => (phase.value === "play" ? now() : 0);
  const computerDelay = () => 0;

  return {
    phase,
    status,
    secondsLeft,
    you,
    cpu,
    index,
    count,
    question,
    typed,
    fitting,
    shown,
    start,
    type,
    backspace,
    retry,
    stop,
    elapsed,
    computerDelay,
  };
}
