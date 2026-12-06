export function round2(value: number): number {
  return Math.round((value + Number.EPSILON) * 100) / 100;
}

export function componentTotalMax(
  components: Array<{ maxScore: number }>,
): number {
  return round2(components.reduce((sum, component) => sum + component.maxScore, 0));
}
