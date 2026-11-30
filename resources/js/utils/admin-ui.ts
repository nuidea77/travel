// Shared visual helpers for the admin panel.

const STATUS_PILLS: Record<string, string> = {
  new: "bg-sky-50 text-sky-700 ring-sky-200",
  contacted: "bg-amber-50 text-amber-700 ring-amber-200",
  confirmed: "bg-emerald-50 text-emerald-700 ring-emerald-200",
  cancelled: "bg-rose-50 text-rose-700 ring-rose-200",
  open: "bg-sky-50 text-sky-700 ring-sky-200",
  guaranteed: "bg-emerald-50 text-emerald-700 ring-emerald-200",
  full: "bg-slate-100 text-slate-600 ring-slate-200",
  published: "bg-emerald-50 text-emerald-700 ring-emerald-200",
  draft: "bg-slate-100 text-slate-600 ring-slate-200",
};

export function statusPill(status: string | null | undefined): string {
  return STATUS_PILLS[String(status ?? "").toLowerCase()] ?? "bg-slate-100 text-slate-600 ring-slate-200";
}

const AVATAR_TINTS = [
  "bg-sky-100 text-sky-700",
  "bg-violet-100 text-violet-700",
  "bg-emerald-100 text-emerald-700",
  "bg-amber-100 text-amber-700",
  "bg-rose-100 text-rose-700",
  "bg-indigo-100 text-indigo-700",
];

export function initials(name: string | null | undefined): string {
  return (
    String(name ?? "?")
      .split(/\s+/)
      .filter(Boolean)
      .slice(0, 2)
      .map((w) => w[0]!.toUpperCase())
      .join("") || "?"
  );
}

export function avatarTint(name: string | null | undefined): string {
  const s = String(name ?? "");
  let h = 0;
  for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) | 0;
  return AVATAR_TINTS[Math.abs(h) % AVATAR_TINTS.length]!;
}
