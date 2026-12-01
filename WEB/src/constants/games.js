/*
 * Typing Fight game (T84): icons a game topic can have (Admin → Game topics).
 * value = tabler icon name, title = what it shows (for the select box).
 */
export const GAME_TOPIC_ICONS = [
  { value: "tabler-paw", title: "Animals" },
  { value: "tabler-apple", title: "Fruits" },
  { value: "tabler-bowl", title: "Food" },
  { value: "tabler-cup", title: "Drinks" },
  { value: "tabler-palette", title: "Colors" },
  { value: "tabler-users", title: "Family" },
  { value: "tabler-school", title: "School" },
  { value: "tabler-hand-stop", title: "Body" },
  { value: "tabler-briefcase", title: "Jobs" },
  { value: "tabler-map-pin", title: "Places" },
  { value: "tabler-cloud-rain", title: "Weather" },
  { value: "tabler-shirt", title: "Clothes" },
  { value: "tabler-home", title: "House" },
  { value: "tabler-car", title: "Transport" },
  { value: "tabler-ball-football", title: "Sports" },
  { value: "tabler-clock", title: "Time" },
  { value: "tabler-calendar", title: "Days and months" },
  { value: "tabler-mood-smile", title: "Feelings" },
  { value: "tabler-plant", title: "Nature" },
  { value: "tabler-number", title: "Numbers" },
  { value: "tabler-run", title: "Actions" },
  { value: "tabler-category", title: "Other" },
];

/**
 * Words typed in the topic form: one per line, "apple = ផ្លែប៉ោម" (an English meaning may follow:
 * "apple = ផ្លែប៉ោម = a round fruit"). Returns { words, errors } — errors are the line numbers
 * that have no "=" or no word / meaning.
 */
export function parseTopicWords(text) {
  const words = [];
  const errors = [];
  String(text ?? "")
    .split("\n")
    .forEach((line, i) => {
      if (!line.trim()) return;
      const [word, meaningKm, meaningEn] = line.split("=").map((part) => part.trim());
      if (!word || !meaningKm) errors.push(i + 1);
      else words.push({ word: word.toLowerCase(), meaning_km: meaningKm, meaning_en: meaningEn || null });
    });
  return { words, errors };
}

/** The topic's words back as text lines, for editing. */
export const topicWordsToText = (words = []) =>
  words.map((w) => [w.word, w.meaning_km, w.meaning_en].filter(Boolean).join(" = ")).join("\n");

/*
 * Paragraphs of a topic (T86, Paragraph mode), typed in the topic form: an empty line between
 * paragraphs (line breaks inside one paragraph become spaces). The server checks them again.
 */
export const PARAGRAPH_RULES = {
  max: 20,
  lettersMin: 40,
  lettersMax: 400,
  // English letters, spaces and . , ! ? ' " : ; - (no numbers: write "ten", not "10").
  // Curly quotes are allowed: the game makes them plain (students type ' and ")
  pattern: /^[A-Za-z\s.,!?'‘’"“”:;-]+$/,
};

/** The paragraphs typed in the form → ["My family has a dog. …", …]. */
export const parseParagraphs = (text) =>
  String(text ?? "")
    .split(/\n\s*\n/)
    .map((p) => p.replace(/\s+/g, " ").trim())
    .filter(Boolean);

/** The topic's paragraphs back as text, for editing. */
export const paragraphsToText = (paragraphs = []) => paragraphs.join("\n\n");
