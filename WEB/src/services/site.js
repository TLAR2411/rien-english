import { api } from "@/utils/api";

/*
 * Public website API (no login): API/routes/modules/learning-site.route.php
 * Returns the `data` part of the reply.
 */

// Home and lesson list: no error pop-up, the page shows its own
// "couldn't load" message with a Try again button.
export const getSiteHome = async () => (await api.get("site/home", { silent: true })).data.data;

export const getSiteLevels = async () => (await api.get("site/levels", { silent: true })).data.data;

/** Lessons page: { data, meta } — params: skill, level (code), search, page */
export const getSiteLessons = async (params) => (await api.get("site/lessons", { params, silent: true })).data.data;

/** One lesson to read (no quiz questions). A missing or draft lesson → 404, no error pop-up. */
export const getSiteLesson = async (slug) => (await api.get(`site/lessons/${encodeURIComponent(slug)}`, { silent: true })).data.data;

/** "Report a mistake" (visitors too): { lesson_id } or { question_id }, reason, message. No pop-up: the form shows its own thank-you. */
export const sendMistakeReport = async (payload) => (await api.post("site/reports", payload, { silent: true })).data;

/* Students only: API/routes/modules/learning-student.route.php */

/** "Finish lesson" (a lesson with nothing to practise) → { completed_at, is_new, streak, new_badge, new_certificates } */
export const completeLesson = async (lessonId) => (await api.post(`student/lessons/${lessonId}/complete`)).data.data;

/** The lesson to do after this one ("Next lesson" on the Done step) → { next_lesson } (null when all are done) */
export const getNextLesson = async (slug) =>
  (await api.get(`student/lessons/${encodeURIComponent(slug)}/next`, { silent: true })).data.data;

/** Placement test → { questions (no answers), result (last one, or null) } */
export const getPlacementTest = async () => (await api.get("student/placement", { silent: true })).data.data;

/** Send the placement answers → result { level (suggested, saved as my level), score, total, levels } */
export const submitPlacementTest = async (payload) => (await api.post("student/placement", payload)).data.data;

/** My achievements → { streak, lessons_done, badges, levels: [{ level, done, total, certificate }] } */
export const getAchievements = async () => (await api.get("student/achievements")).data.data;

/** One of my certificates, by its code → { code, issued_at, level, student } */
export const getCertificate = async (code) =>
  (await api.get(`student/certificates/${encodeURIComponent(code)}`, { silent: true })).data.data;

/** Student dashboard → { next_lesson, stats, streak, recent } */
export const getStudentDashboard = async () => (await api.get("student/dashboard")).data.data;

/** The Learn tab: a level's lessons as a path → { levels, level, lessons (state: done | current | todo), done, total } */
export const getLearningPath = async (level = null) =>
  (await api.get("student/path", { params: level ? { level } : {} })).data.data;

/** Search in the Learn tab (T92): { search, skill? } → { lessons (every level, with completed_at, best_percent), more } */
export const searchLessons = async (params) => (await api.get("student/lessons/search", { params, silent: true })).data.data;

/** Finished lessons grouped by course → [{ course, level, lessons }] */
export const getMyLessons = async () => (await api.get("student/my-lessons")).data.data;

/** A lesson's quiz to take, by the lesson slug: questions without answers. Missing → 404, no pop-up. */
export const getStudentQuiz = async (slug) =>
  (await api.get(`student/lessons/${encodeURIComponent(slug)}/quiz`, { silent: true })).data.data;

/** Send the answers ({ answers: [{ question_id, answer }], started_at }) → the graded result */
export const submitQuiz = async (quizId, payload) => (await api.post(`student/quizzes/${quizId}/submit`, payload)).data.data;

/** Check one answer now ({ question_id, answer }) → that question with its result (T89; the first check is kept) */
export const checkQuizAnswer = async (quizId, payload) =>
  (await api.post(`student/quizzes/${quizId}/check`, payload)).data.data;

/** The Practice tab (T91) → { words_due, words_saved, mistakes, typing_fight } (typing_fight null = game off) */
export const getPractice = async () => (await api.get("student/practice")).data.data;

/** Practice my mistakes → { count, questions } (the next round, no answers; each question has its lesson) */
export const getMistakes = async () => (await api.get("student/mistakes")).data.data;

/** Check a round ({ answers: [{ question_id, answer }] }) → { score, total, left, questions } with the correct answers */
export const checkMistakes = async (payload) => (await api.post("student/mistakes", payload)).data.data;

/** My words: every saved word, newest first ({ id = lesson word id, word, meanings, example, audio_url, lesson }) */
export const getSavedWords = async () => (await api.get("student/words")).data.data;

/** Only the lesson word ids of my saved words (⭐ on in lessons). No pop-up when it fails. */
export const getSavedWordIds = async () => (await api.get("student/words/ids", { silent: true })).data.data;

/** Save a lesson word to My words (saving twice is fine) */
export const saveWord = async (lessonWordId) => (await api.post("student/words", { lesson_word_id: lessonWordId })).data.data;

/** Remove a word from My words */
export const removeWord = async (lessonWordId) => (await api.delete(`student/words/${lessonWordId}`)).data.data;

/** Daily word review → { due_count, next_due_at, words } (today's words, the longest-waiting first) */
export const getWordReview = async () => (await api.get("student/words/review")).data.data;

/** "I knew it" (true) / "I forgot" (false) for one saved word → { word, due_count } */
export const answerWordReview = async (lessonWordId, knew) =>
  (await api.post(`student/words/${lessonWordId}/review`, { knew })).data.data;

/** Connect Telegram (Me) → { enabled, connected, connected_at, bot_username }. No pop-up when it fails. */
export const getTelegramStatus = async () => (await api.get("student/telegram", { silent: true })).data.data;

/** A one-time link to the bot → { url, expires_at }: pressing Start there connects this account */
export const createTelegramLink = async () => (await api.post("student/telegram/link", null, { silent: true })).data.data;

/** Disconnect Telegram → the new status */
export const disconnectTelegram = async () => (await api.delete("student/telegram")).data.data;

/** Daily reminder on Telegram on / off for me → the new status */
export const setTelegramReminders = async (on) => (await api.put("student/telegram/reminders", { reminders: on })).data.data;

/** My Progress → { skills, levels, quizzes } */
export const getMyProgress = async () => (await api.get("student/progress")).data.data;

/** My Quizzes: { data, meta } — params: page */
export const getQuizAttempts = async (params) => (await api.get("student/quiz-attempts", { params })).data.data;

/** One quiz result with the correct answers. Not mine / missing → 404, no pop-up. */
export const getQuizResult = async (id) => (await api.get(`student/quiz-attempts/${id}`, { silent: true })).data.data;

/** My writings for a writing lesson (newest first) + the sample answer once I sent one. Missing → 404, no pop-up. */
export const getMyWriting = async (slug) =>
  (await api.get(`student/lessons/${encodeURIComponent(slug)}/writing`, { silent: true })).data.data;

/** Send a writing → { submission, sample_answer }. Errors (word target, already waiting) come back to the page. */
export const submitWriting = async (slug, text) =>
  (await api.post(`student/lessons/${encodeURIComponent(slug)}/writing`, { text }, { silent: true })).data.data;

/** My Writing: { data, meta } — params: page */
export const getMyWritings = async (params) => (await api.get("student/writings", { params })).data.data;

/** One of my writings + the lesson's task and sample answer. Not mine / missing → 404, no pop-up. */
export const getMyWritingOne = async (id) => (await api.get(`student/writings/${id}`, { silent: true })).data.data;

/** A new matching game of a vocabulary lesson → { words, meanings (token, text, text_en), best_percent }. No game → 404, no pop-up. */
export const getWordMatch = async (slug) =>
  (await api.get(`student/lessons/${encodeURIComponent(slug)}/matching`, { silent: true })).data.data;

/** Check the pairs ([{ word_id, token }]) → { score, total, percent, best_percent, pairs } */
export const checkWordMatch = async (slug, pairs) =>
  (await api.post(`student/lessons/${encodeURIComponent(slug)}/matching`, { pairs }, { silent: true })).data.data;
