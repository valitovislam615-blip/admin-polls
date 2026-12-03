<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')
                ->constrained('polls')
                ->cascadeOnDelete();
            $table->enum('type', ['single', 'multiple', 'scale', 'text']);
            $table->string('text', 255);
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('sort_order');
            $table->unsignedTinyInteger('min_choices')->nullable();
            $table->unsignedTinyInteger('max_choices')->nullable();
            $table->unsignedTinyInteger('scale_max')->nullable();
            $table->foreignId('condition_question_id')
                ->nullable()
                ->constrained('questions')
                ->nullOnDelete();
            $table->unsignedBigInteger('condition_option_id')->nullable();
            $table->timestamps();

            $table->index(['poll_id', 'sort_order']);
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')
                ->constrained('questions')
                ->cascadeOnDelete();
            $table->string('text', 128);
            $table->string('normalized_text', 128);
            $table->unsignedInteger('sort_order');
            $table->timestamps();

            $table->unique(['question_id', 'normalized_text']);
            $table->index(['question_id', 'sort_order']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->foreign('condition_option_id')
                ->references('id')
                ->on('question_options')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropForeign(['condition_option_id']);
        });
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
    }
};
