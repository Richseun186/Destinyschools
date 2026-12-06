<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TermResult extends Model
{
    /** @use HasFactory<\Database\Factories\TermResultFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'student_id',
        'school_class_id',
        'academic_session_id',
        'term_id',
        'subjects_offered',
        'total_score',
        'total_obtainable',
        'average',
        'grade',
        'grade_point',
        'class_position',
        'class_size',
        'teacher_comment',
        'principal_comment',
        'status',
        'published_by',
        'published_at',
        'unlocked_at',
    ];

    protected function casts(): array
    {
        return [
            'total_score' => 'decimal:2',
            'total_obtainable' => 'decimal:2',
            'average' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'class_position' => 'integer',
            'class_size' => 'integer',
            'subjects_offered' => 'integer',
            'published_at' => 'datetime',
            'unlocked_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }
}
