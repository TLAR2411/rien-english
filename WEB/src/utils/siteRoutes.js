/*
 * Links of the public website, in one place — so a page that moves later
 * later changes here only.
 */

export const homeRoute = () => ({ path: "/" });

/** The lesson list, optionally filtered: lessonsRoute({ skill: "grammar", level: "A1" }) */
export const lessonsRoute = (query = {}) => ({ path: "/lessons", query });

/** Privacy policy page */
export const privacyRoute = () => ({ path: "/privacy" });

/** Typing Fight for visitors, no login (logged-in students are sent to their own game page) */
export const typingFightGuestRoute = () => ({ path: "/games/typing-fight" });

/** "About" page: who made the website */
export const aboutRoute = () => ({ path: "/about" });

/** One lesson's page: /lessons/present-simple */
export const lessonRoute = (slug) => ({ path: `/lessons/${slug}` });

/** A lesson's quiz (the Practice step of the student lesson page). Needs login. */
export const quizRoute = (slug) => ({ path: `/student/lessons/${slug}`, query: { step: "practice", part: "quiz" } });

export const loginRoute = (redirect = null) => ({
  name: "login",
  query: redirect ? { redirect } : {},
});

export const signUpRoute = (redirect = null) => ({
  name: "signup",
  query: redirect ? { redirect } : {},
});

/** "Forgot password?" page, with the email already filled in when known. */
export const forgotPasswordRoute = (email = null, redirect = null) => ({
  name: "forgot-password",
  query: { ...(email ? { email } : {}), ...(redirect ? { redirect } : {}) },
});

/** A page inside this app to go back to after login (never another website). */
export const safeRedirect = (value) =>
  typeof value === "string" && value.startsWith("/") && !value.startsWith("//") ? value : null;
