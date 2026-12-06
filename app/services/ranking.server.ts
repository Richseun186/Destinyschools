/**
 * Competition-style ranking where ties share a position (1, 2, 2, 4).
 * Port of App\Services\RankingService.
 *
 * @param values map of [key => score]
 * @returns map of [key => position]
 */
export function rank(
  values: Record<string, number>,
  descending = true,
): Record<string, number> {
  const entries = Object.entries(values);
  if (entries.length === 0) return {};

  entries.sort((a, b) => (descending ? b[1] - a[1] : a[1] - b[1]));

  const positions: Record<string, number> = {};
  let previous: number | null = null;
  let currentRank = 0;
  let index = 0;

  for (const [key, value] of entries) {
    index += 1;
    if (previous === null || Math.abs(value - previous) > 0.0001) {
      currentRank = index;
    }
    positions[key] = currentRank;
    previous = value;
  }

  return positions;
}
