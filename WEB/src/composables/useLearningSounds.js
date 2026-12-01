/**
 * Short sounds for learning (T90): right answer, wrong answer, lesson done.
 * Made in code (Web Audio API) — no sound files to download on a slow phone.
 * Soft and short on purpose: a reward, never a noise.
 *
 * Sound on / off is one switch for the whole site (Me → Sounds), kept on this device.
 * Typing Fight keeps its own sound button (useFightSounds).
 * Phones only play sound after a tap, so the first tap on the page "unlocks" it.
 */
const STORAGE_KEY = "rien.sounds.off";

const readOff = () => {
  try {
    return localStorage.getItem(STORAGE_KEY) === "1";
  } catch {
    return false; // private window: sounds stay on
  }
};

// One state for the whole site: the switch in Me and every quiz share it
const isOn = ref(readOff() === false);
let context = null;

watch(isOn, (on) => {
  try {
    localStorage.setItem(STORAGE_KEY, on ? "0" : "1");
  } catch {
    // Private window: the choice is only kept until the page closes
  }
});

const audio = () => {
  if (!context) {
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) return null;
    context = new AudioContext();
  }
  if (context.state === "suspended") context.resume().catch(() => {});
  return context;
};

// The first tap anywhere unlocks sound (iPhone Safari needs this)
if (typeof window !== "undefined") {
  window.addEventListener("pointerdown", () => isOn.value && audio(), { once: true, passive: true });
}

/** One soft note: starts quietly, fades out (no click at the start or end). */
const note = (freq, { at = 0, length = 0.16, volume = 0.12, type = "sine" } = {}) => {
  const a = audio();
  if (!a) return;
  const t = a.currentTime + at;
  const osc = a.createOscillator();
  const gain = a.createGain();
  osc.type = type;
  osc.frequency.setValueAtTime(freq, t);
  gain.gain.setValueAtTime(0.0001, t);
  gain.gain.exponentialRampToValueAtTime(volume, t + 0.015);
  gain.gain.exponentialRampToValueAtTime(0.0001, t + length);
  osc.connect(gain).connect(a.destination);
  osc.start(t);
  osc.stop(t + length + 0.02);
};

const SOUNDS = {
  // Two quick rising notes: "ding-ding"
  right: () => {
    note(880, { length: 0.12 }); // A5
    note(1318.5, { at: 0.09, length: 0.22 }); // E6
  },
  // Two low falling notes, soft: "hmm" — not a buzzer
  wrong: () => {
    note(233, { length: 0.16, volume: 0.1, type: "triangle" });
    note(185, { at: 0.13, length: 0.26, volume: 0.1, type: "triangle" });
  },
  // A small happy chord going up: lesson done
  done: () => {
    [523.3, 659.3, 784, 1046.5].forEach((freq, i) => note(freq, { at: i * 0.09, length: 0.3, volume: 0.1 }));
    note(1568, { at: 0.42, length: 0.45, volume: 0.06 });
  },
};

export function useLearningSounds() {
  /** Play "right" / "wrong" / "done" (nothing when sounds are off). */
  const play = (name) => {
    if (!isOn.value) return;
    try {
      SOUNDS[name]?.();
    } catch {
      // No sound on this browser: the lesson works the same
    }
  };

  return { isOn, play };
}
