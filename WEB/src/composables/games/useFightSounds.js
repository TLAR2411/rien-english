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

  /**
   * People shouting together: noise shaped like an "aah" voice, plus a few "woo!" voices
   * that slide up. Short = a cheer after a hit, long = the roar at the end.
   */
  const crowd = (duration, volume) => {
    const a = audio();
    if (!a || muted.value) return;
    const t = a.currentTime;

    const out = a.createGain();
    out.gain.setValueAtTime(0.0001, t);
    out.gain.exponentialRampToValueAtTime(volume, t + Math.min(0.25, duration * 0.3));
    out.gain.setValueAtTime(volume, t + duration * 0.5);
    out.gain.exponentialRampToValueAtTime(0.0001, t + duration);
    out.connect(a.destination);

    const noise = a.createBufferSource();
    noise.buffer = noiseBuffer(a, duration);
    [
      [700, 3, 1],
      [1150, 4, 0.7],
      [2600, 5, 0.35],
    ].forEach(([freq, q, level]) => {
      const band = a.createBiquadFilter();
      const gain = a.createGain();
      band.type = "bandpass";
      band.Q.value = q;
      band.frequency.setValueAtTime(freq * 0.9, t);
      band.frequency.linearRampToValueAtTime(freq * 1.1, t + duration * 0.4);
      gain.gain.value = level;
      noise.connect(band).connect(gain).connect(out);
    });
    noise.start(t);

    for (let i = 0; i < 6; i++) {
      const start = t + Math.random() * 0.15;
      const freq = 260 + Math.random() * 260;
      const osc = a.createOscillator();
      const soft = a.createBiquadFilter();
      const gain = a.createGain();
      osc.type = "sawtooth";
      osc.frequency.setValueAtTime(freq, start);
      osc.frequency.exponentialRampToValueAtTime(freq * 1.5, start + 0.25);
      osc.frequency.exponentialRampToValueAtTime(freq * 1.2, start + duration * 0.8);
      soft.type = "lowpass";
      soft.frequency.value = 1400;
      gain.gain.setValueAtTime(0.0001, start);
      gain.gain.exponentialRampToValueAtTime(0.04, start + 0.08);
      gain.gain.exponentialRampToValueAtTime(0.0001, start + duration * 0.85);
      osc.connect(soft).connect(gain).connect(out);
      osc.start(start);
      osc.stop(t + duration);
    }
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
    cheer: () => crowd(0.7, 0.3),
    roar: () => crowd(3, 0.5),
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
