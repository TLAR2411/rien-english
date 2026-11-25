import { api } from "@/utils/api";

/*
 * Student games (T79+).
 */

/**
 * A new Typing Fight game against the computer → { level, levels, round_seconds, cpu_wpm, words }.
 * level = "A1" … (empty = the student's own level). The game turned off in Admin → 404 (no pop-up).
 */
export const getTypingFight = async (level = null) =>
  (await api.get("student/games/typing-fight", { params: level ? { level } : {}, silent: true })).data.data;
