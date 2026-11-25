/**
 * Typing Fight rules (T79), in one place. The page and the computer player call it;
 * it changes health and tells the page what happened (onHit) so it can animate.
 *
 * Rules:
 * - Both fighters start with 100 HP. The round lasts `roundSeconds`. HP 0 = knock-out.
 *   When time is up, more HP wins (same HP = draw).
 * - Word typed right → attack: punch, or kick for long words (7+ letters).
 *   Damage = 4 + word length, at most 15.
 * - Wrong letter → the one who typed it is hit (−3 HP) and must type the right letter.
 * - 3 words in a row without a wrong letter → a super punch (double damage).
 */
export const FIGHT = {
  maxHp: 100,
  missDamage: 3,
  kickLetters: 7,
  maxDamage: 15,
  combo: 3,
};

export const damageFor = (word) => Math.min(FIGHT.maxDamage, 4 + word.length);
export const moveFor = (word) => (word.length >= FIGHT.kickLetters ? "kick" : "punch");

const shuffle = (list) => {
  const copy = [...list];
  for (let i = copy.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [copy[i], copy[j]] = [copy[j], copy[i]];
  }
  return copy;
};

/**
 * @param {(hit: { by: "you" | "cpu", move: string, damage: number }) => void} onHit
 * @param {(result: object) => void} onEnd
 */
export function useTypingFight({ onHit = () => {}, onEnd = () => {} } = {}) {
  const phase = ref("ready"); // ready → play → over
  const secondsLeft = ref(0);

  const you = reactive({ hp: FIGHT.maxHp, word: null, letter: 0, wrong: false, clean: 0 });
  const cpu = reactive({ hp: FIGHT.maxHp, word: null, letter: 0 });

  // Numbers for the result screen
  const stats = reactive({ words: 0, good: 0, mistakes: 0, startedAt: 0, missed: new Map() });

  let deck = [];
  let cpuDeck = [];
  let deckIndex = 0;
  let cpuIndex = 0;
  let clock = null;
  let wordMistakes = 0;

  const nextWord = () => {
    you.word = deck[deckIndex++ % deck.length];
    you.letter = 0;
    you.wrong = false;
    wordMistakes = 0;
  };

  const nextCpuWord = () => {
    cpu.word = cpuDeck[cpuIndex++ % cpuDeck.length];
    cpu.letter = 0;
  };

  const hurt = (side, damage) => {
    side.hp = Math.max(0, side.hp - damage);
  };

  const isOver = () => you.hp <= 0 || cpu.hp <= 0;

  /** Start a round with the words from the server. */
  const start = (words, roundSeconds) => {
    stop();
    deck = shuffle(words);
    cpuDeck = shuffle(words);
    deckIndex = 0;
    cpuIndex = 0;
    Object.assign(you, { hp: FIGHT.maxHp, clean: 0 });
    cpu.hp = FIGHT.maxHp;
    Object.assign(stats, { words: 0, good: 0, mistakes: 0, startedAt: Date.now(), missed: new Map() });
    nextWord();
    nextCpuWord();
    secondsLeft.value = roundSeconds;
    phase.value = "play";
    clock = setInterval(() => {
      secondsLeft.value -= 1;
      if (secondsLeft.value <= 0) end();
    }, 1000);
  };

  /** The player typed one letter (a–z). */
  const type = (letter) => {
    if (phase.value !== "play" || !you.word) return;
    const word = you.word.word;

    if (letter === word[you.letter]) {
      you.letter += 1;
      you.wrong = false;
      stats.good += 1;
      if (you.letter >= word.length) finishWord();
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
    if (isOver()) end();
  };

  const finishWord = () => {
    const word = you.word.word;
    let damage = damageFor(word);
    let move = moveFor(word);
    stats.words += 1;
    you.clean = wordMistakes === 0 ? you.clean + 1 : 0;
    if (you.clean >= FIGHT.combo) {
      damage *= 2;
      move = "special";
      you.clean = 0;
    }
    hurt(cpu, damage);
    onHit({ by: "you", move, damage });
    if (isOver()) return end();
    nextWord();
  };

  /** The computer typed its next letter right. Returns true when it finished a word. */
  const cpuLetter = () => {
    if (phase.value !== "play") return false;
    cpu.letter += 1;
    if (cpu.letter < cpu.word.word.length) return false;

    const word = cpu.word.word;
    const damage = damageFor(word);
    hurt(you, damage);
    onHit({ by: "cpu", move: moveFor(word), damage });
    if (isOver()) end();
    else nextCpuWord();
    return true;
  };

  /** The computer typed a wrong letter: it gets hit. */
  const cpuMistake = () => {
    if (phase.value !== "play") return;
    hurt(cpu, FIGHT.missDamage);
    onHit({ by: "you", move: "punch", damage: FIGHT.missDamage, small: true });
    if (isOver()) end();
  };

  const end = () => {
    if (phase.value !== "play") return;
    clearInterval(clock);
    phase.value = "over";
    const seconds = Math.max(1, Math.round((Date.now() - stats.startedAt) / 1000));
    const typed = stats.good + stats.mistakes;
    onEnd({
      result: you.hp > cpu.hp ? "win" : you.hp < cpu.hp ? "lose" : "draw",
      knockOut: isOver(),
      seconds,
      gap: Math.abs(you.hp - cpu.hp),
      wpm: Math.round(stats.good / 5 / (seconds / 60)),
      accuracy: typed ? Math.round((stats.good / typed) * 100) : 100,
      words: stats.words,
      mistakes: stats.mistakes,
      missed: [...stats.missed.values()].slice(0, 5),
    });
  };

  /** Stop without a result (the player left). */
  function stop() {
    clearInterval(clock);
    phase.value = "ready";
  }

  onBeforeUnmount(stop);

  return { phase, secondsLeft, you, cpu, start, type, cpuLetter, cpuMistake, stop };
}
