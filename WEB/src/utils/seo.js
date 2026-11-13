/**
 * Page details for Google and for link previews (Telegram, Facebook) — T41.
 * The router sets them for every page (router/guards.js); a lesson page then
 * sets its own title and summary (composables/useLessonReader.js).
 *
 * Google may list a page only when VITE_ALLOW_INDEXING=true (the real website)
 * and the page is public. Admin, student, login pages are always "noindex".
 */
const SITE_NAME = import.meta.env.VITE_APP_TITLE || "Rien English";
const SITE_URL = (import.meta.env.VITE_BASE_URL || window.location.origin).replace(/\/+$/, "");
const ALLOW_INDEXING = import.meta.env.VITE_ALLOW_INDEXING === "true";

export const DEFAULT_DESCRIPTION = "Learn English, step by step. Free lessons for Cambodian students.";

/** Finds the <meta>/<link> tag in <head>, or makes it. */
const headTag = (selector, create) => {
  let tag = document.head.querySelector(selector);
  if (!tag) {
    tag = create();
    document.head.appendChild(tag);
  }
  return tag;
};

const setMeta = (attribute, name, content) => {
  const tag = headTag(`meta[${attribute}="${name}"]`, () => {
    const meta = document.createElement("meta");
    meta.setAttribute(attribute, name);
    return meta;
  });
  tag.setAttribute("content", content);
};

/** "To be: am, is, are" → "To be: am, is, are — Rien English" (no title → the site name). */
export const pageTitle = (title) => (title ? `${title} — ${SITE_NAME}` : SITE_NAME);

/**
 * Sets the tab title, description, link (canonical) and preview tags.
 * `indexable`: may Google list this page? (still needs VITE_ALLOW_INDEXING=true)
 * Leave a value out to keep what is there (e.g. a lesson keeps the router's robots).
 */
export function setPageMeta({ title, description, path, image, indexable } = {}) {
  if (title !== undefined) {
    document.title = title;
    setMeta("property", "og:title", title);
  }
  if (description !== undefined) {
    const text = (description || DEFAULT_DESCRIPTION).replace(/\s+/g, " ").trim().slice(0, 160);
    setMeta("name", "description", text);
    setMeta("property", "og:description", text);
  }
  if (path !== undefined) {
    const url = `${SITE_URL}${path}`;
    headTag('link[rel="canonical"]', () => Object.assign(document.createElement("link"), { rel: "canonical" })).href = url;
    setMeta("property", "og:url", url);
  }
  if (image) setMeta("property", "og:image", image.startsWith("http") ? image : `${SITE_URL}${image}`);
  if (indexable !== undefined) {
    setMeta("name", "robots", ALLOW_INDEXING && indexable ? "index, follow" : "noindex, nofollow");
  }
}
