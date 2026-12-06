<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectResult extends Model
{
    /** @use HasFactory<\Database\Factories\SubjectResultFactory> */
    use HasFactory;

    protected $fillable = [
        'student_id',
        'school_class_id',
        'subject_id',
        'academic_session_id',
        'term_id',
        'total_score',
        'obtainable',
        'grade',
        'grade_point',
        'remark',
        'subject_position',
        'is_offered',
    ];

    protected function casts(): array
    {
        return [
            'total_score' => 'decimal:2',
            'obtainable' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'subject_position' => 'integer',
            'is_offered' => 'boolean',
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

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }
}
