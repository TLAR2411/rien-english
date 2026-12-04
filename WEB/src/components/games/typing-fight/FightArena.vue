<script setup>
import FightCrowd from "@/components/games/typing-fight/FightCrowd.vue";
import FightFighter from "@/components/games/typing-fight/FightFighter.vue";
import { MOVES, reactionTo } from "@/components/games/typing-fight/fighterRig";
import FightKeyboard from "@/components/games/typing-fight/FightKeyboard.vue";
import FightParagraph from "@/components/games/typing-fight/FightParagraph.vue";
import FightQuestion from "@/components/games/typing-fight/FightQuestion.vue";
import { useCpuFighter } from "@/composables/games/useCpuFighter";
import { useFightSounds } from "@/composables/games/useFightSounds";
import { isParagraphKey, useParagraphFight, wordCount } from "@/composables/games/useParagraphFight";
import { isAnswerKey, useQuestionFight } from "@/composables/games/useQuestionFight";
import { FIGHT, useTypingFight } from "@/composables/games/useTypingFight";

/**
 * The fight screen of Typing Fight (T79, T80): health bars, clock, the ring with both
 * fighters, the word to type (with its Khmer meaning) and a keyboard for phones.
 * Starts with a 3-2-1 countdown. Emits "finished" with the result seen here and the keys
 * typed (the page sends the keys; the server's result is the real one), "quit" when closed.
 *
 * game = { id, words, round_seconds, cpu: { words, moves } } from the server, speed = "easy" | "normal" | "hard" (label)
 *
 * Paragraph mode (T86, game.kind "paragraph", against the computer): game = { paragraph, hit, round_seconds }.
 * The student types the paragraph exactly, capitals and punctuation too (FightParagraph; the phone
 * keyboard gets Shift, punctuation and Space keys); a finished
 * word punches, every wrong key is a punch from the computer (useParagraphFight). No super combos.
 *
 * Question mode (T87, game.kind "question", against the computer): game = { questions, round_seconds (one
 * question), hit, damage }; check(index, answer) sends one answer to the server (Laravel says if it is
 * right). A right answer punches, a wrong one (or time up) is a punch from the computer (useQuestionFight).
 *
 * With a friend (T82): duel = useFightRoom(). The countdown ends at the server's start time, each
 * finished word is sent to the server, the friend's typing shows live, and health and the end
 * of the fight come from the server (Laravel is the judge). "finished" then has the server's result.
 *
 * The end of a fight with a winner: the blow that knocks out IS the finishing ultimate (no normal hit
 * first). The ring goes dark with black bars (like a film), the camera moves in, the winner powers up
 * (gold light, sparks) and plays a clean combo (right hand, left hand, a round kick — a hit counter
 * goes up, each blow freezes a moment), then a flying knee in slow motion: freeze, white flash,
 * shock wave. The loser's health bar runs down with the blows and hits 0 on the last one; the loser is
 * thrown down and sleeps on the floor, the bell rings and the crowd roars. When time runs out the
 * winner plays the same finish after the bell. People behind the ring cheer every hit.
 * The boxers fight Kun Khmer style (elbows, knees, kicks — see fighterRig.js) and bow before the fight.
 * 3 clean words in a row (super combo) play the same combo in the middle of the fight, a little faster
 * and without slow motion (it must fit in the fight's pause): the other boxer is thrown back and gets
 * up again (the normal super damage).
 */
const props = defineProps({
  game: { type: Object, required: true },
  speed: { type: String, default: "normal" },
  duel: { type: Object, default: null },
  // Question mode: (index, answer | null) => Promise<{ right, answer, hp?, result? }>
  check: { type: Function, default: null },
});
const emit = defineEmits(["finished", "quit"]);

const { t, locale } = useI18n({ useScope: "global" });
const sounds = useFightSounds();
const paragraph = props.game.kind === "paragraph";
const question = props.game.kind === "question";

const arenaRef = ref(null);
const youRef = ref(null);
const cpuRef = ref(null);
const stageRef = ref(null);
const effects = ref([]); // POW stars and damage numbers on the ring
const shaking = ref(false);
const countdown = ref("");
const ending = ref(null); // "win" | "lose" | "draw" while the fighters fall / cheer
const finale = ref(""); // "" | "charge" (dark ring, an ultimate is on) | "impact" (the last blow landed)
const powerSide = ref(null); // "you" | "cpu": the one who plays the ultimate
const poweringUp = ref(false); // gold light and sparks before the first blow
const hitCount = ref(0); // the combo counter of an ultimate
const slowMotion = ref(false); // the flying knee of the finisher
const cinema = ref(false); // black bars at the top and bottom (the end of the fight)
// The health shown while the finisher plays: it runs down with the blows (null = the real health)
const heldHp = reactive({ you: null, cpu: null });
let finalBlow = null; // the hit that knocked out: { side, damage } (the finisher shows it)
const koSide = ref(null); // the one knocked down
const winSide = ref(null); // the one cheering at the end
const impactFlash = ref(false);
const quake = ref(false);
const koStamp = ref(false);
const cheer = ref(0); // goes up on every hit: the crowd jumps
const roar = ref(false);
const bannerText = ref(""); // "Final hit!" or "Super combo!"
let effectId = 0;
const timers = [];

const later = (fn, ms) => timers.push(setTimeout(fn, ms));
const calm = typeof window !== "undefined" && window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;

/** A star with a word ("POW" + the Khmer word) and the damage number over the fighter who was hit. */
const showHit = (onCpu, label, damage, size = "") => {
  const id = ++effectId;
  const left = onCpu ? 64 + Math.random() * 6 : 36 - Math.random() * 6;
  if (label) effects.value.push({ id, kind: "pow", label: label.en ?? label, km: label.km, size, left, top: 30 + Math.random() * 10 });
  effects.value.push({ id: `${id}d`, kind: "damage", label: `−${damage}`, size, left: onCpu ? 74 : 20, top: 18 });
  later(() => (effects.value = effects.value.filter((e) => e.id !== id && e.id !== `${id}d`)), size === "big" ? 1300 : 820);
};

/** A shock wave from the place a big blow lands. */
const showWave = (onCpu) => {
  const id = `${++effectId}w`;
  effects.value.push({ id, kind: "wave", left: onCpu ? 60 : 40, top: 48 });
  later(() => (effects.value = effects.value.filter((e) => e.id !== id)), 700);
};

const shake = () => {
  shaking.value = false;
  nextTick(() => (shaking.value = true));
  later(() => (shaking.value = false), 340);
};

// The word in the star: the Kun Khmer strike shown, in English and Khmer (students learn body words too)
const PUNCH = { en: "POW", km: "ដាល់" };
const ELBOW = { en: "ELBOW", km: "កែង" };
const KNEE = { en: "KNEE", km: "ជង្គង់" };
const LABELS = {
  jab: PUNCH,
  cross: PUNCH,
  elbow: ELBOW,
  elbowBack: ELBOW,
  knee: KNEE,
  kick: { en: "KICK", km: "ទាត់" },
  teep: { en: "PUSH", km: "ធាក់" },
  flyingKnee: { en: "FLYING KNEE", km: "ជង្គង់ហោះ" },
};

// ── The ultimates: dark ring, power up, a combo of blows, then one big flying knee ──
const HIT_STOP_MS = 200; // both boxers freeze when the big blow lands
const BLOW_STOP_MS = 70; // … and a little on every blow of the finisher
const SLOW_RATE = 0.3; // the flying knee of the finisher plays at 30 % speed
let comboTimers = [];

const stopCombo = () => {
  comboTimers.forEach(clearTimeout);
  comboTimers = [];
};

/** The health the bar shows: held up while the finisher plays, then the real one. */
const shownHp = (side) => heldHp[side] ?? fight[side].hp;

/**
 * Play an ultimate of `by` ("you" | "cpu"), starting in `startIn` ms. `name` = "ultimate" (in the
 * middle of the fight) or "finisher" (the end: longer, a stop on every blow, a slow-motion flying knee).
 * `schedule(fn, ms)` keeps the timers; `bigBlow(target)` runs when the flying knee lands.
 * Gives back { landsAt, endsAt } (ms from now).
 */
const ultimate = (by, startIn, schedule, name, bigBlow) => {
  const { ms, hits, slowFrom } = MOVES[name];
  const finisher = name === "finisher";
  const youAttack = by === "you";
  const [attacker, target] = youAttack ? [youRef, cpuRef] : [cpuRef, youRef];
  const targetSide = youAttack ? "cpu" : "you";
  const stops = finisher && !calm;
  // The boxers play the move on their own clock; every stop pushes the rest of it later
  let shift = startIn;
  const realAt = (part) => shift + ms * part;
  powerSide.value = by;

  schedule(() => {
    finale.value = "charge";
    poweringUp.value = true;
    hitCount.value = 0;
    sounds.play.charge();
    attacker.value?.act(name, true);
  }, startIn);

  const blows = hits.slice(0, -1);
  blows.forEach((hit) => {
    schedule(() => {
      poweringUp.value = false;
      hitCount.value += 1;
      target.value?.act(hit.react ?? reactionTo(hit.strike), true);
      showHit(youAttack, LABELS[hit.strike] ?? PUNCH, 0, "small");
      (sounds.play[hit.strike] ?? sounds.play.punch)();
      cheer.value += 1;
      // The loser's health runs down with the blows (it reaches the real value on the last one)
      const held = heldHp[targetSide];
      if (held !== null) heldHp[targetSide] = Math.max(fight[targetSide].hp + 1, held - Math.ceil(held / (hits.length - hitCount.value + 1)));
      if (stops) {
        attacker.value?.hold(BLOW_STOP_MS);
        target.value?.hold(BLOW_STOP_MS);
      }
    }, realAt(hit.at));
    if (stops) shift += BLOW_STOP_MS;
  });

  // The flying knee: in slow motion for the finisher (the camera moves in more)
  const last = hits.at(-1);
  let landsAt = realAt(last.at);
  if (stops && slowFrom !== undefined) {
    const slowAt = realAt(slowFrom);
    const slowMs = (ms * (last.at - slowFrom)) / SLOW_RATE;
    schedule(() => {
      slowMotion.value = true;
      attacker.value?.hold(slowMs, SLOW_RATE);
      target.value?.hold(slowMs, SLOW_RATE);
      sounds.play.charge();
    }, slowAt);
    landsAt = slowAt + slowMs;
    shift = landsAt - ms * last.at;
  }

  // The big one: freeze, white flash, shock wave, the ring shakes
  schedule(() => {
    slowMotion.value = false;
    hitCount.value += 1;
    bigBlow(target);
    attacker.value?.hold(HIT_STOP_MS);
    target.value?.hold(HIT_STOP_MS);
    finale.value = "impact";
    impactFlash.value = true;
    quake.value = true;
    showWave(youAttack);
    sounds.play.finalHit();
    later(() => (impactFlash.value = false), 450);
    later(() => (quake.value = false), 700);
  }, landsAt);

  return { landsAt, endsAt: landsAt + HIT_STOP_MS + ms * (1 - last.at) };
};

/** The ultimate is over (in the middle of the fight): the ring is normal again. */
const endUltimate = () => {
  finale.value = "";
  powerSide.value = null;
  poweringUp.value = false;
  hitCount.value = 0;
};

/**
 * The ultimate in the middle of the fight: a super combo (3 clean words), or the computer's after
 * 3 wrong letters in a row (reason "mistakes"). The other boxer gets up again.
 */
const superCombo = (by, reason) => {
  if (ending.value) return; // the fight is over: the finisher plays instead
  stopCombo();
  const schedule = (fn, ms) => comboTimers.push(setTimeout(fn, ms));
  bannerText.value = reason === "mistakes" ? t("3 wrong letters in a row!") : t("Super combo!");
  const { landsAt } = ultimate(by, 0, schedule, "ultimate", (target) => {
    target.value?.act("bigHit", true);
    showHit(by === "you", LABELS.flyingKnee, 0, "big");
    sounds.play.roar(0.5);
  });
  schedule(endUltimate, landsAt + 700);
};

// mistake: a wrong key in Paragraph mode — a real punch from the computer, but the ring does not shake
const onHit = ({ by, move, damage, small, reason, mistake }) => {
  if (ending.value) return; // the end is playing: the finisher shows the last blows
  const [attacker, target] = by === "you" ? [youRef, cpuRef] : [cpuRef, youRef];
  const targetSide = by === "you" ? "cpu" : "you";

  // This hit knocks out: no normal strike — the finisher plays it (the end starts now)
  if (fight[targetSide].hp <= 0) return knockOutBlow(targetSide, fight[targetSide].hp + damage, damage);

  cheer.value += 1;
  if (move === "special" && !small) {
    showHit(by === "you", null, damage);
    sounds.play.cheer();
    return superCombo(by, reason);
  }

  const strike = attacker.value?.act(move) ?? move;
  target.value?.act(reactionTo(strike));
  showHit(by === "you", small ? "BAM" : LABELS[strike] ?? PUNCH, damage, small ? "small" : "");
  if (small) sounds.play.hurt();
  else {
    (sounds.play[strike] ?? sounds.play[move])();
    if (!mistake) sounds.play.cheer();
  }
  // Big hits shake the ring: a kick, or any word the computer finishes
  if (!small && !mistake && (move !== "punch" || by === "cpu")) shake();
};

/**
 * The blow that ends the fight: keep the loser's health bar where it was (`hpBefore`), so it runs down
 * with the finisher's blows. With a friend the server says when the fight is over; if it does not
 * (it saw the hit differently), the bar shows the real health again.
 */
function knockOutBlow(side, hpBefore, damage) {
  if (finalBlow) return;
  finalBlow = { side, damage };
  heldHp[side] = Math.max(1, hpBefore);
  if (duel) {
    later(() => {
      if (ending.value) return;
      finalBlow = null;
      heldHp[side] = null;
    }, 2500);
  }
}

// The end of the fight: when the time runs out, the winner powers up this long after the bell
const POWER_UP_AT = 500;
const ASLEEP_FOR_MS = 3000; // the loser sleeps on the floor this long before the result

/**
 * The winner's finisher on the loser, then `done()`. A draw just ends.
 * knockOut: the last blow ended the fight, so the finisher starts at once (that blow is the finisher)
 * and the bell rings after the K.O.; when time ran out the bell rings first.
 */
const finish = (result, done, knockOut = false) => {
  stopCombo();
  ending.value = result;
  if (result === "draw") {
    sounds.play.bell();
    endUltimate();
    return later(done, 1700);
  }
  if (!knockOut) sounds.play.bell();

  const youWon = result === "win";
  const loser = youWon ? "cpu" : "you";
  // The server saw it the other way round (friend mode): show the real health of that side
  if (finalBlow && finalBlow.side !== loser) {
    heldHp[finalBlow.side] = null;
    finalBlow = null;
  }
  bannerText.value = t("Final hit!");
  cinema.value = true;
  const { landsAt, endsAt } = ultimate(youWon ? "you" : "cpu", knockOut ? 0 : POWER_UP_AT, later, "finisher", () => {
    heldHp[loser] = null;
    showHit(youWon, LABELS.flyingKnee, finalBlow?.damage ?? 0, "big");
    koSide.value = loser;
    roar.value = true;
    sounds.play.roar();
    later(() => {
      koStamp.value = true;
      if (knockOut) sounds.play.bell();
    }, HIT_STOP_MS + 150);
  });

  later(() => (winSide.value = powerSide.value), endsAt);
  later(done, landsAt + ASLEEP_FOR_MS);
};

const onEnd = (result) => {
  cpuPlayer.stop();
  finish(result.result, () => emit("finished", result), result.knock_out);
};

// ── With a friend: words go to the server, the server's health and end win ──
const duel = props.duel;
let sending = 0;
let seenHit = 0;

const syncFromServer = () => {
  const me = duel.me.value;
  const friend = duel.opponent.value;
  if (me && friend && !sending) fight.syncHp(me.hp, friend.hp);
};

const onWord = (index, keys) => {
  if (!duel) return;
  sending += 1;
  duel.sendWord(index, keys).finally(() => {
    sending -= 1;
    syncFromServer();
  });
};

function makeFight() {
  if (question) return useQuestionFight({ onHit, onEnd, check: props.check });
  if (paragraph) return useParagraphFight({ onHit, onEnd });
  return useTypingFight({ onHit, onEnd, onWord, onTimeUp: () => duel?.timeUp(), friend: Boolean(duel) });
}
const fight = makeFight();
const cpuPlayer = useCpuFighter(fight);

if (duel) {
  watch(
    () => duel.room.value?.seq,
    () => {
      const room = duel.room.value;
      if (!room) return;
      const hit = room.last_hit;
      const over = room.status === "finished";
      // The friend finished a word: their wrong letters hit themselves, their word hits me
      if (hit && hit.seq > seenHit && hit.by !== duel.me.value?.id && fight.phase.value !== "ready") {
        if (over) {
          // Their word ended the fight: it is the finisher (no normal hit first)
          if (hit.damage > 0) knockOutBlow("you", fight.you.hp, hit.damage);
        } else {
          if (hit.mistakes) onHit({ by: "you", move: "punch", damage: hit.mistakes * FIGHT.missDamage, small: true });
          // damage 0 = finished during an ultimate: no hit
          if (hit.damage > 0) later(() => onHit({ by: "cpu", move: hit.move, damage: hit.damage }), hit.mistakes ? 260 : 0);
          if (hit.move === "special") fight.friendUltimate(); // my friend's super combo pauses the fight
        }
        fight.setOpponent(duel.opponent.value?.word ?? 0, 0);
      }
      if (hit) seenHit = Math.max(seenHit, hit.seq);
      syncFromServer();
      if (over) friendFightOver(room);
    },
  );
  watch(
    () => [duel.opponentTyping.word, duel.opponentTyping.letter],
    ([word, letter]) => fight.phase.value === "play" && fight.setOpponent(word, letter),
  );
}

/** The server ended the fight (knock-out, time up, or a player left). */
function friendFightOver(room) {
  if (ending.value) return;
  fight.stop();
  const mine = room.results?.[duel.you.value];
  if (!mine) return;
  const friend = room.results[duel.you.value === "host" ? "guest" : "host"];
  finish(
    mine.result,
    () => emit("finished", { ...mine, knock_out: room.knock_out, gap: Math.abs(mine.hp_left - (friend?.hp_left ?? 0)), left: room.left }),
    room.knock_out,
  );
}

// Countdown 3, 2, 1, Fight! then the round starts.
// With a friend the countdown ends at the server's start time, so both start together.
const STEP_MS = props.duel ? 1000 : 700;
const begin = () => {
  sounds.unlock();
  const startIn = duel ? duel.room.value.started_at - duel.serverNow() : STEP_MS * 3;
  // Both boxers bow to honour their teacher first (like the kun kru of Kun Khmer)
  youRef.value?.act("salute");
  cpuRef.value?.act("salute");
  const steps = ["3", "2", "1"];
  steps.forEach((step, i) => {
    const at = startIn - (steps.length - i) * STEP_MS;
    if (at >= 0) later(() => ((countdown.value = step), sounds.play.tick()), at);
  });
  later(() => {
    countdown.value = t("Fight!");
    sounds.play.go();
    if (question) {
      fight.start(props.game);
    } else if (paragraph) {
      fight.start(props.game.paragraph, props.game.round_seconds, props.game.hit);
    } else if (duel) {
      fight.start(props.game.words, props.game.round_seconds, [], Math.max(0, -startIn));
      syncFromServer();
    } else {
      fight.start(props.game.words, props.game.round_seconds, props.game.cpu.words);
      cpuPlayer.start(props.game.cpu.moves);
    }
  }, Math.max(0, startIn));
  later(() => (countdown.value = ""), Math.max(0, startIn) + 600);
};

onMounted(begin);

onBeforeUnmount(() => {
  timers.forEach(clearTimeout);
  stopCombo();
});

const type = (letter) => {
  sounds.unlock();
  if (letter === "Backspace") return fight.backspace?.();
  fight.type(letter);
  duel?.whisper(fight.you.index, fight.you.letter);
};

/** Keys this mode takes from the real keyboard. */
const takesKey = (key) => {
  if (question) return isAnswerKey(key) || key === "Backspace";
  if (paragraph) return isParagraphKey(key);
  return /^[a-z]$/.test(key ?? "");
};

// The real keyboard (computer): letters a–z only. Paragraph mode: the key exactly as typed —
// a capital letter (Shift or Caps Lock), space and punctuation too. Question mode: letters, space, ' - and Backspace
const onKeydown = (event) => {
  if (event.metaKey || event.ctrlKey || event.altKey) return;
  const key = paragraph || question ? event.key : event.key?.toLowerCase();
  if (!takesKey(key)) return;
  if (fight.phase.value !== "play") return;
  event.preventDefault();
  type(key);
};
useEventListener(window, "keydown", onKeydown);

// Phones: the fight fills the screen below the header (it starts this far from the top of the page);
// the ring takes the height that is left, so the keyboard always fits, also on small phones
const arenaTop = ref(0);
const measureTop = () => {
  const el = arenaRef.value;
  if (el) arenaTop.value = Math.round(el.getBoundingClientRect().top + window.scrollY);
};
onMounted(measureTop);
useEventListener(window, "resize", measureTop);

const quit = () => {
  fight.stop();
  cpuPlayer.stop();
  emit("quit");
};

const hpPercent = (hp) => `${(Math.max(0, hp) / FIGHT.maxHp) * 100}%`;
const letters = computed(() => [...(fight.you.word?.word ?? "")]);
const meaning = computed(() => {
  const word = fight.you.word;
  if (!word) return "";
  return locale.value === "en" && word.meaning_en ? word.meaning_en : word.meaning_km || word.meaning_en || "";
});
const cpuTyped = computed(() => fight.cpu.word?.word.slice(0, fight.cpu.letter) ?? "");
const cpuLeft = computed(() => fight.cpu.word?.word.slice(fight.cpu.letter) ?? "");
const speedTitle = computed(() => ({ easy: t("Easy"), normal: t("Normal"), hard: t("Hard") })[props.speed]);
const opponentLabel = computed(() => (duel ? duel.opponent.value?.name || t("Your friend") : `${t("Computer")} · ${speedTitle.value}`));
const hitLabel = computed(() =>
  question
    ? t("Wrong answer: the computer hits you (−{n})", { n: props.game.hit })
    : t("Wrong key: the computer hits you (−{n})", { n: props.game.hit }),
);
// The clock turns red near the end (Question mode: of one question)
const hurry = computed(() => fight.phase.value === "play" && fight.secondsLeft.value <= (question ? 5 : 10));
const opponentTypingLabel = computed(() =>
  duel ? t("{name} is typing", { name: duel.opponent.value?.name || t("Your friend") }) : t("Computer is typing"),
);
</script>

<template>
  <section
    ref="arenaRef"
    class="arena"
    :class="{ 'arena--paragraph': paragraph, 'arena--question': question }"
    :style="{ '--arena-top': `${arenaTop}px` }"
    :aria-label="$t('Typing Fight')"
  >
    <div class="arena__top">
      <button type="button" class="arena__icon" :aria-label="duel ? $t('Leave the fight') : $t('Stop the fight')" @click="quit">
        <VIcon icon="tabler-x" size="22" />
      </button>
      <h1 class="arena__title">{{ $t("Typing Fight") }}</h1>
      <button
        type="button"
        class="arena__icon"
        :aria-label="sounds.muted.value ? $t('Sound off') : $t('Sound on')"
        :aria-pressed="!sounds.muted.value"
        @click="sounds.muted.value = !sounds.muted.value"
      >
        <VIcon :icon="sounds.muted.value ? 'tabler-volume-off' : 'tabler-volume'" size="22" />
      </button>
    </div>

    <!-- Health bars and the clock -->
    <div class="hud">
      <div class="hp hp--you" :class="{ 'hp--low': shownHp('you') <= 25 }">
        <div class="hp__top">
          <span class="hp__who">{{ $t("You") }}</span>
          <span class="hp__num">{{ shownHp("you") }}</span>
        </div>
        <div class="hp__bar" role="meter" :aria-label="$t('Your health')" aria-valuemin="0" :aria-valuemax="FIGHT.maxHp" :aria-valuenow="shownHp('you')">
          <i class="hp__ghost" :style="{ width: hpPercent(shownHp('you')) }" />
          <i class="hp__fill" :style="{ width: hpPercent(shownHp('you')) }" />
        </div>
      </div>
      <div class="clock" :class="{ 'clock--hurry': hurry }">
        <b>{{ fight.phase.value === "ready" ? game.round_seconds : fight.secondsLeft.value }}</b>
        <span>{{ $t("sec") }}</span>
      </div>
      <div class="hp hp--cpu" :class="{ 'hp--low': shownHp('cpu') <= 25 }">
        <div class="hp__top">
          <span class="hp__who">{{ opponentLabel }}</span>
          <span class="hp__num">{{ shownHp("cpu") }}</span>
        </div>
        <div class="hp__bar" role="meter" :aria-label="duel ? $t('Your friend\'s health') : $t('Computer health')" aria-valuemin="0" :aria-valuemax="FIGHT.maxHp" :aria-valuenow="shownHp('cpu')">
          <i class="hp__ghost" :style="{ width: hpPercent(shownHp('cpu')) }" />
          <i class="hp__fill" :style="{ width: hpPercent(shownHp('cpu')) }" />
        </div>
      </div>
    </div>
    <p class="cpu-typing" aria-hidden="true">
      <span v-if="paragraph || question">{{ hitLabel }}</span>
      <span v-else-if="fight.cpu.wait" class="cpu-typing__wait">{{ fight.cpu.wait === "ultimate" ? $t("Ultimate!") : $t("Stunned!") }}</span>
      <template v-else>
        <span>{{ opponentTypingLabel }}</span>
        <span class="cpu-typing__word"><b>{{ cpuTyped }}</b>{{ cpuLeft }}</span>
      </template>
    </p>

    <!-- The ring -->
    <div class="ring" :class="{ 'ring--finale': finale, 'ring--slow': slowMotion }">
      <FightCrowd class="ring__crowd" :cheer="cheer" :roar="roar" />
      <span class="ring__rope ring__rope--1" />
      <span class="ring__rope ring__rope--2" />
      <span class="ring__rope ring__rope--3" />
      <span class="ring__post ring__post--left" />
      <span class="ring__post ring__post--right" />
      <span class="ring__floor" />
      <span class="ring__dim" />
      <span class="ring__speed" />
      <div
        ref="stageRef"
        class="ring__stage"
        :class="{
          'ring__stage--shake': shaking,
          'ring__stage--quake': quake,
          'ring__stage--zoom': finale,
          'ring__stage--slow': slowMotion,
        }"
      >
        <!-- Powering up: gold light and sparks rising around the one who plays the ultimate -->
        <span v-if="poweringUp" class="aura" :class="`aura--${powerSide}`">
          <i v-for="n in 10" :key="n" :style="{ '--n': n }" />
        </span>
        <FightFighter
          ref="youRef"
          team="blue"
          class="ring__fighter ring__fighter--you"
          :class="{ 'ring__fighter--power': finale === 'charge' && powerSide === 'you' }"
          :ko="koSide === 'you'"
          :win="winSide === 'you'"
          :dizzy="fight.you.wait === 'stunned'"
          :tired="shownHp('you') <= 25"
        />
        <FightFighter
          ref="cpuRef"
          team="red"
          mirror
          class="ring__fighter ring__fighter--cpu"
          :class="{ 'ring__fighter--power': finale === 'charge' && powerSide === 'cpu' }"
          :ko="koSide === 'cpu'"
          :win="winSide === 'cpu'"
          :dizzy="fight.cpu.wait === 'stunned'"
          :tired="shownHp('cpu') <= 25"
        />
        <template v-for="effect in effects" :key="effect.id">
          <div
            v-if="effect.kind === 'pow'"
            class="pow"
            :class="effect.size && `pow--${effect.size}`"
            :style="{ left: `${effect.left}%`, top: `${effect.top}%` }"
          >
            <svg viewBox="0 0 100 100" aria-hidden="true">
              <polygon
                points="50,2 60,32 92,18 72,46 98,62 66,66 74,96 50,76 26,96 34,66 2,62 28,46 8,18 40,32"
                stroke="#1d1d1f"
                stroke-width="3"
                stroke-linejoin="round"
              />
            </svg>
            <b>
              {{ effect.label }}
              <small v-if="effect.km" class="site-km">{{ effect.km }}</small>
            </b>
          </div>
          <span v-else-if="effect.kind === 'wave'" class="wave" :style="{ left: `${effect.left}%`, top: `${effect.top}%` }" />
          <div
            v-else-if="effect.label !== '−0'"
            class="damage"
            :class="effect.size === 'big' && 'damage--big'"
            :style="{ left: `${effect.left}%`, top: `${effect.top}%` }"
          >
            {{ effect.label }}
          </div>
        </template>
      </div>
      <p v-if="finale === 'charge'" class="finale-banner">{{ bannerText }}</p>
      <!-- The combo counter of an ultimate (from the 2nd blow) -->
      <p v-if="hitCount > 1" :key="hitCount" class="hit-count" :class="`hit-count--${powerSide}`" aria-hidden="true">
        <b>{{ hitCount }}</b>
        <span>{{ $t("hits") }}</span>
      </p>
      <span class="ring__bars" :class="{ 'is-on': cinema }" />
      <p v-if="koStamp" class="ko-stamp" :class="`ko-stamp--${koSide}`">K.O.</p>
      <span v-if="impactFlash" class="ring__flash" />
      <div v-if="countdown" :key="countdown" class="countdown" :class="{ 'countdown--go': countdown.length > 1 }" aria-live="assertive">
        {{ countdown }}
      </div>
    </div>

    <!-- Paragraph mode: the paragraph to type and how many words are done -->
    <div v-if="paragraph" class="target target--paragraph">
      <FightParagraph :text="game.paragraph" :pos="fight.pos.value" :wrong="fight.you.wrong" />
      <p class="target__combo">
        <span>{{ $t("Words {done} / {all}", { done: fight.wordsDone.value, all: wordCount(game.paragraph) }) }}</span>
      </p>
    </div>

    <!-- Question mode: the question, its 3 answers and what was typed -->
    <div v-else-if="question" class="target target--question">
      <FightQuestion :fight="fight" @retry="fight.retry()" />
    </div>

    <!-- The word to type -->
    <!-- During an ultimate: hit by it → the word waits (dimmed); doing it → the next word shows after it -->
    <div v-else class="target" :class="fight.you.wait && `target--${fight.you.wait}`">
      <p v-if="fight.you.wait" class="target__wait" :class="`target__wait--${fight.you.wait}`" role="status">
        {{ fight.you.wait === "ultimate" ? $t("Ultimate! The next word comes after it.") : $t("Stunned! Wait a moment...") }}
      </p>
      <p class="target__word" :aria-label="fight.you.word?.word">
        <span
          v-for="(letter, i) in letters"
          :key="`${fight.you.word?.word}-${i}`"
          :class="{
            'is-done': i < fight.you.letter,
            'is-current': i === fight.you.letter,
            'is-wrong': i === fight.you.letter && fight.you.wrong,
          }"
        >{{ letter }}</span>
      </p>
      <p class="target__meaning" :class="{ 'site-km': locale !== 'en' || !fight.you.word?.meaning_en }">{{ meaning }}</p>
      <p class="target__combo">
        <span>{{ $t("Clean words") }}</span>
        <i v-for="n in FIGHT.combo" :key="n" :class="{ 'is-on': n <= fight.you.clean }" />
      </p>
    </div>

    <FightKeyboard class="arena__keyboard" :paragraph="paragraph" :answer="question" @key="type" />
  </section>
</template>

<style lang="scss" scoped>
.arena {
  display: flex;
  flex-direction: column;
  max-inline-size: 480px;
  margin-inline: auto;
  user-select: none;
}

.arena__top {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-block-end: 4px;
}

.arena__title {
  flex: 1;
  font-size: 17px;
  font-weight: 700;
  text-align: center;
}

.arena__icon {
  display: grid;
  place-items: center;
  inline-size: 44px;
  block-size: 44px;
  border: 0;
  border-radius: 22px;
  background: none;
  color: var(--brand-ink);
  cursor: pointer;

  &:hover {
    background: var(--brand-bg-alt);
  }
}

// ── Health bars ──
.hud {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  align-items: end;
  gap: 10px;
}

.hp {
  display: grid;
  gap: 4px;
  min-inline-size: 0;
}

.hp__top {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 6px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

.hp__who {
  overflow: hidden;
  text-overflow: ellipsis;
}

.hp__num {
  color: var(--brand-grey);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.hp--you .hp__who {
  color: var(--brand-blue);
}

.hp--cpu {
  .hp__who {
    color: var(--brand-red-text);
  }

  .hp__top {
    flex-direction: row-reverse;
  }

  .hp__bar i {
    inset-inline: auto 0;
  }
}

.hp__bar {
  position: relative;
  block-size: 12px;
  border-radius: 6px;
  background: var(--brand-line);
  overflow: hidden;

  i {
    position: absolute;
    inset-block: 0;
    inset-inline-start: 0;
    border-radius: 6px;
  }
}

.hp__ghost {
  background: #f3b4b4;
  transition: width 0.6s ease 0.35s;
}

.hp__fill {
  transition: width 0.18s ease, background-color 0.2s;

  .hp--you & {
    background: var(--brand-blue);
  }

  .hp--cpu & {
    background: var(--brand-red);
  }

  .hp--low & {
    background: var(--brand-red);
    animation: hp-low 0.8s ease-in-out infinite;
  }
}

.clock {
  display: grid;
  justify-items: center;
  line-height: 1;

  b {
    font-size: 22px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
  }

  span {
    margin-block-start: 2px;
    color: var(--brand-grey);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
  }

  &--hurry b {
    color: var(--brand-red);
  }
}

.cpu-typing {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 6px;
  min-block-size: 22px;
  color: var(--brand-grey);
  font-size: 12px;
}

.cpu-typing__wait {
  color: var(--brand-amber);
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.cpu-typing__word {
  color: #c7c7cc;
  font-weight: 700;
  letter-spacing: 0.04em;

  b {
    color: var(--brand-red-text);
  }
}

// ── The ring ──
.ring {
  position: relative;
  block-size: clamp(170px, 30vh, 216px);
  border-radius: 18px;
  background: var(--brand-bg-alt);
  overflow: hidden;
}

.ring__rope {
  position: absolute;
  inset-inline: 0;
  block-size: 3px;
  border-radius: 2px;

  &--1 {
    inset-block-start: 21%;
    background: rgba(42, 91, 215, 0.35);
  }

  &--2 {
    inset-block-start: 35%;
    background: rgba(29, 29, 31, 0.1);
  }

  &--3 {
    inset-block-start: 49%;
    background: rgba(220, 38, 38, 0.3);
  }
}

.ring__post {
  position: absolute;
  inset-block: 16% 19%;
  inline-size: 8px;
  border-radius: 4px;
  background: #d1d1d6;

  &--left {
    inset-inline-start: 10px;
  }

  &--right {
    inset-inline-end: 10px;
  }
}

.ring__floor {
  position: absolute;
  inset-inline: 0;
  inset-block-end: 0;
  block-size: 21%;
  background: #ebebef;
}

// People behind the ropes (top half of the ring)
.ring__crowd {
  position: absolute;
  inset-inline: 0;
  inset-block-start: 0;
  block-size: 54%;
}

// The final hit: the ring goes dark with light lines, only the boxers stay bright
.ring__dim {
  position: absolute;
  inset: 0;
  background:
    repeating-conic-gradient(from 0deg at 50% 62%, rgba(255, 255, 255, 0.07) 0deg 3deg, transparent 3deg 14deg),
    radial-gradient(circle at 50% 62%, rgba(15, 15, 25, 0.3), rgba(15, 15, 25, 0.88) 75%);
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.35s ease;

  .ring--finale & {
    opacity: 1;
  }
}

// Speed lines while the flying knee flies in slow motion
.ring__speed {
  position: absolute;
  inset: -30%;
  background: repeating-conic-gradient(from 0deg at 50% 50%, rgba(255, 255, 255, 0.16) 0deg 1.5deg, transparent 1.5deg 9deg);
  mask-image: radial-gradient(circle, transparent 28%, #000 62%);
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.2s ease;

  .ring--slow & {
    opacity: 1;
    animation: speed-spin 1.2s linear infinite;
  }
}

// The camera moves in during an ultimate (`scale` adds to the shake / quake `transform`)
.ring__stage {
  position: absolute;
  inset: 0;
  transform-origin: 50% 72%;
  transition: scale 0.45s cubic-bezier(0.2, 0.8, 0.3, 1);

  &--zoom {
    scale: 1.08;
  }

  &--slow {
    scale: 1.2;
    transition-duration: 1s;
  }

  &--shake {
    animation: ring-shake 0.32s ease;
  }

  &--quake {
    animation: ring-quake 0.7s ease-out;
  }
}

.ring__fighter--power {
  animation: power-glow 0.35s ease-in-out infinite alternate;
}

// Gold light and sparks behind the one powering up (same box as the boxer)
.aura {
  position: absolute;
  inset-block-end: 10px;
  block-size: 85%;
  aspect-ratio: 120 / 170;
  pointer-events: none;

  &--you {
    inset-inline-end: 50%;
    translate: 12% 0;
  }

  &--cpu {
    inset-inline-start: 50%;
    translate: -12% 0;
  }

  &::before {
    position: absolute;
    inset: 4% 6% 0;
    border-radius: 50% 50% 40% 40%;
    background: radial-gradient(ellipse at 50% 62%, rgba(255, 209, 102, 0.7), rgba(255, 209, 102, 0) 68%);
    content: "";
    animation: aura-pulse 0.4s ease-in-out infinite alternate;
  }

  i {
    position: absolute;
    inset-block-end: 6%;
    inset-inline-start: calc(12% + var(--n) * 7%);
    inline-size: 4px;
    block-size: 9px;
    border-radius: 2px;
    background: #ffd166;
    box-shadow: 0 0 6px #ffd166;
    opacity: 0;
    animation: spark-rise 0.7s ease-out infinite;
    animation-delay: calc(var(--n) * 0.07s);
  }
}

// The combo counter, on the side of the one playing the ultimate
.hit-count {
  position: absolute;
  z-index: 5;
  display: flex;
  align-items: baseline;
  gap: 4px;
  margin: 0;
  inset-block-start: 17%;
  color: #fff;
  font-style: italic;
  font-weight: 900;
  line-height: 1;
  pointer-events: none;
  text-shadow: 0 2px 0 var(--brand-ink);
  animation: count-pop 0.25s cubic-bezier(0.2, 1.6, 0.4, 1);

  &--you {
    inset-inline-start: 6%;
  }

  &--cpu {
    inset-inline-end: 6%;
  }

  b {
    color: #ffd166;
    font-size: 34px;
  }

  span {
    font-size: 14px;
    text-transform: uppercase;
  }
}

// Black bars at the top and bottom, like a film (the end of the fight)
.ring__bars {
  position: absolute;
  inset: 0;
  z-index: 4;
  pointer-events: none;

  &::before,
  &::after {
    position: absolute;
    inset-inline: 0;
    block-size: 9%;
    background: #0b0b10;
    content: "";
    transition: transform 0.4s cubic-bezier(0.2, 0.8, 0.3, 1);
  }

  &::before {
    inset-block-start: 0;
    transform: translateY(-100%);
  }

  &::after {
    inset-block-end: 0;
    transform: translateY(100%);
  }

  &.is-on::before,
  &.is-on::after {
    transform: none;
  }
}

// High up, so it does not cover the boxers' heads
.finale-banner {
  position: absolute;
  margin: 0;
  inset-inline: 0;
  inset-block-start: 1%;
  z-index: 5;
  color: #ffd166;
  font-size: 25px;
  font-style: italic;
  font-weight: 900;
  letter-spacing: 0.02em;
  pointer-events: none;
  text-align: center;
  text-shadow: 0 2px 0 var(--brand-ink), 0 0 18px rgba(255, 209, 102, 0.6);
  text-transform: uppercase;
  animation: banner-in 1.4s ease-out forwards;
}

// Over the loser sleeping on the floor, so the winner's face stays clear
.ko-stamp {
  position: absolute;
  margin: 0;
  inset-block-start: 30%;
  inline-size: 50%;

  &--cpu {
    inset-inline-start: 50%;
  }

  &--you {
    inset-inline-start: 0;
  }

  z-index: 5;
  color: #ffd166;
  font-size: 54px;
  font-style: italic;
  font-weight: 900;
  letter-spacing: -0.03em;
  line-height: 1;
  pointer-events: none;
  text-align: center;
  text-shadow: 0 3px 0 var(--brand-red), 0 6px 0 var(--brand-ink);
  animation: ko-stamp 0.5s cubic-bezier(0.2, 1.6, 0.4, 1);
}

.ring__flash {
  position: absolute;
  inset: 0;
  z-index: 6;
  background: #fff;
  pointer-events: none;
  animation: impact-flash 0.45s ease-out forwards;
}

// Both boxers stand in the middle, face to face: the front glove ends 15% before the
// edge of the drawing, so moving each one 12% toward the middle leaves a small gap
// between the gloves. `translate` (not `transform`) keeps the punch / hit / KO animations.
.ring__fighter {
  position: absolute;
  inset-block-end: 10px;
  block-size: 85%;
  aspect-ratio: 120 / 170;

  &--you {
    inset-inline-end: 50%;
    translate: 12% 0;
  }

  &--cpu {
    inset-inline-start: 50%;
    translate: -12% 0;
  }
}

.pow {
  position: absolute;
  z-index: 3;
  inline-size: 96px;
  block-size: 96px;
  margin: -48px 0 0 -48px;
  pointer-events: none;
  animation: pow-pop 0.62s ease-out forwards;

  svg {
    display: block;
    inline-size: 100%;
    block-size: 100%;
    fill: #ffd166;
  }

  // English word, the Khmer word under it
  b {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    color: var(--brand-ink);
    font-size: 18px;
    font-style: italic;
    font-weight: 900;
    letter-spacing: -0.02em;
    line-height: 1.05;
  }

  small {
    font-size: 13px;
    font-style: normal;
    font-weight: 700;
    letter-spacing: 0;
    line-height: 1.3;
  }

  &--small {
    inline-size: 70px;
    block-size: 70px;
    margin: -35px 0 0 -35px;

    b {
      font-size: 13px;
    }

    small {
      font-size: 10px;
    }
  }

  // The flying knee
  &--big {
    z-index: 5;
    inline-size: 136px;
    block-size: 136px;
    margin: -68px 0 0 -68px;
    animation-duration: 1.2s;

    svg {
      filter: drop-shadow(0 0 10px rgba(255, 209, 102, 0.9));
    }

    b {
      font-size: 17px;
    }

    small {
      font-size: 15px;
    }
  }
}

// A ring of light going out from where the big blow lands
.wave {
  position: absolute;
  z-index: 4;
  inline-size: 40px;
  block-size: 40px;
  margin: -20px 0 0 -20px;
  border: 4px solid #fff;
  border-radius: 50%;
  box-shadow: 0 0 14px #ffd166, inset 0 0 10px #ffd166;
  pointer-events: none;
  animation: wave-out 0.65s ease-out forwards;
}

.damage {
  position: absolute;
  z-index: 4;
  color: var(--brand-red);
  font-size: 18px;
  font-variant-numeric: tabular-nums;
  font-weight: 800;
  pointer-events: none;
  text-shadow: 0 1px 0 #fff, 0 -1px 0 #fff, 1px 0 0 #fff, -1px 0 0 #fff;
  animation: damage-rise 0.8s ease-out forwards;

  &--big {
    font-size: 30px;
    animation-duration: 1.3s;
  }
}

.countdown {
  position: absolute;
  inset: 0;
  z-index: 5;
  display: grid;
  place-items: center;
  background: rgba(255, 255, 255, 0.4); // light, so the bow before the fight shows through
  color: var(--brand-blue);
  font-size: 88px;
  font-weight: 900;
  letter-spacing: -0.04em;
  animation: countdown-pop 0.6s ease-out;

  &--go {
    color: var(--brand-red);
    font-size: 56px;
  }
}

// ── The word ──
.target {
  position: relative;
  display: grid;
  justify-items: center;
  gap: 2px;
  padding-block: 18px 14px;

  &--stunned > :not(.target__wait) {
    opacity: 0.3;
  }

  &--ultimate > :not(.target__wait) {
    visibility: hidden;
  }

  &--paragraph {
    justify-items: stretch;
    padding-block: 8px 6px;
  }

  // The question has its own space around it (FightQuestion)
  &--question {
    justify-items: stretch;
    padding-block: 0;
  }
}

.target__wait {
  position: absolute;
  inset-block-start: 4px;
  z-index: 1;
  padding: 2px 12px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 700;

  &--stunned {
    background: var(--brand-red-soft);
    color: var(--brand-red-text);
  }

  &--ultimate {
    inset-block-start: 40%;
    background: #fff7e0;
    color: #92600a;
  }
}

.target__word {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  font-size: clamp(32px, 9vw, 40px);
  font-weight: 800;
  letter-spacing: 0.02em;
  line-height: 1.15;

  span {
    position: relative;
    padding-inline: 1px;
    color: #c7c7cc;

    &.is-done {
      color: var(--brand-green);
    }

    &.is-current {
      color: var(--brand-ink);

      &::after {
        position: absolute;
        inset-inline: 2px;
        inset-block-end: -3px;
        block-size: 3px;
        border-radius: 2px;
        background: var(--brand-blue);
        content: "";
        animation: caret-blink 1s steps(2) infinite;
      }
    }

    &.is-wrong {
      color: var(--brand-red);
      animation: letter-nope 0.28s ease;

      &::after {
        background: var(--brand-red);
      }
    }
  }
}

.target__meaning {
  min-block-size: 1.7em;
  color: var(--brand-grey);
  font-size: 17px;
}

.target__combo {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-block-start: 4px !important;
  color: var(--brand-grey);
  font-size: 12px;
  font-weight: 600;

  i {
    inline-size: 10px;
    block-size: 10px;
    border-radius: 50%;
    background: var(--brand-line);
    transition: background-color 0.15s, transform 0.15s;

    &.is-on {
      background: var(--brand-amber);
      transform: scale(1.15);
    }
  }
}

@keyframes ring-shake {
  20% { transform: translate(-5px, 2px); }
  40% { transform: translate(5px, -2px); }
  60% { transform: translate(-3px, 1px); }
  80% { transform: translate(2px, 0); }
}

@keyframes ring-quake {
  10% { transform: translate(-10px, 4px) scale(1.04); }
  20% { transform: translate(9px, -4px) scale(1.04); }
  35% { transform: translate(-7px, 3px) scale(1.02); }
  50% { transform: translate(5px, -2px); }
  70% { transform: translate(-2px, 1px); }
}

@keyframes speed-spin {
  to { transform: rotate(360deg); }
}

@keyframes aura-pulse {
  from { opacity: 0.6; transform: scale(0.96); }
  to { opacity: 1; transform: scale(1.05); }
}

@keyframes spark-rise {
  0% { opacity: 0; transform: translateY(0); }
  20% { opacity: 1; }
  100% { opacity: 0; transform: translateY(-90px) scaleY(1.6); }
}

@keyframes count-pop {
  0% { opacity: 0; transform: scale(1.8); }
  100% { opacity: 1; transform: scale(1); }
}

@keyframes wave-out {
  0% { opacity: 1; transform: scale(0.4); }
  100% { opacity: 0; transform: scale(5); }
}

@keyframes power-glow {
  from { filter: drop-shadow(0 0 3px rgba(255, 209, 102, 0.9)); }
  to { filter: drop-shadow(0 0 6px #ffd166) drop-shadow(0 0 16px rgba(255, 209, 102, 0.8)); }
}

@keyframes banner-in {
  0% { opacity: 0; transform: translateX(-40%) skewX(-12deg); }
  20% { opacity: 1; transform: translateX(0) skewX(-12deg); }
  80% { opacity: 1; transform: translateX(3%) skewX(-12deg); }
  100% { opacity: 0; transform: translateX(40%) skewX(-12deg); }
}

@keyframes ko-stamp {
  0% { opacity: 0; transform: scale(2.4) rotate(-8deg); }
  100% { opacity: 1; transform: scale(1) rotate(-4deg); }
}

@keyframes impact-flash {
  0% { opacity: 1; }
  100% { opacity: 0; }
}

@keyframes hp-low {
  50% { opacity: 0.55; }
}

@keyframes pow-pop {
  0% { opacity: 0; transform: scale(0.3) rotate(-12deg); }
  25% { opacity: 1; transform: scale(1.12) rotate(4deg); }
  45% { transform: scale(1) rotate(0); }
  80% { opacity: 1; }
  100% { opacity: 0; transform: scale(1.05); }
}

@keyframes damage-rise {
  0% { opacity: 0; transform: translateY(0); }
  20% { opacity: 1; }
  100% { opacity: 0; transform: translateY(-34px); }
}

@keyframes countdown-pop {
  0% { opacity: 0; transform: scale(1.6); }
  30% { opacity: 1; transform: scale(1); }
}

@keyframes caret-blink {
  50% { opacity: 0.2; }
}

@keyframes letter-nope {
  25% { transform: translateX(-4px); }
  50% { transform: translateX(4px); }
  75% { transform: translateX(-2px); }
}

// ── Phones and tablets (the on-screen keyboard shows) ──
// The fight fills the screen below the header: the ring takes the height that is left (smaller on a
// small phone, never taller than on a computer), the keyboard sits at the bottom.
@media (hover: none) and (pointer: coarse) {
  .arena {
    block-size: calc(100dvh - var(--arena-top, 0px));

    > * {
      flex-shrink: 0;
    }
  }

  .cpu-typing {
    margin: 0 0 8px;
  }

  .ring {
    flex: 1 1 0;
    block-size: auto;
    min-block-size: 110px;
    max-block-size: 216px;
  }

  .arena__keyboard {
    margin-block-start: auto;
  }
}

// Short screens (e.g. iPhone SE): a little less space around the parts
@media (hover: none) and (pointer: coarse) and (max-height: 720px) {
  .arena__top {
    margin-block-end: 2px;
  }

  .arena__icon {
    inline-size: 36px;
    block-size: 36px;
  }

  .target {
    padding-block: 10px 8px;

    &--paragraph {
      padding-block: 6px 4px;
    }

    &--question {
      padding-block: 0;
    }
  }
}

@media (prefers-reduced-motion: reduce) {
  .arena * {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
}
</style>
