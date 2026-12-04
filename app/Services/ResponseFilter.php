<?php

namespace App\Services;

use App\Support\Tz;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/** Общие фильтры прохождений: ссылка, период (в поясе варианта), только подозрительные */
class ResponseFilter
{
    public function __construct(
        public readonly ?int $shortLinkId = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly bool $onlySuspicious = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['link']) && $data['link'] !== '' ? (int) $data['link'] : null,
            $data['date_from'] ?? null,
            $data['date_to'] ?? null,
            ! empty($data['suspicious']),
        );
    }

    public function apply(EloquentBuilder|QueryBuilder $query, string $table = 'responses'): EloquentBuilder|QueryBuilder
    {
        return $query
            ->when($this->shortLinkId, fn ($q) => $q->where("$table.short_link_id", $this->shortLinkId))
            ->when($this->dateFrom, fn ($q) => $q->where("$table.submitted_at", '>=', Tz::dayStart($this->dateFrom)))
            ->when($this->dateTo, fn ($q) => $q->where("$table.submitted_at", '<=', Tz::dayEnd($this->dateTo)))
            ->when($this->onlySuspicious, fn ($q) => $q->where("$table.is_suspicious", true));
    }
}
