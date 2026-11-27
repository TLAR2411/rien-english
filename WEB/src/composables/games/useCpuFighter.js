/**
 * The computer player of Typing Fight (T79, T80). Its moves are decided by the server when the
 * game starts: [[ms after the round started, 1 = right letter | 0 = wrong letter], …].
 * This plays them on time — later when an ultimate paused the fight (fight.computerDelay()); the rules
 * (health, damage) are in useTypingFight.
 * The server replays the same moves to work out the result.
 */
export function useCpuFighter(fight) {
  let timer = null;
  let moves = [];
  let next = 0;

  const playDue = () => {
    if (fight.phase.value !== "play") return;
    const now = fight.elapsed();
    while (next < moves.length && moves[next][0] + fight.computerDelay() <= now) {
      const [, right] = moves[next++];
      right ? fight.cpuLetter() : fight.cpuMistake();
      if (fight.phase.value !== "play") return;
    }
    // An ultimate may push the next move back after this timer was set: playDue() then simply waits again
    if (next < moves.length) timer = setTimeout(playDue, Math.max(0, moves[next][0] + fight.computerDelay() - fight.elapsed()));
  };

  /** Start playing the server's moves (call right after fight.start). */
  const start = (serverMoves) => {
    stop();
    moves = serverMoves ?? [];
    next = 0;
    playDue();
  };

  function stop() {
    clearTimeout(timer);
  }

  onBeforeUnmount(stop);

  return { start, stop };
}
