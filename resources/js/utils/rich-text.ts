/**
 * Turns a plain-text description into simple HTML so lists read as lists.
 *
 * Pasted itinerary text often arrives on one line, e.g.
 *   "…Zanabazar. Activities: • Drive through … • Guided visit … Accommodation: Ger camp Meals: Lunch | Dinner"
 * which becomes a paragraph, an "Activities" heading, a bulleted list and
 * separate Accommodation / Meals lines. Text that is already HTML (saved
 * from the rich editor) is returned unchanged.
 */
const esc = (s: string) =>
  s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");

// "Accommodation: …", "Meals: …", "Driving: …" lines glued onto the text


function paragraph(text: string): string {
  return text
    // "Driving: 300 km | 5-6 hours Continue to …" → its own line
    .replace(/((?:Driving|Distance)\s*:[^.\n]*?\b(?:hours?|hrs?|km))\s+(?=[A-Z])/g, "$1\n")
    .split(/\n|(?=\s(?:Accommodation|Meals|Driving|Distance|Overnight)\s*:)/)
    .map((t) => t.trim())
    .filter(Boolean)
    .map((t) => `<p>${esc(t)}</p>`)
    .join("");
}

// the short phrase right before the first bullet ("Activities:",
// "Cultural & Historical Highlights") becomes a small heading
function splitHeading(text: string): [string, string] {
  const m = text.match(/^(.*?[.!?"”)]\s+|)([A-Z][^.!?•]{1,48}?):?\s*$/s);
  if (m && m[2] && m[2].split(/\s+/).length <= 6) return [m[1]!.trim(), m[2].trim()];
  return [text.trim(), ""];
}

function block(text: string): string {
  const parts = text.split(/\s*[•●▪]\s*|\n\s*[-*]\s+/);
  if (parts.length < 2) return paragraph(text);

  let html = "";
  const [intro, heading] = splitHeading(parts[0]!);
  if (intro) html += paragraph(intro);
  if (heading) html += `<h4>${esc(heading)}</h4>`;

  const items: string[] = [];
  let tail = "";
  parts.slice(1).forEach((raw, i, all) => {
    let item = raw.trim();
    if (i === all.length - 1) {
      // the last item usually carries the trailing Accommodation/Meals text
      const cut = item.search(/\s(?:Accommodation|Meals|Overnight)\s*:/);
      if (cut > 0) {
        tail = item.slice(cut);
        item = item.slice(0, cut);
      }
    }
    if (item) items.push(`<li>${esc(item.trim())}</li>`);
  });
  html += `<ul>${items.join("")}</ul>`;
  if (tail) html += paragraph(tail);
  return html;
}

export function isHtml(value: string | null | undefined): boolean {
  return /<(p|ul|ol|li|h[1-6]|br|strong|em)\b[^>]*>/i.test(String(value ?? ""));
}

export function textToHtml(value: string | null | undefined): string {
  const text = String(value ?? "").trim();
  if (!text) return "";
  if (isHtml(text)) return text;
  return text
    .split(/\n{2,}/)
    .map((b) => (/^\s*[-*]\s+/m.test(b) || /[•●▪]/.test(b) ? block(b) : paragraph(b).replace(/\n/g, "<br>")))
    .join("");
}
