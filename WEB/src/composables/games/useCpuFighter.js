/**
 * The computer player of Typing Fight (T79). It types one letter at a time at the chosen
 * speed (words a minute, from Admin → Settings) and sometimes types a wrong letter.
 * It only decides *when*; the rules (health, damage) are in useTypingFight.
 */

// Chance of a wrong letter, by speed
const MISS_CHANCE = { easy: 0.1, normal: 0.07, hard: 0.04 };
// Short rests so the computer does not attack non-stop (milliseconds)
const START_REST = 700;
const AFTER_WORD_REST = 450;
const AFTER_MISTAKE_REST = 150;

export function useCpuFighter(fight) {
  let timer = null;
  let letterMs = 400;
  let missChance = MISS_CHANCE.normal;

  // ±30% so the computer does not type like a clock
  const later = (rest = 0) => {
    timer = setTimeout(step, letterMs * (0.7 + Math.random() * 0.6) + rest);
  };

  const step = () => {
    if (fight.phase.value !== "play") return;
    if (Math.random() < missChance) {
      fight.cpuMistake();
      return later(AFTER_MISTAKE_REST);
    }
    const finishedWord = fight.cpuLetter();
    later(finishedWord ? AFTER_WORD_REST : 0);
  };

  /** Start typing: wpm = words a minute (a word = 5 letters), speed = "easy" | "normal" | "hard". */
  const start = (wpm, speed) => {
    stop();
    letterMs = 60000 / (Math.max(1, wpm) * 5);
    missChance = MISS_CHANCE[speed] ?? MISS_CHANCE.normal;
    later(START_REST);
  };

  function stop() {
    clearTimeout(timer);
  }

  onBeforeUnmount(stop);

  return { start, stop };
}
