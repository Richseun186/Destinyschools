<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_score', 8, 2)->default(0);
            $table->decimal('obtainable', 8, 2)->default(0);
            $table->string('grade', 5)->nullable();
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->string('remark')->nullable();
            $table->unsignedInteger('subject_position')->nullable();
            $table->boolean('is_offered')->default(true);
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'term_id'], 'subject_results_unique');
            $table->index(
                ['academic_session_id', 'term_id', 'subject_id', 'subject_position'],
                'subject_results_position_index'
            );
            $table->index(
                ['academic_session_id', 'term_id', 'school_class_id', 'subject_id'],
                'subject_results_ranking_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_results');
    }
};
