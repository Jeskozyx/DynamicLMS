<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('instructions');
            $table->timestamp('due_at')->nullable();
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->json('rubric_json')->nullable();
            $table->timestamps();
        });

        Schema::create('assignment_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('file_path')->nullable();
            $table->text('answer_text')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('status', 24)->default('not_submitted')->index();
            $table->unsignedSmallInteger('score')->nullable();
            $table->text('tutor_feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'student_id']);
        });

        Schema::create('student_skill_masteries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 5, 2)->default(0);
            $table->string('status', 24)->default('needs_attention')->index();
            $table->unsignedInteger('total_attempts')->default(0);
            $table->timestamp('last_assessed_at')->nullable();
            $table->json('calculation_meta_json')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'skill_id']);
        });

        Schema::create('remedial_recommendations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trigger_session_id')->nullable()->constrained('practice_sessions')->nullOnDelete();
            $table->text('reason_text');
            $table->foreignId('recommended_material_id')->nullable()->constrained('learning_materials')->nullOnDelete();
            $table->string('status', 24)->default('pending')->index();
            $table->foreignId('tutor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('tutor_note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remedial_recommendations');
        Schema::dropIfExists('student_skill_masteries');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
    }
};
