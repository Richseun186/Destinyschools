<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentComponent extends Model
{
    /** @use HasFactory<\Database\Factories\AssessmentComponentFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'max_score',
        'sort_order',
        'is_exam',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'sort_order' => 'integer',
            'is_exam' => 'boolean',
        ];
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
