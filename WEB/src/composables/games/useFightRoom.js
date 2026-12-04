import {
  claimFightRoom,
  createFightRoom,
  getFightRoom,
  joinFightRoom,
  leaveFightRoom,
  pingFightRoom,
  readyFightRoom,
  rematchFightRoom,
  sendFightWord,
  timeUpFightRoom,
} from "@/services/games";
import { getEcho } from "@/utils/echo";

/**
 * Typing Fight with a friend (T82): one room, kept up to date for the page.
 * - Live: Reverb channel presence-fight.{code} — "fight.updated" (the room), whispers (the
 *   friend's typing, for looks only), joining / leaving (who is here).
 * - Backup: the room is also asked for every few seconds, so the game works without Reverb.
 * - While fighting: "I am here" every 5 s; a friend gone for 15 s → claim the win (the server checks).
 * Laravel is the judge: health and the winner always come from the server.
 */
const PING_MS = 5000;
const POLL_LIVE_MS = 5000;
const POLL_BACKUP_MS = 1500;
const AWAY_MS = 15000;
const WHISPER_MS = 90;

export function useFightRoom() {
  const room = ref(null);
  const error = ref(""); // the server's message when something is refused (room full, closed…)
  const isLive = ref(false);
  const opponentTyping = reactive({ word: 0, letter: 0 });

  let echo = null;
  let channelCode = null;
  let poller = null;
  let pinger = null;
  let awayTimer = null;
  let lastPoll = 0;
  let offset = 0; // server clock − this computer's clock
  let whisperTimer = null;
  let pendingWhisper = null;

  const you = computed(() => room.value?.you ?? null);
  const otherSide = computed(() => (you.value === "host" ? "guest" : "host"));
  const me = computed(() => room.value?.players?.[you.value] ?? null);
  const opponent = computed(() => room.value?.players?.[otherSide.value] ?? null);

  /** The server's time now (ms), for the countdown and the round clock. */
  const serverNow = () => Date.now() + offset;

  /** Use a newer room (from a reply, a live update or a check); older ones are ignored. */
  const apply = (data) => {
    if (!data) return;
    const current = room.value;
    if (current && data.code === current.code && data.seq < current.seq) return;
    offset = data.server_now - Date.now();
    room.value = { ...data, you: data.you ?? current?.you ?? null, best: data.best ?? current?.best ?? null };
    if (data.status !== "playing") Object.assign(opponentTyping, { word: 0, letter: 0 });
    syncTimers();
  };

  const call = async (request) => {
    error.value = "";
    try {
      apply(await request());
      return true;
    } catch (e) {
      error.value = e?.response?.data?.message || "";
      if (e?.response?.status === 404) error.value ||= "not-found";
      return false;
    }
  };

  const refresh = () => room.value && call(() => getFightRoom(room.value.code));

  // ── Live connection ──

  const connect = async (code) => {
    disconnect();
    channelCode = code;
    echo = await getEcho().catch(() => null);
    if (echo && channelCode === code) {
      echo
        .join(`fight.${code}`)
        .here(() => (isLive.value = true))
        .joining((user) => user.id === opponent.value?.id && clearTimeout(awayTimer))
        .leaving((user) => user.id === opponent.value?.id && friendLeft())
        .listen(".fight.updated", apply)
        .listenForWhisper("typing", (e) => Object.assign(opponentTyping, e))
        .error(() => (isLive.value = false));
    }
    poller = setInterval(() => {
      const wait = isLive.value ? POLL_LIVE_MS : POLL_BACKUP_MS;
      if (Date.now() - lastPoll < wait || !room.value) return;
      lastPoll = Date.now();
      refresh();
    }, 500);
  };

  function disconnect() {
    if (echo && channelCode) echo.leave(`fight.${channelCode}`);
    channelCode = null;
    isLive.value = false;
    clearInterval(poller);
    clearInterval(pinger);
    clearTimeout(awayTimer);
    clearTimeout(whisperTimer);
    pinger = null;
  }

  /** The friend's browser left the channel: after 15 s without coming back, claim the win. */
  const friendLeft = () => {
    clearTimeout(awayTimer);
    if (room.value?.status !== "playing") return;
    awayTimer = setTimeout(() => call(() => claimFightRoom(room.value.code)), AWAY_MS + 500);
  };

  function syncTimers() {
    const playing = room.value?.status === "playing";
    if (playing && !pinger) {
      pinger = setInterval(async () => {
        await call(() => pingFightRoom(room.value.code));
        // Without the live connection nobody sees the friend leave: ask the server now and then
        if (!isLive.value && room.value?.status === "playing") claimFightRoom(room.value.code).then(apply).catch(() => {});
      }, PING_MS);
    } else if (!playing && pinger) {
      clearInterval(pinger);
      pinger = null;
    }
  }

  // ── Actions ──

  /** Make a room: topic = a topic id, null = Mixed (all topics). */
  const create = async (topic) => {
    const ok = await call(() => createFightRoom(topic));
    if (ok) await connect(room.value.code);
    return ok;
  };

  /** Open a room by its code: join it (or come back to it). */
  const open = async (code) => {
    const clean = String(code).trim().toUpperCase();
    const ok = await call(() => joinFightRoom(clean));
    if (ok) await connect(room.value.code);
    return ok;
  };

  const ready = () => call(() => readyFightRoom(room.value.code));
  const rematch = () => call(() => rematchFightRoom(room.value.code));
  const timeUp = () => call(() => timeUpFightRoom(room.value.code));

  /** Send a finished word; the reply (and the live update) has the new health of both players. */
  const sendWord = (index, keys) => call(() => sendFightWord(room.value.code, index, keys));

  const leave = async () => {
    if (room.value) await call(() => leaveFightRoom(room.value.code));
    disconnect();
    room.value = null;
  };

  /** Show my typing to the friend (looks only, never changes health). At most ~11 a second. */
  const whisper = (word, letter) => {
    pendingWhisper = { word, letter };
    if (whisperTimer || !echo || !channelCode) return;
    whisperTimer = setTimeout(() => {
      whisperTimer = null;
      echo?.join(`fight.${channelCode}`).whisper("typing", pendingWhisper);
    }, WHISPER_MS);
  };

  onBeforeUnmount(disconnect);

  return {
    room, error, isLive, opponentTyping, you, me, opponent,
    serverNow, create, open, ready, rematch, timeUp, sendWord, leave, whisper, refresh, disconnect,
  };
}
