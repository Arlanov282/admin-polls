<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // одно прохождение опроса
        Schema::create('responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->restrictOnDelete();
            $table->foreignId('short_link_id')->constrained()->restrictOnDelete();
            $table->string('ip', 45);
            $table->string('user_agent', 512)->nullable();
            $table->dateTime('started_at');   // UTC, когда сервер выдал форму
            $table->dateTime('submitted_at'); // UTC
            $table->unsignedInteger('duration_seconds');
            $table->boolean('is_suspicious')->default(false);
            $table->boolean('is_excluded')->default(false);
            $table->timestamps();

            $table->index(['poll_id', 'submitted_at']);
            $table->index(['poll_id', 'is_excluded']);
            $table->index('is_suspicious');
        });

        // ответ на вопрос; для multiple — по строке на каждый выбранный вариант
        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->string('question_text');               // текст вопроса на момент прохождения
            $table->foreignId('option_id')->nullable()->constrained('question_options')->restrictOnDelete();
            $table->string('option_text', 128)->nullable(); // текст варианта на момент прохождения
            $table->unsignedTinyInteger('value_int')->nullable(); // scale
            $table->string('value_text', 500)->nullable();        // text

            $table->index(['question_id', 'option_id']);
            $table->index(['question_id', 'value_int']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
        Schema::dropIfExists('responses');
    }
};
