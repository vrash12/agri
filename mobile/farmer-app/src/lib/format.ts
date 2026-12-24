/** Pure display helpers. They only rearrange records already on screen; nothing is stored or sent. */

/** A time-of-day greeting from the device clock; names are shown exactly as recorded elsewhere. */
export function greeting(date: Date = new Date()): string {
  const hour = date.getHours();
  if (hour >= 5 && hour < 12) return 'Good morning';
  if (hour >= 12 && hour < 18) return 'Good afternoon';
  return 'Good evening';
}

// Latin letters including Ñ/ñ and accented forms used in Philippine names.
const letter = /[A-Za-zÀ-ÖØ-öø-ÿ]/;
const suffixes = new Set(['JR', 'JR.', 'SR', 'SR.', 'II', 'III', 'IV', 'V']);

/** Up to two initials (first and last name) for an avatar, or null when no name is recorded. */
export function initials(name: string): string | null {
  const recorded = name.split('·')[0].trim();
  if (!recorded || /^name not recorded$/i.test(recorded)) return null;
  const words = recorded.split(/\s+/).filter(word => letter.test(word) && !suffixes.has(word.toUpperCase()));
  if (!words.length) return null;
  const firstLetter = (word: string) => word.split('').find(character => letter.test(character)) ?? '';
  const result = firstLetter(words[0]) + (words.length > 1 ? firstLetter(words[words.length - 1]) : '');
  return result ? result.toUpperCase() : null;
}

/** Calendar year of a recorded `YYYY-MM-DD` or ISO date; null when absent or malformed. */
export function recordYear(value: string | null): number | null {
  const match = value ? /^(\d{4})-\d{2}-\d{2}/.exec(value) : null;
  return match ? Number(match[1]) : null;
}

export type YearGroup<T> = { key: string; label: string; rows: T[] };

/** Groups rows by year, keeping the server's order; rows without a year form their own group. */
export function groupByYear<T>(rows: T[], yearOf: (row: T) => number | null): YearGroup<T>[] {
  const groups = new Map<string, YearGroup<T>>();
  for (const row of rows) {
    const year = yearOf(row);
    const key = year === null ? 'none' : String(year);
    let group = groups.get(key);
    if (!group) {
      group = { key, label: year === null ? 'Year not recorded' : String(year), rows: [] };
      groups.set(key, group);
    }
    group.rows.push(row);
  }
  return [...groups.values()];
}

/** Keeps a figure and its unit on one line ("2.25 ha"); other text is unchanged. */
export function keepUnit(text: string): string {
  return text.replace(/^([\d.,]+) (\S+)$/, '$1 $2');
}

/** Sum of the known parcel areas and how many parcels had one; unknown areas are never counted as zero. */
export function areaSummary(areas: (number | null)[]): { total: number | null; known: number } {
  const known = areas.filter((value): value is number => value !== null && Number.isFinite(value));
  if (!known.length) return { total: null, known: 0 };
  return { total: Math.round(known.reduce((sum, value) => sum + value, 0) * 100) / 100, known: known.length };
}
