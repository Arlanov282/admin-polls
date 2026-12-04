<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\Tz;
use Illuminate\Database\UniqueConstraintViolationException;
use RuntimeException;

class ShortLinkGenerator
{
    /** Код из 12 символов [a-f0-9] криптостойким генератором (random_int → CSPRNG) */
    public function generateCode(): string
    {
        $alphabet = config('polls.code_alphabet');
        $max = strlen($alphabet) - 1;
        $code = '';
        for ($i = 0; $i < config('polls.code_length'); $i++) {
            $code .= $alphabet[random_int(0, $max)];
        }

        return $code;
    }

    public function create(Poll $poll, array $data): ShortLink
    {
        $attempts = config('polls.max_code_attempts');

        for ($i = 0; $i < $attempts; $i++) {
            $link = new ShortLink([
                'name' => $data['name'],
                'max_uses' => $data['max_uses'] ?? null,
                'expires_at' => Tz::parseLocal($data['expires_at'] ?? null),
            ]);
            $link->poll_id = $poll->id;
            $link->code = $this->generateCode();
            $link->is_active = true;

            try {
                // уникальность гарантирует уникальный индекс в БД (в т.ч. среди удалённых ссылок)
                $link->save();

                return $link;
            } catch (UniqueConstraintViolationException) {
                continue; // коллизия — пробуем другой код
            }
        }

        throw new RuntimeException('Не удалось сгенерировать уникальный код ссылки, попробуйте ещё раз.');
    }
}
