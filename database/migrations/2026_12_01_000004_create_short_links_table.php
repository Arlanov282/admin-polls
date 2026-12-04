<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->restrictOnDelete();
            // вариант 7: 12 символов [a-f0-9]; ascii_bin — сравнение с учётом регистра
            $table->char('code', 12)->charset('ascii')->collation('ascii_bin')->unique();
            $table->string('name', 64);
            $table->unsignedInteger('max_uses')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('visits_count')->default(0);
            $table->unsignedInteger('completions_count')->default(0);
            $table->timestamps();
            // удалённая ссылка остаётся строкой в БД: код не выдаётся повторно (unique) и можно вернуть 410
            $table->softDeletes();
        });

        // одноразовые токены формы: момент выдачи формы + защита от повторной отправки
        Schema::create('form_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('short_link_id')->constrained()->cascadeOnDelete();
            $table->char('token', 64)->unique();
            $table->dateTime('issued_at');
            $table->dateTime('used_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_tokens');
        Schema::dropIfExists('short_links');
    }
};
