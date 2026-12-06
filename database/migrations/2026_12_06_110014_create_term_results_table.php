<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('term_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('subjects_offered')->default(0);
            $table->decimal('total_score', 10, 2)->default(0);
            $table->decimal('total_obtainable', 10, 2)->default(0);
            $table->decimal('average', 6, 2)->default(0);
            $table->string('grade', 5)->nullable();
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->unsignedInteger('class_position')->nullable();
            $table->unsignedInteger('class_size')->nullable();
            $table->text('teacher_comment')->nullable();
            $table->text('principal_comment')->nullable();
            $table->enum('status', ['draft', 'submitted', 'approved', 'published'])->default('draft');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('unlocked_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_session_id', 'term_id'], 'term_results_unique');
            $table->index(
                ['academic_session_id', 'term_id', 'school_class_id', 'class_position'],
                'term_results_position_index'
            );
            $table->index(['academic_session_id', 'term_id', 'status'], 'term_results_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('term_results');
    }
};
