<?php

namespace App\Services;

use App\Models\GradingScale;
use Illuminate\Support\Collection;

class GradingService
{
    /** @var Collection<int, GradingScale>|null */
    protected ?Collection $scales = null;

    /**
     * @return Collection<int, GradingScale>
     */
    public function scales(): Collection
    {
        return $this->scales ??= GradingScale::query()->ordered()->get();
    }

    public function resolve(float $percentage): ?GradingScale
    {
        $percentage = round($percentage, 2);

        return $this->scales()->first(
            fn (GradingScale $scale) => $percentage >= (float) $scale->min_score
                && $percentage <= (float) $scale->max_score
        );
    }

    public function grade(float $percentage): ?string
    {
        return $this->resolve($percentage)?->grade;
    }

    public function remark(float $percentage): ?string
    {
        return $this->resolve($percentage)?->remark;
    }

    public function gradePoint(float $percentage): ?float
    {
        $scale = $this->resolve($percentage);

        return $scale?->grade_point !== null ? (float) $scale->grade_point : null;
    }

    public function flush(): void
    {
        $this->scales = null;
    }
}
