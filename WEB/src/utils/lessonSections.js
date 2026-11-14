/*
 * The lesson text as sections (lesson builder, T58): every <h2> starts a section.
 * splitSections() and joinSections() go back and forth without losing anything:
 * text before the first heading becomes a section without a heading, and the
 * sections keep their order. The API still saves one HTML text per language.
 */

const escapeText = (text) => text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");

let nextKey = 0;
/** A section: { key (for the list only), heading, body (HTML) } */
export const makeSection = (heading = "", body = "") => ({ key: `section-${++nextKey}`, heading, body });

/** "<h2>Form</h2><p>…</p><h2>…" → [{ heading: "Form", body: "<p>…</p>" }, …] */
export const splitSections = (html) => {
  const doc = new DOMParser().parseFromString(html ?? "", "text/html");
  const sections = [];
  let current = null;

  doc.body.childNodes.forEach((node) => {
    if (node.nodeName === "H2") {
      current = makeSection(node.textContent.trim());
      sections.push(current);
      return;
    }
    const piece = node.nodeType === Node.ELEMENT_NODE ? node.outerHTML : escapeText(node.textContent ?? "");
    if (!piece.trim()) return;
    if (!current) {
      current = makeSection("");
      sections.push(current);
    }
    current.body += piece;
  });

  return sections;
};

const isEmpty = (html) => !String(html ?? "").replace(/<[^>]+>/g, "").trim() && !/<(?:img|table|audio|video)/i.test(html ?? "");

/** The sections back to one HTML text. Sections with no heading and no text are left out. */
export const joinSections = (sections) =>
  sections
    .filter((section) => section.heading.trim() || !isEmpty(section.body))
    .map((section) => (section.heading.trim() ? `<h2>${escapeText(section.heading.trim())}</h2>` : "") + (isEmpty(section.body) ? "" : section.body))
    .join("");

/** Headings of a text, lower case (to see which template sections are already there). */
export const sectionHeadings = (sections) => sections.map((section) => section.heading.trim().toLowerCase()).filter(Boolean);
