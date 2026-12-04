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

  // The first part cut around the word "hello", so the home page can show it as
  // a bubble. The Khmer «» marks are left out: the bubble already marks the word.
  //   hello("en") → { before: "From ", word: "hello", after: "" }
  //   hello("km") → { before: "ពី ", word: "Hello", after: "" }
  // null when the words are changed and "hello" is not in them any more.
  const hello = (language) => {
    const first = parts(language)[0];
    const match = first.match(/«?(hello)»?/i);
    if (!match) return null;

    return {
      before: first.slice(0, match.index),
      word: match[1],
      after: first.slice(match.index + match[0].length),
    };
  };

  return { parts, full, hello };
}
