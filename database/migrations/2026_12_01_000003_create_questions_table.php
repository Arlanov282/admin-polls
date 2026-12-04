<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            // CASCADE: вопрос не существует без опроса (опросы удаляются мягко, так что на практике
            // каскад сработает только при физическом удалении черновика из БД)
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['single', 'multiple', 'scale', 'text']);
            $table->string('text');
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('position');
            $table->unsignedTinyInteger('min_choices')->nullable(); // multiple
            $table->unsignedTinyInteger('max_choices')->nullable(); // multiple
            $table->unsignedTinyInteger('scale_max')->nullable();   // scale: 5 или 10
            $table->timestamps();

            $table->index(['poll_id', 'position']);
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('text', 128);
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->index(['question_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
    }
};
