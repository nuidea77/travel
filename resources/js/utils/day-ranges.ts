/**
 * Compact day list for a map pin: [3,4,5,6] → "3–6", [13,16] → "13·16",
 * [3,4,5,6,9] → "3–6·9".
 */
export function formatDays(days: number[]): string {
  const sorted = [...new Set(days)].sort((a, b) => a - b);
  const parts: string[] = [];
  let start = sorted[0];
  let prev = sorted[0];
  for (let i = 1; i <= sorted.length; i++) {
    const d = sorted[i];
    if (d !== undefined && prev !== undefined && d === prev + 1) {
      prev = d;
      continue;
    }
    if (start !== undefined && prev !== undefined) {
      parts.push(start === prev ? `${start}` : `${start}–${prev}`);
    }
    start = d;
    prev = d;
  }
  return parts.join("·");
}
