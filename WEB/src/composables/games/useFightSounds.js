/**
 * Typing Fight sounds, made in code with the Web Audio API (no sound files to download).
 * The browser only plays sound after a tap or key press, so the first sound waits for that.
 * Sound on / off is remembered on this device.
 */
const STORAGE_KEY = "rien.typingFight.muted";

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
    }
    if (context.state === "suspended") context.resume().catch(() => {});
    return context;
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

    const length = Math.floor(a.sampleRate * 0.07);
    const buffer = a.createBuffer(1, length, a.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < length; i++) data[i] = (Math.random() * 2 - 1) * (1 - i / length);
    const noise = a.createBufferSource();
    const filter = a.createBiquadFilter();
    const noiseGain = a.createGain();
    noise.buffer = buffer;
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

  const play = {
    punch: () => thump(160, 0.55),
    kick: () => thump(110, 0.7, 0.24),
    special: () => {
      thump(120, 0.8, 0.3);
      tone(880, 0.25, 0.12, "triangle", 0.05);
    },
    hurt: () => thump(220, 0.4, 0.12),
    tick: () => tone(660, 0.1, 0.15),
    go: () => tone(990, 0.25, 0.2, "triangle"),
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
