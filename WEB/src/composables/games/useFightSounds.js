import crowdCheerUrl from "@/assets/sounds/typing-fight/crowd-cheer.mp3";
import crowdRoarUrl from "@/assets/sounds/typing-fight/crowd-roar.mp3";

/**
 * Typing Fight sounds. Hits, the bell and the countdown are made in code (Web Audio API).
 * The crowd is a real recording: two short clips cut from "Free Crowd Cheering Sounds" by
 * Gregor Quendel (CC BY 4.0, https://opengameart.org/content/free-crowd-cheering-sounds) —
 * the credit is shown on the game's choose screen.
 * The browser only plays sound after a tap or key press, so the first sound waits for that.
 * Sound on / off is remembered on this device.
 */
const STORAGE_KEY = "rien.typingFight.muted";
const RECORDINGS = { cheer: crowdCheerUrl, roar: crowdRoarUrl };
const CHEER_GAP_S = 0.45; // cheers closer together than this are skipped (fast typing)

const readMuted = () => {
  try {
    return localStorage.getItem(STORAGE_KEY) === "1";
  } catch {
    return false;
  }
};

export function useFightSounds() {
  const muted = ref(readMuted());
  let context = null;
  const recordings = {}; // name → AudioBuffer when loaded (a Promise while loading)
  let lastCheerAt = -1;

  watch(muted, (value) => {
    try {
      localStorage.setItem(STORAGE_KEY, value ? "1" : "0");
    } catch {
      // Private window: the choice is only kept until the page closes
    }
  });

  const audio = () => {
    if (!context) {
      const AudioContext = window.AudioContext || window.webkitAudioContext;
      if (!AudioContext) return null;
      context = new AudioContext();
      loadRecordings(context);
    }
    if (context.state === "suspended") context.resume().catch(() => {});
    return context;
  };

  /** White noise ("shhh"); `fade` makes it die away. */
  const noiseBuffer = (a, seconds, fade = false) => {
    const length = Math.floor(a.sampleRate * seconds);
    const buffer = a.createBuffer(1, length, a.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < length; i++) data[i] = (Math.random() * 2 - 1) * (fade ? 1 - i / length : 1);
    return buffer;
  };

  /** A short low "thump" with a little noise: a punch landing. */
  const thump = (freq, volume, duration = 0.18) => {
    const a = audio();
    if (!a || muted.value) return;
    const t = a.currentTime;

    const osc = a.createOscillator();
    const gain = a.createGain();
    osc.frequency.setValueAtTime(freq, t);
    osc.frequency.exponentialRampToValueAtTime(45, t + duration);
    gain.gain.setValueAtTime(volume, t);
    gain.gain.exponentialRampToValueAtTime(0.001, t + duration);
    osc.connect(gain).connect(a.destination);
    osc.start(t);
    osc.stop(t + duration);

    const noise = a.createBufferSource();
    const filter = a.createBiquadFilter();
    const noiseGain = a.createGain();
    noise.buffer = noiseBuffer(a, 0.07, true);
    filter.type = "lowpass";
    filter.frequency.value = 1400;
    noiseGain.gain.value = volume * 0.7;
    noise.connect(filter).connect(noiseGain).connect(a.destination);
    noise.start(t);
  };

  /** A clean tone: countdown beeps and the bell. */
  const tone = (freq, duration = 0.12, volume = 0.18, type = "sine", delay = 0) => {
    const a = audio();
    if (!a || muted.value) return;
    const t = a.currentTime + delay;
    const osc = a.createOscillator();
    const gain = a.createGain();
    osc.type = type;
    osc.frequency.value = freq;
    gain.gain.setValueAtTime(volume, t);
    gain.gain.exponentialRampToValueAtTime(0.001, t + duration);
    osc.connect(gain).connect(a.destination);
    osc.start(t);
    osc.stop(t + duration);
  };

  /** Download the crowd clips once (they load during the 3-2-1 countdown). */
  const loadRecordings = (a) => {
    Object.entries(RECORDINGS).forEach(([name, url]) => {
      if (recordings[name]) return;
      recordings[name] = fetch(url)
        .then((response) => response.arrayBuffer())
        .then((data) => a.decodeAudioData(data))
        .then((buffer) => (recordings[name] = buffer))
        .catch(() => (recordings[name] = null)); // no crowd sound; tried again next time
    });
  };

  /** Play a crowd clip, a little faster or slower each time so it never sounds the same. */
  const recording = (name, volume) => {
    const a = audio();
    const buffer = recordings[name];
    if (!a || muted.value || !(buffer instanceof AudioBuffer)) return;
    const source = a.createBufferSource();
    const gain = a.createGain();
    source.buffer = buffer;
    source.playbackRate.value = 0.94 + Math.random() * 0.12;
    gain.gain.value = volume;
    source.connect(gain).connect(a.destination);
    source.start();
  };

  /** A rising "whoosh" while the winner powers up. */
  const charge = (duration) => {
    const a = audio();
    if (!a || muted.value) return;
    const t = a.currentTime;
    const osc = a.createOscillator();
    const soft = a.createBiquadFilter();
    const gain = a.createGain();
    osc.type = "sawtooth";
    osc.frequency.setValueAtTime(110, t);
    osc.frequency.exponentialRampToValueAtTime(880, t + duration);
    soft.type = "lowpass";
    soft.frequency.setValueAtTime(400, t);
    soft.frequency.exponentialRampToValueAtTime(3000, t + duration);
    gain.gain.setValueAtTime(0.0001, t);
    gain.gain.exponentialRampToValueAtTime(0.09, t + duration * 0.8);
    gain.gain.exponentialRampToValueAtTime(0.0001, t + duration);
    osc.connect(soft).connect(gain).connect(a.destination);
    osc.start(t);
    osc.stop(t + duration);
  };

  const play = {
    punch: () => thump(160, 0.55),
    kick: () => thump(110, 0.7, 0.24),
    special: () => {
      thump(120, 0.8, 0.3);
      tone(880, 0.25, 0.12, "triangle", 0.05);
    },
    hurt: () => thump(220, 0.4, 0.12),
    elbow: () => thump(240, 0.6, 0.12),
    knee: () => thump(120, 0.75, 0.22),
    tick: () => tone(660, 0.1, 0.15),
    go: () => tone(990, 0.25, 0.2, "triangle"),
    cheer: () => {
      const now = context?.currentTime ?? 0;
      if (lastCheerAt >= 0 && now - lastCheerAt < CHEER_GAP_S) return;
      lastCheerAt = now;
      recording("cheer", 0.5);
    },
    roar: (volume = 0.8) => recording("roar", volume),
    charge: () => charge(1.1),
    finalHit: () => {
      thump(90, 1, 0.6);
      thump(60, 0.8, 0.9);
      tone(1320, 0.5, 0.1, "triangle", 0.02);
    },
    bell: () => {
      tone(740, 1.2, 0.25);
      tone(1110, 1, 0.12, "sine", 0.02);
      tone(740, 1.2, 0.2, "sine", 0.45);
    },
  };

  /** Call from a tap or key press so later sounds may play. */
  const unlock = () => audio();

  onBeforeUnmount(() => {
    context?.close().catch(() => {});
    context = null;
  });

  return { muted, play, unlock };
}
