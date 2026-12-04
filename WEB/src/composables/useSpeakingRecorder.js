/**
 * Records the student's voice for speaking practice (T97) and gives a 16 kHz, 16-bit, mono WAV —
 * the format the scoring service (Azure) needs. The browser records with MediaRecorder (webm / mp4),
 * then the sound is decoded and turned into WAV here, so Laravel needs no extra tools.
 *
 *   const rec = useSpeakingRecorder({ maxSeconds: 15, onLimit: () => finish() })
 *   await rec.start()            // asks for the microphone the first time
 *   const { wav, url } = await rec.stop()   // url: to play "my voice" back
 *   rec.state: idle | recording | working   rec.seconds   rec.error: null | "no_support" | "denied" | "failed"
 */
const SAMPLE_RATE = 16000;

/** Float samples (-1 … 1) → a WAV Blob (PCM 16-bit, mono). */
export function encodeWav(samples, sampleRate = SAMPLE_RATE) {
  const buffer = new ArrayBuffer(44 + samples.length * 2);
  const view = new DataView(buffer);
  const text = (offset, value) => [...value].forEach((c, i) => view.setUint8(offset + i, c.charCodeAt(0)));

  text(0, "RIFF");
  view.setUint32(4, 36 + samples.length * 2, true);
  text(8, "WAVE");
  text(12, "fmt ");
  view.setUint32(16, 16, true); // fmt chunk size
  view.setUint16(20, 1, true); // PCM
  view.setUint16(22, 1, true); // mono
  view.setUint32(24, sampleRate, true);
  view.setUint32(28, sampleRate * 2, true); // bytes a second
  view.setUint16(32, 2, true); // bytes a sample
  view.setUint16(34, 16, true); // bits a sample
  text(36, "data");
  view.setUint32(40, samples.length * 2, true);

  let offset = 44;
  for (const sample of samples) {
    const s = Math.max(-1, Math.min(1, sample));
    view.setInt16(offset, s < 0 ? s * 0x8000 : s * 0x7fff, true);
    offset += 2;
  }

  return new Blob([view], { type: "audio/wav" });
}

/** Any recording the browser made → 16 kHz mono WAV. */
async function toWav(blob) {
  const AudioCtx = window.AudioContext || window.webkitAudioContext;
  const context = new AudioCtx();
  try {
    const decoded = await context.decodeAudioData(await blob.arrayBuffer());
    const length = Math.max(1, Math.ceil(decoded.duration * SAMPLE_RATE));
    const offline = new OfflineAudioContext(1, length, SAMPLE_RATE); // mono: the channels are mixed
    const source = offline.createBufferSource();
    source.buffer = decoded;
    source.connect(offline.destination);
    source.start();
    const rendered = await offline.startRendering();

    return encodeWav(rendered.getChannelData(0));
  } finally {
    context.close?.();
  }
}

export const canRecord = () =>
  typeof window !== "undefined" && !!navigator.mediaDevices?.getUserMedia && typeof window.MediaRecorder !== "undefined";

export function useSpeakingRecorder({ maxSeconds = 15, onLimit = null } = {}) {
  const state = ref("idle");
  const seconds = ref(0);
  const error = ref(null);

  let recorder = null;
  let stream = null;
  let chunks = [];
  let timer = null;
  let stopped = null; // resolves stop() when the recorder has finished

  const release = () => {
    clearInterval(timer);
    timer = null;
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
  };

  const start = async () => {
    error.value = null;
    if (!canRecord()) {
      error.value = "no_support";
      return false;
    }
    try {
      stream = await navigator.mediaDevices.getUserMedia({
        audio: { channelCount: 1, echoCancellation: true, noiseSuppression: true },
      });
    } catch (e) {
      error.value = e?.name === "NotAllowedError" || e?.name === "SecurityError" ? "denied" : "failed";
      return false;
    }

    chunks = [];
    recorder = new MediaRecorder(stream);
    recorder.ondataavailable = (event) => event.data.size && chunks.push(event.data);
    stopped = new Promise((resolve) => (recorder.onstop = resolve));
    recorder.start();
    state.value = "recording";
    seconds.value = 0;
    const startedAt = Date.now();
    timer = setInterval(() => {
      seconds.value = Math.floor((Date.now() - startedAt) / 1000);
      // At the time limit the page is told to stop (the sentence is short)
      if (Date.now() - startedAt >= maxSeconds * 1000) {
        clearInterval(timer);
        timer = null;
        onLimit?.();
      }
    }, 200);

    return true;
  };

  /** Stop and get { wav, url }, or null when nothing could be recorded. */
  const stop = async () => {
    if (!recorder) return null;
    if (recorder.state === "recording") recorder.stop();
    await stopped;
    release();
    state.value = "working";
    try {
      const recording = new Blob(chunks, { type: recorder.mimeType || "audio/webm" });
      const wav = await toWav(recording);
      return { wav, url: URL.createObjectURL(recording) };
    } catch {
      error.value = "failed";
      return null;
    } finally {
      recorder = null;
      state.value = "idle";
    }
  };

  /** Leave without sending (the page closes or the sentence changes). */
  const cancel = () => {
    if (recorder?.state === "recording") recorder.stop();
    recorder = null;
    release();
    state.value = "idle";
  };

  onBeforeUnmount(cancel);

  return { state, seconds, error, start, stop, cancel, maxSeconds };
}
