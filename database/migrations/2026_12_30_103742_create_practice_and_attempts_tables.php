<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mode', 24)->index();
            $table->string('current_level', 16)->default('medium');
            $table->string('status', 24)->default('in_progress')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('question_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id')->constrained('practice_sessions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('difficulty_at_attempt', 16);
            $table->json('selected_answer_json')->nullable();
            $table->boolean('is_correct');
            $table->boolean('is_timeout')->default(false);
            $table->unsignedSmallInteger('duration_seconds')->default(0);
            $table->timestamp('answered_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['student_id', 'answered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_attempts');
        Schema::dropIfExists('practice_sessions');
    }
};
