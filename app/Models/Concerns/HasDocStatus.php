<?php

namespace App\Models\Concerns;

use App\Models\StockLedgerEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * ERPNext "docstatus": 0 = Draft, 1 = Submitted, 2 = Cancelled.
 * Only drafts can be edited/deleted. Submitting posts stock, cancelling reverses it.
 * The model must define: const PREFIX = 'SINV';
 */
trait HasDocStatus
{
    public const DRAFT = 0;

    public const SUBMITTED = 1;

    public const CANCELLED = 2;

    public function isDraft(): bool
    {
        return $this->docstatus === self::DRAFT;
    }

    public function isSubmitted(): bool
    {
        return $this->docstatus === self::SUBMITTED;
    }

    public function getStatusAttribute(): string
    {
        return [self::DRAFT => 'Draft', self::SUBMITTED => 'Submitted', self::CANCELLED => 'Cancelled'][$this->docstatus];
    }

    /** Document number, e.g. SINV-00012 (built from the id, no extra column). */
    public function getNameAttribute(): string
    {
        return static::PREFIX.'-'.str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * List filters shared by every document list.
     *   name:         "SINV-00012" / "00012" = exactly that document, "12" = every number containing 12
     *   status:       0 / 1 / 2
     *   posting_date: Y-m-d
     *
     * @param  array{name?: ?string, status?: ?string, posting_date?: ?string}  $filters
     */
    public function scopeFilterList(Builder $query, array $filters): Builder
    {
        $digits = preg_replace('/\D/', '', $filters['name'] ?? '');
        $number = ltrim($digits, '0');

        return $query
            ->when(strlen($digits) >= 5, fn ($q) => $q->where('id', (int) $digits))
            ->when(strlen($digits) < 5 && $number !== '', fn ($q) => $q->where('id', 'like', "%$number%"))
            ->when(($filters['status'] ?? '') !== '', fn ($q) => $q->where('docstatus', $filters['status']))
            ->when($filters['posting_date'] ?? null, fn ($q, $date) => $q->whereDate('posting_date', $date));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function stockLedgerEntries(): MorphMany
    {
        return $this->morphMany(StockLedgerEntry::class, 'voucher');
    }
}
