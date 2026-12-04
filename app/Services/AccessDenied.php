<?php

namespace App\Services;

/** Результат проверки доступа к опросу, если пройти его нельзя */
final class AccessDenied
{
    public function __construct(
        public readonly int $status,
        public readonly string $message,
        public readonly ?string $details = null,
    ) {}
}
