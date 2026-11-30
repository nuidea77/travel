import DOMPurify from "dompurify";

/** Clean admin-authored HTML before it is rendered with v-html. */
export function safeHtml(html: string | null | undefined): string {
  return DOMPurify.sanitize(String(html ?? ""), {
    ALLOWED_TAGS: ["p", "br", "hr", "h2", "h3", "h4", "strong", "b", "em", "i", "s", "u", "ul", "ol", "li", "blockquote", "code", "pre", "a"],
    ALLOWED_ATTR: ["href", "title", "rel"],
  });
}

/** Only http(s), mailto, tel and site-relative links reach an href/src. */
export function safeUrl(url: string | null | undefined, fallback = "#"): string {
  const u = String(url ?? "").trim();
  if (!u) return fallback;
  if (u.startsWith("#") || (u.startsWith("/") && !u.startsWith("//"))) return u;
  return /^(https?:\/\/|mailto:|tel:)/i.test(u) ? u : fallback;
}
