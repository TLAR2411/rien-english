import { FIGHT, moveFor } from "@/composables/games/useTypingFight";

/**
 * Typing Fight "Paragraph" mode rules (T86), to show the fight live. Against the computer only.
 * The final result is worked out again by Laravel from the keys typed (API TypingFightParagraphReplay),
 * with the same rules — keep both the same:
 *
 * - The student types the paragraph exactly as it is shown (typedText: one space between words):
 *   capital letters must be capital ("F", not "f") and . , ! ? ' " : ; - must be typed too.
 * - Both fighters start with 100 HP. The computer does not type.
 * - A word typed to its last key ("farmer," ends with the comma) → a punch worth the word's share
 *   of 100 HP (by keys, spaces not counted):
 *   the whole paragraph = 100 = knock-out, the student wins.
 * - A wrong key → the computer hits the student (`hit` HP: Easy / Normal / Hard), who must type the right key.
 * - Student HP 0 → the computer wins by knock-out. Time up before the end → the computer wins.
 * - A space is sent to the server as "_" (Laravel trims plain spaces away).
 *
 * Gives the same parts as useTypingFight that the fight screen uses (phase, clock, you, cpu, type…).
 */
export const SPACE_KEY = "_";

/** The keys a paragraph can have besides the letters and space (TypingFightParagraphReplay::PUNCTUATION). */
export const PUNCTUATION = [".", ",", "?", "!", "'", '"', ":", ";", "-"];

/** A key the paragraph game takes: a letter (small or capital), a space or a punctuation key. */
export const isParagraphKey = (key) => /^[A-Za-z ]$/.test(key ?? "") || PUNCTUATION.includes(key);

/**
 * What the student types: the paragraph with one space between words. Curly quotes become plain
 * ones (’ → '), and anything the game keyboard cannot type is left out.
 */
export const typedText = (paragraph) =>
  String(paragraph ?? "")
    .replace(/[‘’]/g, "'")
    .replace(/[“”]/g, '"')
    .replace(/[^A-Za-z\s.,!?'":;-]/g, "")
    .replace(/\s+/g, " ")
    .trim();

/** The plain word, as the server gives it for the result: "Farmer," → "farmer". */
const plainWord = (word) => word.replace(/[^A-Za-z]/g, "").toLowerCase();

/** HP taken from the computer after `done` of `all` letters: 100 at the very end. */
const share = (done, all) => (all > 0 ? Math.round((FIGHT.maxHp * done) / all) : 0);

/** How many words the student must type in this paragraph. */
export const wordCount = (paragraph) => {
  const text = typedText(paragraph);
  return text ? text.split(" ").length : 0;
};

/**
 * @param {(hit: { by: "you" | "cpu", move: string, damage: number, mistake?: boolean }) => void} onHit
 * @param {(result: object) => void} onEnd  the result seen in the browser (a student's: the server's replaces it)
 */
export function useParagraphFight({ onHit = () => {}, onEnd = () => {} } = {}) {
  const phase = ref("ready"); // ready → play → over
  const secondsLeft = ref(0);
  const pos = ref(0); // the next key to type in the typed text
  const wordsDone = ref(0);

  // The same shape as useTypingFight (the fight screen reads it); there is no word here
  const you = reactive({ hp: FIGHT.maxHp, word: null, index: 0, letter: 0, wrong: false, clean: 0, wait: "" });
  const cpu = reactive({ hp: FIGHT.maxHp, word: null, letter: 0, wait: "" });
  const stats = { good: 0, mistakes: 0, missed: new Set() };

  let text = "";
  let letters = 0;
  let lettersDone = 0;
  let hit = 0;
  let keys = [];
  let startedAt = 0;
  let roundMs = 0;
  let clock = null;

  const now = () => Math.round(performance.now() - startedAt);

  /** The word that ends just before `end`. */
  const wordEndingAt = (end) => text.slice(text.lastIndexOf(" ", end - 1) + 1, end);

  /** The word at `at` (on a space: the word just typed — its end was missed). */
  const wordAt = (at) => {
    if (text[at] === " ") return wordEndingAt(at);
    const end = text.indexOf(" ", at);
    return wordEndingAt(end === -1 ? text.length : end);
  };

  /** Start a round with this paragraph (from the server), `hitDamage` = HP a wrong key costs. */
  const start = (paragraph, roundSeconds, hitDamage) => {
    stop();
    text = typedText(paragraph);
    letters = text.replace(/ /g, "").length;
    lettersDone = 0;
    hit = hitDamage;
    keys = [];
    pos.value = 0;
    wordsDone.value = 0;
    Object.assign(you, { hp: FIGHT.maxHp, wrong: false });
    cpu.hp = FIGHT.maxHp;
    Object.assign(stats, { good: 0, mistakes: 0, missed: new Set() });
    roundMs = roundSeconds * 1000;
    secondsLeft.value = roundSeconds;
    startedAt = performance.now();
    phase.value = "play";
    clock = setInterval(() => {
      const left = Math.max(0, Math.ceil((roundMs - now()) / 1000));
      secondsLeft.value = left;
      if (left <= 0) end(false);
    }, 250);
  };

  /** The player typed a key: a letter (small or capital), a space (" ") or a punctuation key. */
  const type = (key) => {
    if (phase.value !== "play" || pos.value >= text.length) return;
    const ms = now();
    if (ms >= roundMs) return end(false);
    keys.push([ms, key === " " ? SPACE_KEY : key]);

    if (key === text[pos.value]) {
      stats.good += 1;
      you.wrong = false;
      pos.value += 1;
      if (key === " ") return;
      lettersDone += 1;
      // The last key of a word: a punch worth its share of the computer's health
      if (pos.value === text.length || text[pos.value] === " ") {
        const before = cpu.hp;
        cpu.hp = Math.max(0, FIGHT.maxHp - share(lettersDone, letters));
        wordsDone.value += 1;
        onHit({ by: "you", move: moveFor(wordEndingAt(pos.value)), damage: before - cpu.hp });
        if (cpu.hp <= 0) end(true);
      }
      return;
    }

    // Wrong key: the computer hits you
    you.wrong = true;
    stats.mistakes += 1;
    const missed = plainWord(wordAt(pos.value));
    if (missed) stats.missed.add(missed);
    you.hp = Math.max(0, you.hp - hit);
    onHit({ by: "cpu", move: "punch", damage: hit, mistake: true });
    if (you.hp <= 0) end(true);
  };

  const end = (knockOut) => {
    if (phase.value !== "play") return;
    clearInterval(clock);
    phase.value = "over";
    const seconds = Math.max(1, Math.round(Math.min(now(), roundMs) / 1000));
    const typed = stats.good + stats.mistakes;
    onEnd({
      kind: "paragraph",
      // Only typing the whole paragraph (the computer at 0 HP) wins
      result: cpu.hp <= 0 && you.hp > 0 ? "win" : "lose",
      knock_out: knockOut,
      seconds,
      gap: Math.abs(you.hp - cpu.hp),
      wpm: Math.round(stats.good / 5 / (seconds / 60)),
      accuracy: typed ? Math.round((stats.good / typed) * 100) : 0,
      words: wordsDone.value,
      mistakes: stats.mistakes,
      missed: [...stats.missed].slice(0, 5).map((word) => ({ word, meaning_km: null, meaning_en: null })),
      keys: [...keys],
    });
  };

  /** Stop without a result (the player left). */
  function stop() {
    clearInterval(clock);
    phase.value = "ready";
  }

  onBeforeUnmount(stop);

  const elapsed = () => (phase.value === "play" ? now() : 0);
  const computerDelay = () => 0;

  return { phase, secondsLeft, you, cpu, pos, wordsDone, start, type, stop, elapsed, computerDelay };
}
