<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('poll_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')
                ->constrained('polls')
                ->cascadeOnDelete();
            $table->foreignId('short_link_id')
                ->nullable()
                ->constrained('short_links')
                ->nullOnDelete();
            $table->string('ip_address', 45)->index();
            $table->string('user_agent', 512);
            $table->timestamp('submitted_at')->index();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->boolean('is_suspicious')->default(false)->index();
            $table->boolean('is_excluded')->default(false)->index();
            $table->timestamps();

            $table->index(['poll_id', 'is_excluded', 'submitted_at']);
            $table->index(['short_link_id', 'is_excluded', 'submitted_at']);
            $table->index(['poll_id', 'is_suspicious', 'submitted_at']);
        });

        Schema::create('response_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_response_id')
                ->constrained('poll_responses')
                ->cascadeOnDelete();
            $table->foreignId('question_id')
                ->constrained('questions')
                ->cascadeOnDelete();
            $table->string('question_text_snapshot', 255);
            $table->unsignedTinyInteger('scale_value')->nullable();
            $table->string('text_value', 500)->nullable();
            $table->timestamps();

            $table->unique(['poll_response_id', 'question_id']);
            $table->index(['question_id', 'scale_value']);
        });

        Schema::create('response_answer_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_answer_id')
                ->constrained('response_answers')
                ->cascadeOnDelete();
            $table->foreignId('question_option_id')
                ->constrained('question_options')
                ->cascadeOnDelete();
            $table->string('option_text_snapshot', 128);

            $table->unique(['response_answer_id', 'question_option_id'], 'rao_answer_option_unique');
            $table->index('question_option_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_answer_options');
        Schema::dropIfExists('response_answers');
        Schema::dropIfExists('poll_responses');
    }
};
