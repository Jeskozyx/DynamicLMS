<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('source', 24)->default('local')->index();
            $table->string('external_id', 100)->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->string('type', 24)->default('mcq')->index();
            $table->string('difficulty', 16)->default('medium')->index();
            $table->text('passage_text')->nullable();
            $table->text('stem');
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('time_limit_seconds')->default(90);
            $table->text('key_concept')->nullable();
            $table->text('solution_steps')->nullable();
            $table->text('quick_trick')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['source', 'external_id']);
        });

        Schema::create('question_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('label', 8);
            $table->text('content');
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('question_skill', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();

            $table->unique(['question_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_skill');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
    }
};
