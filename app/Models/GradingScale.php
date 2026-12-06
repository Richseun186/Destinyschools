<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradingScale extends Model
{
    /** @use HasFactory<\Database\Factories\GradingScaleFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'min_score',
        'max_score',
        'grade',
        'remark',
        'grade_point',
    ];

    protected function casts(): array
    {
        return [
            'min_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'grade_point' => 'decimal:2',
        ];
    }

    /**
     * Find the grading scale row matching a given score, or null when none applies.
     */
    public static function forScore(float $score): ?self
    {
        return static::query()
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->orderByDesc('min_score')
            ->first();
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('min_score');
    }
}
