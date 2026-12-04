/**
 * The tagline "From hello to fluent." (PLAN.md Appendix C — Brand).
 * It is kept in two parts ("From hello" + "to fluent." in en.json / km.json)
 * so the home page can put the second part on its own line with the orange
 * line under it. Change the words there, in one place per language.
 *
 *   parts("km") → ["ពី «Hello»", "រហូតដល់និយាយអង់គ្លេសស្ទាត់"]
 *   full()      → the whole tagline in the site language
 */
export function useTagline() {
  const { t } = useI18n({ useScope: "global" });

  // No language given: the site language
  const parts = (language) => [t("From hello", {}, { locale: language }), t("to fluent.", {}, { locale: language })];
  const full = (language) => parts(language).join(" ");

  return { parts, full };
}
