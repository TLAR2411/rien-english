<script setup>
import FightCrowd from "@/components/games/typing-fight/FightCrowd.vue";
import FightFighter from "@/components/games/typing-fight/FightFighter.vue";
import { ULTIMATE, reactionTo } from "@/components/games/typing-fight/fighterRig";
import FightKeyboard from "@/components/games/typing-fight/FightKeyboard.vue";
import { useCpuFighter } from "@/composables/games/useCpuFighter";
import { useFightSounds } from "@/composables/games/useFightSounds";
import { FIGHT, useTypingFight } from "@/composables/games/useTypingFight";

/**
 * The fight screen of Typing Fight (T79, T80): health bars, clock, the ring with both
 * fighters, the word to type (with its Khmer meaning) and a keyboard for phones.
 * Starts with a 3-2-1 countdown. Emits "finished" with the result seen here and the keys
 * typed (the page sends the keys; the server's result is the real one), "quit" when closed.
 *
 * game = { id, words, round_seconds, cpu: { words, moves } } from the server, speed = "easy" | "normal" | "hard" (label)
 *
 * With a friend (T82): duel = useFightRoom(). The countdown ends at the server's start time, each
 * finished word is sent to the server, the friend's typing shows live, and health and the end
 * of the fight come from the server (Laravel is the judge). "finished" then has the server's result.
 *
 * The end of a fight with a winner: the ring goes dark, the winner powers up and plays the
 * ultimate (two elbows and a knee, then one big slow flying knee with a freeze and a white flash), the loser is
 * thrown down and sleeps on the floor, and the crowd roars. People behind the ring cheer every hit.
 * The boxers fight Kun Khmer style (elbows, knees, kicks — see fighterRig.js) and bow before the fight.
 * 3 clean words in a row (super combo) play the same ultimate in the middle of the fight: the other
 * boxer is thrown back and gets up again (the damage is the game's normal super damage).
 */
const props = defineProps({
  game: { type: Object, required: true },
  speed: { type: String, default: "normal" },
  duel: { type: Object, default: null },
});
const emit = defineEmits(["finished", "quit"]);

const { t, locale } = useI18n({ useScope: "global" });
const sounds = useFightSounds();

const youRef = ref(null);
const cpuRef = ref(null);
const stageRef = ref(null);
const effects = ref([]); // POW stars and damage numbers on the ring
const shaking = ref(false);
const countdown = ref("");
const ending = ref(null); // "win" | "lose" | "draw" while the fighters fall / cheer
const finale = ref(""); // "" | "charge" (dark ring, winner powers up) | "impact" (the last blow landed)
const powerSide = ref(null); // "you" | "cpu": the winner who plays the ultimate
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

/** A star with a word ("POW" + the Khmer word) and the damage number over the fighter who was hit. */
const showHit = (onCpu, label, damage, small = false) => {
  const id = ++effectId;
  const left = onCpu ? 64 + Math.random() * 6 : 36 - Math.random() * 6;
  if (label) effects.value.push({ id, kind: "pow", label: label.en ?? label, km: label.km, small, left, top: 30 + Math.random() * 10 });
  effects.value.push({ id: `${id}d`, kind: "damage", label: `−${damage}`, left: onCpu ? 74 : 20, top: 18 });
  later(() => (effects.value = effects.value.filter((e) => e.id !== id && e.id !== `${id}d`)), 820);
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
};

// ── The ultimate: dark ring, power up, two elbows and a knee, then one big slow flying knee ──
const HIT_STOP_MS = 200;
const BLOWS = [
  { label: ELBOW, sound: "elbow" },
  { label: ELBOW, sound: "elbow" },
  { label: KNEE, sound: "knee" },
];
let comboTimers = [];

const stopCombo = () => {
  comboTimers.forEach(clearTimeout);
  comboTimers = [];
};

/**
 * Play the ultimate of `by` ("you" | "cpu"), starting in `startIn` ms.
 * `schedule(fn, ms)` keeps the timers; `bigBlow(target)` runs when the flying knee lands.
 * Gives back when the flying knee lands (ms from now).
 */
const ultimate = (by, startIn, schedule, bigBlow) => {
  const youAttack = by === "you";
  const [attacker, target] = youAttack ? [youRef, cpuRef] : [cpuRef, youRef];
  const blowAt = (part) => startIn + ULTIMATE.ms * part;
  powerSide.value = by;

  schedule(() => {
    finale.value = "charge";
    sounds.play.charge();
    attacker.value?.act("ultimate", true);
  }, startIn);

  ULTIMATE.hits.slice(0, -1).forEach((part, i) =>
    schedule(() => {
      const blow = BLOWS[i % BLOWS.length];
      target.value?.act(reactionTo(blow.sound), true);
      showHit(youAttack, blow.label, 0, true);
      sounds.play[blow.sound]();
      cheer.value += 1;
    }, blowAt(part)),
  );

  // The big one: freeze, white flash, the ring shakes
  const landsAt = blowAt(ULTIMATE.hits.at(-1));
  schedule(() => {
    bigBlow(target);
    attacker.value?.hold(HIT_STOP_MS);
    target.value?.hold(HIT_STOP_MS);
    finale.value = "impact";
    impactFlash.value = true;
    quake.value = true;
    sounds.play.finalHit();
    later(() => (impactFlash.value = false), 450);
    later(() => (quake.value = false), 700);
  }, landsAt);

  return landsAt;
};

/**
 * The ultimate in the middle of the fight: a super combo (3 clean words), or the computer's after
 * 3 wrong letters in a row (reason "mistakes"). The other boxer gets up again.
 */
const superCombo = (by, reason) => {
  if (ending.value) return; // that hit ended the fight: the end shows its own ultimate
  stopCombo();
  const schedule = (fn, ms) => comboTimers.push(setTimeout(fn, ms));
  bannerText.value = reason === "mistakes" ? t("3 wrong letters in a row!") : t("Super combo!");
  const landsAt = ultimate(by, 0, schedule, (target) => {
    target.value?.act("bigHit", true);
    sounds.play.roar(0.5);
  });
  schedule(() => {
    finale.value = "";
    powerSide.value = null;
  }, landsAt + 700);
};

const onHit = ({ by, move, damage, small, reason }) => {
  const [attacker, target] = by === "you" ? [youRef, cpuRef] : [cpuRef, youRef];
  cheer.value += 1;

  if (move === "special" && !small) {
    showHit(by === "you", null, damage);
    sounds.play.cheer();
    // Wait one moment: if this word ended the fight, the end plays instead
    return later(() => superCombo(by, reason), 0);
  }

  const strike = attacker.value?.act(move) ?? move;
  target.value?.act(reactionTo(strike));
  showHit(by === "you", small ? "BAM" : LABELS[strike] ?? PUNCH, damage, small);
  if (small) sounds.play.hurt();
  else {
    (sounds.play[strike] ?? sounds.play[move])();
    sounds.play.cheer();
  }
  // Big hits shake the ring: a kick, or any word the computer finishes
  if (!small && (move !== "punch" || by === "cpu")) shake();
};

// The end of the fight: when each part starts (ms after the bell)
const POWER_UP_AT = 500;
const ASLEEP_FOR_MS = 3000; // the loser sleeps on the floor this long before the result

/** The winner's ultimate on the loser, then `done()`. A draw just ends. */
const finish = (result, done) => {
  stopCombo();
  sounds.play.bell();
  ending.value = result;
  if (result === "draw") {
    finale.value = "";
    return later(done, 1700);
  }

  const youWon = result === "win";
  bannerText.value = t("Final hit!");
  const landsAt = ultimate(youWon ? "you" : "cpu", POWER_UP_AT, later, () => {
    koSide.value = youWon ? "cpu" : "you";
    roar.value = true;
    sounds.play.roar();
    later(() => (koStamp.value = true), HIT_STOP_MS + 150);
  });

  later(() => (winSide.value = powerSide.value), POWER_UP_AT + ULTIMATE.ms + HIT_STOP_MS);
  later(done, landsAt + ASLEEP_FOR_MS);
};

const onEnd = (result) => {
  cpuPlayer.stop();
  finish(result.result, () => emit("finished", result));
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

const fight = useTypingFight({ onHit, onEnd, onWord, onTimeUp: () => duel?.timeUp(), friend: Boolean(duel) });
const cpuPlayer = useCpuFighter(fight);

if (duel) {
  watch(
    () => duel.room.value?.seq,
    () => {
      const room = duel.room.value;
      if (!room) return;
      const hit = room.last_hit;
      // The friend finished a word: their wrong letters hit themselves, their word hits me
      if (hit && hit.seq > seenHit && hit.by !== duel.me.value?.id && fight.phase.value !== "ready") {
        if (hit.mistakes) onHit({ by: "you", move: "punch", damage: hit.mistakes * FIGHT.missDamage, small: true });
        // damage 0 = finished during an ultimate: no hit
        if (hit.damage > 0) later(() => onHit({ by: "cpu", move: hit.move, damage: hit.damage }), hit.mistakes ? 260 : 0);
        if (hit.move === "special") fight.friendUltimate(); // my friend's super combo pauses the fight
        fight.setOpponent(duel.opponent.value?.word ?? 0, 0);
      }
      if (hit) seenHit = Math.max(seenHit, hit.seq);
      syncFromServer();
      if (room.status === "finished") friendFightOver(room);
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
  finish(mine.result, () =>
    emit("finished", { ...mine, knock_out: room.knock_out, gap: Math.abs(mine.hp_left - (friend?.hp_left ?? 0)), left: room.left }),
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
    if (duel) {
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
  fight.type(letter);
  duel?.whisper(fight.you.index, fight.you.letter);
};

// The real keyboard (computer): letters a–z only
const onKeydown = (event) => {
  if (event.metaKey || event.ctrlKey || event.altKey) return;
  const key = event.key?.toLowerCase();
  if (!/^[a-z]$/.test(key ?? "")) return;
  if (fight.phase.value !== "play") return;
  event.preventDefault();
  type(key);
};
useEventListener(window, "keydown", onKeydown);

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
const opponentTypingLabel = computed(() =>
  duel ? t("{name} is typing", { name: duel.opponent.value?.name || t("Your friend") }) : t("Computer is typing"),
);
</script>

<template>
  <section class="arena" :aria-label="$t('Typing Fight')">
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
      <div class="hp hp--you" :class="{ 'hp--low': fight.you.hp <= 25 }">
        <div class="hp__top">
          <span class="hp__who">{{ $t("You") }}</span>
          <span class="hp__num">{{ fight.you.hp }}</span>
        </div>
        <div class="hp__bar" role="meter" :aria-label="$t('Your health')" aria-valuemin="0" :aria-valuemax="FIGHT.maxHp" :aria-valuenow="fight.you.hp">
          <i class="hp__ghost" :style="{ width: hpPercent(fight.you.hp) }" />
          <i class="hp__fill" :style="{ width: hpPercent(fight.you.hp) }" />
        </div>
      </div>
      <div class="clock" :class="{ 'clock--hurry': fight.phase.value === 'play' && fight.secondsLeft.value <= 10 }">
        <b>{{ fight.phase.value === "ready" ? game.round_seconds : fight.secondsLeft.value }}</b>
        <span>{{ $t("sec") }}</span>
      </div>
      <div class="hp hp--cpu" :class="{ 'hp--low': fight.cpu.hp <= 25 }">
        <div class="hp__top">
          <span class="hp__who">{{ opponentLabel }}</span>
          <span class="hp__num">{{ fight.cpu.hp }}</span>
        </div>
        <div class="hp__bar" role="meter" :aria-label="duel ? $t('Your friend\'s health') : $t('Computer health')" aria-valuemin="0" :aria-valuemax="FIGHT.maxHp" :aria-valuenow="fight.cpu.hp">
          <i class="hp__ghost" :style="{ width: hpPercent(fight.cpu.hp) }" />
          <i class="hp__fill" :style="{ width: hpPercent(fight.cpu.hp) }" />
        </div>
      </div>
    </div>
    <p class="cpu-typing" aria-hidden="true">
      <span v-if="fight.cpu.wait" class="cpu-typing__wait">{{ fight.cpu.wait === "ultimate" ? $t("Ultimate!") : $t("Stunned!") }}</span>
      <template v-else>
        <span>{{ opponentTypingLabel }}</span>
        <span class="cpu-typing__word"><b>{{ cpuTyped }}</b>{{ cpuLeft }}</span>
      </template>
    </p>

    <!-- The ring -->
    <div class="ring" :class="{ 'ring--finale': finale }">
      <FightCrowd class="ring__crowd" :cheer="cheer" :roar="roar" />
      <span class="ring__rope ring__rope--1" />
      <span class="ring__rope ring__rope--2" />
      <span class="ring__rope ring__rope--3" />
      <span class="ring__post ring__post--left" />
      <span class="ring__post ring__post--right" />
      <span class="ring__floor" />
      <span class="ring__dim" />
      <div ref="stageRef" class="ring__stage" :class="{ 'ring__stage--shake': shaking, 'ring__stage--quake': quake }">
        <FightFighter
          ref="youRef"
          team="blue"
          class="ring__fighter ring__fighter--you"
          :class="{ 'ring__fighter--power': finale === 'charge' && powerSide === 'you' }"
          :ko="koSide === 'you'"
          :win="winSide === 'you'"
          :dizzy="fight.you.wait === 'stunned'"
          :tired="fight.you.hp <= 25"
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
          :tired="fight.cpu.hp <= 25"
        />
        <template v-for="effect in effects" :key="effect.id">
          <div
            v-if="effect.kind === 'pow'"
            class="pow"
            :class="{ 'pow--small': effect.small }"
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
          <div v-else-if="effect.label !== '−0'" class="damage" :style="{ left: `${effect.left}%`, top: `${effect.top}%` }">
            {{ effect.label }}
          </div>
        </template>
      </div>
      <p v-if="finale === 'charge'" class="finale-banner">{{ bannerText }}</p>
      <p v-if="koStamp" class="ko-stamp" :class="`ko-stamp--${koSide}`">K.O.</p>
      <span v-if="impactFlash" class="ring__flash" />
      <div v-if="countdown" :key="countdown" class="countdown" :class="{ 'countdown--go': countdown.length > 1 }" aria-live="assertive">
        {{ countdown }}
      </div>
    </div>

    <!-- The word to type -->
    <!-- During an ultimate: hit by it → the word waits (dimmed); doing it → the next word shows after it -->
    <div class="target" :class="fight.you.wait && `target--${fight.you.wait}`">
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

    <FightKeyboard class="arena__keyboard" @key="type" />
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
  color: var(--rien-ink);
  cursor: pointer;

  &:hover {
    background: var(--rien-bg-alt);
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
  color: var(--rien-grey);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.hp--you .hp__who {
  color: var(--rien-blue);
}

.hp--cpu {
  .hp__who {
    color: var(--rien-red-text);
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
  background: var(--rien-line);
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
    background: var(--rien-blue);
  }

  .hp--cpu & {
    background: var(--rien-red);
  }

  .hp--low & {
    background: var(--rien-red);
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
    color: var(--rien-grey);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
  }

  &--hurry b {
    color: var(--rien-red);
  }
}

.cpu-typing {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 6px;
  min-block-size: 22px;
  color: var(--rien-grey);
  font-size: 12px;
}

.cpu-typing__wait {
  color: var(--rien-amber);
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.cpu-typing__word {
  color: #c7c7cc;
  font-weight: 700;
  letter-spacing: 0.04em;

  b {
    color: var(--rien-red-text);
  }
}

// ── The ring ──
.ring {
  position: relative;
  block-size: clamp(170px, 30vh, 216px);
  border-radius: 18px;
  background: var(--rien-bg-alt);
  overflow: hidden;
}

.ring__rope {
  position: absolute;
  inset-inline: 0;
  block-size: 3px;
  border-radius: 2px;

  &--1 {
    inset-block-start: 21%;
    background: rgba(37, 99, 235, 0.35);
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

.ring__stage {
  position: absolute;
  inset: 0;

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
  text-shadow: 0 2px 0 var(--rien-ink), 0 0 18px rgba(255, 209, 102, 0.6);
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
  text-shadow: 0 3px 0 var(--rien-red), 0 6px 0 var(--rien-ink);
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
    color: var(--rien-ink);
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
}

.damage {
  position: absolute;
  z-index: 4;
  color: var(--rien-red);
  font-size: 18px;
  font-variant-numeric: tabular-nums;
  font-weight: 800;
  pointer-events: none;
  text-shadow: 0 1px 0 #fff, 0 -1px 0 #fff, 1px 0 0 #fff, -1px 0 0 #fff;
  animation: damage-rise 0.8s ease-out forwards;
}

.countdown {
  position: absolute;
  inset: 0;
  z-index: 5;
  display: grid;
  place-items: center;
  background: rgba(255, 255, 255, 0.4); // light, so the bow before the fight shows through
  color: var(--rien-blue);
  font-size: 88px;
  font-weight: 900;
  letter-spacing: -0.04em;
  animation: countdown-pop 0.6s ease-out;

  &--go {
    color: var(--rien-red);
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
    background: var(--rien-red-soft);
    color: var(--rien-red-text);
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
      color: var(--rien-green);
    }

    &.is-current {
      color: var(--rien-ink);

      &::after {
        position: absolute;
        inset-inline: 2px;
        inset-block-end: -3px;
        block-size: 3px;
        border-radius: 2px;
        background: var(--rien-blue);
        content: "";
        animation: caret-blink 1s steps(2) infinite;
      }
    }

    &.is-wrong {
      color: var(--rien-red);
      animation: letter-nope 0.28s ease;

      &::after {
        background: var(--rien-red);
      }
    }
  }
}

.target__meaning {
  min-block-size: 1.7em;
  color: var(--rien-grey);
  font-size: 17px;
}

.target__combo {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-block-start: 4px !important;
  color: var(--rien-grey);
  font-size: 12px;
  font-weight: 600;

  i {
    inline-size: 10px;
    block-size: 10px;
    border-radius: 50%;
    background: var(--rien-line);
    transition: background-color 0.15s, transform 0.15s;

    &.is-on {
      background: var(--rien-amber);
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

@media (prefers-reduced-motion: reduce) {
  .arena * {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
}
</style>
