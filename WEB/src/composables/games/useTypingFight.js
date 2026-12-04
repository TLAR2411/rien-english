/**
 * Typing Fight rules (T79, T80), to show the fight live. The page and the computer player call it;
 * it changes health and tells the page what happened (onHit) so it can animate.
 * The final result is worked out again by Laravel from the keys typed (API TypingFightReplay),
 * with the same rules — keep both the same:
 *
 * - Both fighters start with 100 HP. The round lasts `roundSeconds`. HP 0 = knock-out.
 *   When time is up, more HP wins (same HP = draw).
 * - Word typed right → attack: punch, or kick for long words (7+ letters).
 *   Damage = 4 + word length, at most 15.
 * - Wrong letter → the one who typed it is hit (−3 HP) and must type the right letter.
 * - 3 words in a row without a wrong letter → a super combo (double damage): my ultimate.
 * - Against the computer: 3 wrong letters in a row (no right letter between) → the computer's
 *   ultimate: double the damage of its word.
 * - An ultimate pauses the fight for both sides for `ultimateMs` (the round clock keeps going): my keys
 *   do nothing and my next word is hidden, the computer's moves wait. With a friend each browser stops
 *   its own typing, and the server gives no damage for a word finished during the pause.
 * - The words come in the server's order (from the start again when all are typed).
 */
export const FIGHT = {
  maxHp: 100,
  missDamage: 3,
  kickLetters: 7,
  maxDamage: 15,
  combo: 3,
  ultimateMs: 2800, // TypingFightReplay::ULTIMATE_MS on the server
  wrongInRow: 3, // TypingFightReplay::WRONG_IN_ROW
};

export const damageFor = (word) => Math.min(FIGHT.maxDamage, 4 + word.length);
export const moveFor = (word) => (word.length >= FIGHT.kickLetters ? "kick" : "punch");

/**
 * @param {(hit: { by: "you" | "cpu", move: string, damage: number, small?: boolean, reason?: "mistakes" }) => void} onHit
 * @param {(result: object) => void} onEnd  the result seen in the browser (the server's result replaces it)
 * Friend mode (T82, `friend: true`): the other side is a friend, not the computer.
 * - every finished word goes to onWord(index, keys) (the page sends it to the server)
 * - health comes from the server (syncHp); a knock-out or the clock never ends the fight here:
 *   at 0 seconds onTimeUp() is called and the server says when it is over
 * @param {(index: number, keys: Array<[number, string]>) => void} onWord
 * @param {() => void} onTimeUp
 */
export function useTypingFight({ onHit = () => {}, onEnd = () => {}, onWord = () => {}, onTimeUp = () => {}, friend = false } = {}) {
  const phase = ref("ready"); // ready → play → over (friend mode: play → wait for the server)
  const secondsLeft = ref(0);

  // wait: "" | "stunned" (hit by an ultimate) | "ultimate" (doing one) — the page shows it
  const you = reactive({ hp: FIGHT.maxHp, word: null, index: 0, letter: 0, wrong: false, clean: 0, wait: "" });
  const cpu = reactive({ hp: FIGHT.maxHp, word: null, letter: 0, wait: "" });
  const stats = { words: 0, good: 0, mistakes: 0, missed: new Map() };

  // Every key typed: [ms after the round started, letter] — sent to the server at the end
  let keys = [];
  let wordKeys = []; // the keys of the word being typed (friend mode: sent with it)
  let words = [];
  let cpuWords = [];
  let wordIndex = 0;
  let cpuIndex = 0;
  let wordMistakes = 0;
  let wrongInRow = 0;
  let startedAt = 0;
  let roundMs = 0;
  let clock = null;

  // Ultimates pause the fight: until when (ms on the round clock); the computer's moves are pushed back `cpuDelay` ms
  let youPausedUntil = 0;
  let cpuPausedUntil = 0;
  let cpuDelay = 0;
  const waitTimers = new Map();

  const now = () => Math.round(performance.now() - startedAt);

  const nextWord = () => {
    you.index = wordIndex;
    you.word = words[wordIndex++ % words.length];
    you.letter = 0;
    you.wrong = false;
    wordMistakes = 0;
    wordKeys = [];
  };

  const nextCpuWord = () => {
    cpu.word = cpuWords[cpuIndex++ % cpuWords.length];
    cpu.letter = 0;
  };

  const hurt = (side, damage) => {
    side.hp = Math.max(0, side.hp - damage);
  };

  const isOver = () => you.hp <= 0 || cpu.hp <= 0;

  /** Show what `side` waits for ("stunned" / "ultimate") for `ms`. */
  const showWait = (side, wait, ms) => {
    side.wait = wait;
    clearTimeout(waitTimers.get(side));
    waitTimers.set(side, setTimeout(() => (side.wait = ""), ms));
  };

  /**
   * An ultimate at `at` ms (`by` "you" | "cpu") pauses the fight for both. The computer's clock stops
   * (a pause during a pause only makes it longer) — the same as TypingFightReplay::pause() on the server.
   */
  const pauseFight = (at, by) => {
    const until = at + FIGHT.ultimateMs;
    if (!friend) cpuDelay += until - Math.max(cpuPausedUntil, at);
    cpuPausedUntil = until;
    youPausedUntil = until;
    showWait(you, by === "you" ? "ultimate" : "stunned", FIGHT.ultimateMs);
    showWait(cpu, by === "cpu" ? "ultimate" : "stunned", FIGHT.ultimateMs);
  };

  /**
   * Start a round: words = [{ word, meaning_km, meaning_en }], computerWords = ["dog", …], both in the server's order.
   * alreadyMs: the round started this long ago (friend mode: both clocks follow the server).
   */
  const start = (gameWords, roundSeconds, computerWords = [], alreadyMs = 0) => {
    stop();
    words = gameWords;
    cpuWords = (computerWords.length ? computerWords : gameWords.map((w) => w.word)).map((word) => ({ word }));
    wordIndex = 0;
    cpuIndex = 0;
    keys = [];
    Object.assign(you, { hp: FIGHT.maxHp, clean: 0, wait: "" });
    Object.assign(cpu, { hp: FIGHT.maxHp, wait: "" });
    youPausedUntil = 0;
    cpuPausedUntil = 0;
    cpuDelay = 0;
    wrongInRow = 0;
    Object.assign(stats, { words: 0, good: 0, mistakes: 0, missed: new Map() });
    nextWord();
    nextCpuWord();
    roundMs = roundSeconds * 1000;
    secondsLeft.value = roundSeconds;
    startedAt = performance.now() - Math.max(0, alreadyMs);
    phase.value = "play";
    clock = setInterval(() => {
      const left = Math.max(0, Math.ceil((roundMs - now()) / 1000));
      secondsLeft.value = left;
      if (left > 0) return;
      if (!friend) return end(false);
      clearInterval(clock);
      phase.value = "wait";
      onTimeUp();
    }, 250);
  };

  /** The player typed one letter (a–z). */
  const type = (letter) => {
    if (phase.value !== "play" || !you.word) return;
    const ms = now();
    if (ms >= roundMs) return friend ? undefined : end(false);
    if (ms < youPausedUntil) return; // an ultimate is on: keys do nothing
    keys.push([ms, letter]);
    wordKeys.push([ms, letter]);
    const word = you.word.word;

    if (letter === word[you.letter]) {
      wrongInRow = 0;
      you.letter += 1;
      you.wrong = false;
      stats.good += 1;
      if (you.letter >= word.length) finishWord(ms);
      return;
    }

    // Wrong letter: you get hit
    you.wrong = true;
    you.clean = 0;
    wordMistakes += 1;
    stats.mistakes += 1;
    stats.missed.set(word, you.word);
    hurt(you, FIGHT.missDamage);
    onHit({ by: "cpu", move: "punch", damage: FIGHT.missDamage, small: true });
    if (!friend && (wrongInRow += 1) >= FIGHT.wrongInRow) cpuUltimate(ms);
    if (isOver() && !friend) end(true);
  };

  /** 3 wrong letters in a row: the computer's ultimate on the student. */
  const cpuUltimate = (ms) => {
    wrongInRow = 0;
    const damage = damageFor(cpu.word.word) * 2;
    hurt(you, damage);
    pauseFight(ms, "cpu");
    onHit({ by: "cpu", move: "special", damage, reason: "mistakes" });
  };

  const finishWord = (ms) => {
    const word = you.word.word;
    let damage = damageFor(word);
    let move = moveFor(word);
    stats.words += 1;
    you.clean = wordMistakes === 0 ? you.clean + 1 : 0;
    if (you.clean >= FIGHT.combo) {
      damage *= 2;
      move = "special";
      you.clean = 0;
      pauseFight(ms, "you");
    }
    hurt(cpu, damage);
    onHit({ by: "you", move, damage });
    onWord(you.index, wordKeys);
    if (isOver() && !friend) return end(true);
    nextWord();
  };

  /** The computer typed its next letter right. */
  const cpuLetter = () => {
    if (phase.value !== "play") return;
    cpu.letter += 1;
    if (cpu.letter < cpu.word.word.length) return;

    const word = cpu.word.word;
    hurt(you, damageFor(word));
    onHit({ by: "cpu", move: moveFor(word), damage: damageFor(word) });
    if (isOver()) end(true);
    else nextCpuWord();
  };

  /** The computer typed a wrong letter: it gets hit. */
  const cpuMistake = () => {
    if (phase.value !== "play") return;
    hurt(cpu, FIGHT.missDamage);
    onHit({ by: "you", move: "punch", damage: FIGHT.missDamage, small: true });
    if (isOver()) end(true);
  };

  const end = (knockOut) => {
    if (phase.value !== "play") return;
    clearInterval(clock);
    phase.value = "over";
    const seconds = Math.max(1, Math.round(Math.min(now(), roundMs) / 1000));
    const typed = stats.good + stats.mistakes;
    onEnd({
      result: you.hp > cpu.hp ? "win" : you.hp < cpu.hp ? "lose" : "draw",
      knock_out: knockOut,
      seconds,
      gap: Math.abs(you.hp - cpu.hp),
      wpm: Math.round(stats.good / 5 / (seconds / 60)),
      accuracy: typed ? Math.round((stats.good / typed) * 100) : 0,
      words: stats.words,
      mistakes: stats.mistakes,
      missed: [...stats.missed.values()].slice(0, 5),
      keys: [...keys],
    });
  };

  /** Stop without a result (the player left). */
  function stop() {
    clearInterval(clock);
    waitTimers.forEach(clearTimeout);
    phase.value = "ready";
  }

  onBeforeUnmount(stop);

  /** ms since the round started (the computer player plays its moves on this clock). */
  const elapsed = () => (phase.value === "play" ? now() : 0);

  /** How far the computer's moves are pushed back by ultimates (ms). */
  const computerDelay = () => cpuDelay;

  /** Friend mode: my friend's super combo (their ultimate) pauses the fight. */
  const friendUltimate = () => pauseFight(now(), "cpu");

  /**
   * Friend mode: health from the server. The wrong letters of the word being typed are not on
   * the server yet (they go with the word), so they stay counted here.
   */
  const syncHp = (yourHp, friendHp) => {
    you.hp = Math.max(0, yourHp - wordMistakes * FIGHT.missDamage);
    cpu.hp = Math.max(0, friendHp);
  };

  /** Friend mode: the friend's word and letter (from their typing, for looks only). */
  const setOpponent = (index, letter) => {
    if (!words.length) return;
    cpu.word = cpuWords[index % cpuWords.length];
    cpu.letter = Math.min(letter, cpu.word.word.length);
  };

  return {
    phase, secondsLeft, you, cpu, start, type, cpuLetter, cpuMistake, stop, elapsed, computerDelay, friendUltimate, syncHp, setOpponent,
  };
}
