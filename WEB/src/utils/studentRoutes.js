/*
 * Links inside the student system (side-menu layout), in one place.
 * Students stay in their own system: these pages never open the public website.
 */

/** The lesson list, optionally filtered: studentLessonsRoute({ skill: "grammar", level: "A1" }) */
export const studentLessonsRoute = (query = {}) => ({ name: "student-lessons", query });

/** One lesson to read: /student/lessons/present-simple */
export const studentLessonRoute = (slug) => ({ name: "student-lessons-slug", params: { slug } });

export const studentDashboardRoute = () => ({ name: "student-dashboard" });

/** Take a lesson's quiz: the lesson's Practice step (/student/lessons/present-simple?step=practice&part=quiz) */
export const studentQuizRoute = (slug) => ({
  name: "student-lessons-slug",
  params: { slug },
  query: { step: "practice", part: "quiz" },
});

/** One quiz result (also old ones): /student/quiz-results/12 */
export const quizResultRoute = (id) => ({ name: "student-quiz-results-id", params: { id } });

export const myQuizzesRoute = () => ({ name: "student-my-quizzes" });

export const myProgressRoute = () => ({ name: "student-my-progress" });

/** One certificate to show / print: /student/certificates/OLLO-A1-7KQ2MX */
export const certificateRoute = (code) => ({ name: "student-certificates-code", params: { code } });

/** The Practice tab (T91): review words, mistakes, my words, Typing Fight. */
export const practiceRoute = () => ({ name: "student-practice" });

/** Speaking practice (T97): hear a sentence, say it, see each word in color */
export const speakingRoute = () => ({ name: "student-speaking" });

/** Practice my mistakes: a short round of the quiz questions I got wrong */
export const mistakesRoute = () => ({ name: "student-mistakes" });

/** My words: the words I saved with ⭐ in lessons */
export const myWordsRoute = () => ({ name: "student-my-words" });

/** Daily word review: my saved words that are due today, as flashcards */
export const wordReviewRoute = () => ({ name: "student-word-review" });

/** "Me": my account, level, language and log out */
export const meRoute = () => ({ name: "student-me" });

/** Placement test: find the starting level (new students go here after sign-up) */
export const placementRoute = () => ({ name: "student-placement" });

/** Typing Fight game: type English words to win a cartoon boxing match */
export const typingFightRoute = () => ({ name: "student-games-typing-fight" });

/** My Writing: every writing with the teacher's feedback */
export const myWritingRoute = () => ({ name: "student-my-writing" });

/** One of my writings: /student/my-writing/12 */
export const writingRoute = (id) => ({ name: "student-my-writing-id", params: { id } });
