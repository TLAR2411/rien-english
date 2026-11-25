import { api } from "@/utils/api";

/*
 * Student games (T79, T80). API/routes/modules/learning-student.route.php
 * The game turned off in Admin → 404 (no pop-up: the page shows its own message).
 */

/** Typing Fight choose screen → { level, levels, round_seconds, cpu_wpm, best: { best_wpm, wins, games } }. level = "A1" … or empty. */
export const getTypingFight = async (level = null) =>
  (await api.get("student/games/typing-fight", { params: level ? { level } : {}, silent: true })).data.data;

/** Start a game → { id, level, round_seconds, words, cpu: { words, moves } } (the computer's moves come from the server). */
export const startTypingFight = async ({ level, speed }) =>
  (await api.post("student/games/typing-fight", { level, speed }, { silent: true })).data.data;

/** Visitors, no login (T83): the choose screen → { level, levels, round_seconds, cpu_wpm } (no best: nothing is saved). */
export const getGuestTypingFight = async () => (await api.get("site/games/typing-fight", { silent: true })).data.data;

/** Visitors, no login (T83): a round → { level, round_seconds, words, cpu: { words, moves } }. Not saved, no id. */
export const startGuestTypingFight = async ({ level, speed }) =>
  (await api.post("site/games/typing-fight", { level, speed }, { silent: true })).data.data;

/*
 * Typing Fight with a friend (T82): a room with a 6-letter code. Every call returns the room
 * as the player sees it: { code, status, players, words, started_at, server_now, last_hit, results, you, best, seq, … }.
 * Errors have no pop-up: the room screen shows its own message.
 */
const room = (code, action = "") => `student/games/rooms/${encodeURIComponent(code)}${action ? `/${action}` : ""}`;
const roomCall = async (code, action) => (await api.post(room(code, action), null, { silent: true })).data.data;

export const createFightRoom = async (level) => (await api.post("student/games/rooms", { level }, { silent: true })).data.data;
export const getFightRoom = async (code) => (await api.get(room(code), { silent: true })).data.data;
export const joinFightRoom = (code) => roomCall(code, "join");
export const readyFightRoom = (code) => roomCall(code, "ready");
export const pingFightRoom = (code) => roomCall(code, "ping");
export const timeUpFightRoom = (code) => roomCall(code, "time-up");
export const claimFightRoom = (code) => roomCall(code, "claim");
export const rematchFightRoom = (code) => roomCall(code, "rematch");
export const leaveFightRoom = (code) => roomCall(code, "leave");

/** One finished word: index = which word, keys = [[ms, "a"], …] typed for it (wrong letters too). */
export const sendFightWord = async (code, index, keys) =>
  (await api.post(room(code, "words"), { index, keys }, { silent: true })).data.data;

/** Send the keys typed ([[ms, "a"], …]) → the result worked out and saved by the server. */
export const finishTypingFight = async (id, keys) =>
  (await api.post(`student/games/typing-fight/${id}/finish`, { keys }, { silent: true })).data.data;
