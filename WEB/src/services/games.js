import { api } from "@/utils/api";

/*
 * Student games (T79, T80). API/routes/modules/learning-student.route.php
 * The game turned off in Admin → 404 (no pop-up: the page shows its own message).
 */

/**
 * Typing Fight choose screen → { topics: [{ id, name_en, name_km, icon, words_count, paragraphs_count, questions_count }],
 * round_seconds, cpu_wpm, paragraph_hit: { easy, normal, hard }, question_hit: { easy, normal, hard }, question_seconds,
 * best: { best_wpm, wins, games } }.
 */
export const getTypingFight = async () => (await api.get("student/games/typing-fight", { silent: true })).data.data;

/**
 * Start a game (topic = id, null = Mixed; kind = "words" | "paragraph" (T86) | "question" (T87))
 * → { id, kind, topic, round_seconds, words, paragraph, hit, cpu: { words, moves } } (the computer's moves come from the server).
 * Question mode also: questions: [{ question, answers: [3] }] (never which one is right), damage; round_seconds = one question.
 */
export const startTypingFight = async ({ topic, speed, kind }) =>
  (await api.post("student/games/typing-fight", { topic, speed, kind }, { silent: true })).data.data;

/** Visitors, no login (T83): the choose screen → { topics, round_seconds, cpu_wpm, paragraph_hit } (no best: nothing is saved). */
export const getGuestTypingFight = async () => (await api.get("site/games/typing-fight", { silent: true })).data.data;

/**
 * Visitors, no login (T83): a round (topic = id, null = Mixed; kind as above) → the same as startTypingFight, not saved, no id.
 * Question mode: also token = the right answers, sealed by the server (the browser cannot read them).
 */
export const startGuestTypingFight = async ({ topic, speed, kind }) =>
  (await api.post("site/games/typing-fight", { topic, speed, kind }, { silent: true })).data.data;

/*
 * Typing Fight with a friend (T82): a room with a 6-letter code. Every call returns the room
 * as the player sees it: { code, status, players, words, started_at, server_now, last_hit, results, you, best, seq, … }.
 * Errors have no pop-up: the room screen shows its own message.
 */
const room = (code, action = "") => `student/games/rooms/${encodeURIComponent(code)}${action ? `/${action}` : ""}`;
const roomCall = async (code, action) => (await api.post(room(code, action), null, { silent: true })).data.data;

/** A new room for a topic (id, null = Mixed). */
export const createFightRoom = async (topic) => (await api.post("student/games/rooms", { topic }, { silent: true })).data.data;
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

/**
 * Question mode (T87): one answer (null = time up) → { right, answer: the right answer, late, hp: { you, cpu },
 * result: null, or the saved result when this answer ended the fight }.
 */
export const answerTypingFight = async (id, index, answer) =>
  (await api.post(`student/games/typing-fight/${id}/answer`, { index, answer }, { silent: true })).data.data;

/** Question mode for visitors (T87): one answer of a round, with its sealed token → { right, answer }. Nothing is saved. */
export const answerGuestTypingFight = async (token, index, answer) =>
  (await api.post("site/games/typing-fight/answer", { token, index, answer }, { silent: true })).data.data;

/** Send the keys typed ([[ms, "a"], …]) → the result worked out and saved by the server. */
export const finishTypingFight = async (id, keys) =>
  (await api.post(`student/games/typing-fight/${id}/finish`, { keys }, { silent: true })).data.data;
