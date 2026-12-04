import { api } from "@/utils/api";

/*
 * Speaking practice (T97) — API/app/Http/Controllers/Api/Learning/Student/SpeakingController.php
 */

/** Sentences of a level → { ready, mode (azure | fake | browser | null), not_ready_reason, is_sample, levels, level, sentences, tries_left_today } */
export const getSpeaking = async (level = null) =>
  (await api.get("student/speaking", { params: level ? { level } : {}, silent: true })).data.data;

/**
 * Send a recording (16 kHz mono WAV Blob) → { score, accuracy, fluency, completeness, words, best_score, … }.
 * No pop-up: the page shows its own message. A refused one throws; its `reason` says why
 * (not_heard, not_set_up, busy, daily_limit) — see speakingError().
 */
export const sendSpeaking = async (sentenceId, wav) => {
  const body = new FormData();
  body.append("audio", wav, "speech.wav");

  return (await api.post(`student/speaking/${sentenceId}`, body, { silent: true, timeout: 45000, headers: { "Content-Type": "multipart/form-data" } })).data.data;
};

/**
 * Browser mode (T104): the words the browser heard (its guesses, best first) → the same result as sendSpeaking().
 * Laravel compares them with the sentence and saves the score.
 */
export const sendHeard = async (sentenceId, transcripts) =>
  (await api.post(`student/speaking/${sentenceId}/heard`, { transcripts }, { silent: true })).data.data;

/** Why a recording was refused: not_heard | not_set_up | off | busy | daily_limit | invalid | mode_changed | network */
export const speakingError = (error) => {
  const response = error?.response;
  if (!response) return "network";
  if (response.data?.reason) return response.data.reason;
  if (response.status === 422) return "invalid";
  if (response.status === 429) return "busy";
  return "busy";
};
