import { prisma } from "~/db.server";
import { round2 } from "./utils";

type Scale = Awaited<ReturnType<typeof fetchScales>>[number];

async function fetchScales() {
  return prisma.gradingScale.findMany({ orderBy: { minScore: "desc" } });
}

/**
 * Resolves a percentage to a grading scale row.
 * Mirrors App\Services\GradingService: scales are loaded once per instance.
 */
export class GradingService {
  private scales: Scale[] | null = null;

  async all(): Promise<Scale[]> {
    if (this.scales === null) {
      this.scales = await fetchScales();
    }
    return this.scales;
  }

  async resolve(percentage: number): Promise<Scale | null> {
    const value = round2(percentage);
    const scales = await this.all();
    return scales.find((scale) => value >= scale.minScore && value <= scale.maxScore) ?? null;
  }

  async grade(percentage: number): Promise<string | null> {
    return (await this.resolve(percentage))?.grade ?? null;
  }

  async gradePoint(percentage: number): Promise<number | null> {
    return (await this.resolve(percentage))?.gradePoint ?? null;
  }

  async remark(percentage: number): Promise<string | null> {
    return (await this.resolve(percentage))?.remark ?? null;
  }
}

export function defaultGradingService(): GradingService {
  return new GradingService();
}
