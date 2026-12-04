/**
 * The site name and the short description for Google and link previews
 * (PLAN.md Appendix C — Brand). Both come from WEB/.env, so a new name is one
 * change there. The tagline is translated: $t("From hello to fluent.").
 */
export const APP_NAME = import.meta.env.VITE_APP_NAME || "Ollo";

export const APP_DESCRIPTION =
  import.meta.env.VITE_APP_DESCRIPTION || "From hello to fluent. Free English lessons for Cambodian students.";
