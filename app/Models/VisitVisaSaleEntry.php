<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitVisaSaleEntry extends Model
{
    protected $table = 'study_visit_sale_entries';

    public const STATUSES = [
        'Pending',
        'In Progress',
        'Documents Due',
        'Approved',
        'Rejected',
        'Closed',
    ];

    protected $fillable = [
        'sale_date',
        'file_number',
        'applicant_name',
        'contact',
        'email',
        'address',
        'country',
        'dig_rate',
        'final_rate',
        'advance',
        'remaining',
        'profit',
        'status',
        'remarks',
        'report_month',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'dig_rate' => 'decimal:2',
            'final_rate' => 'decimal:2',
            'advance' => 'decimal:2',
            'remaining' => 'decimal:2',
            'profit' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Only rows for one report month, example: 2026-12
     */
    public function scopeForMonth(Builder $query, string $month): Builder
    {
        return $query->where('report_month', $month);
    }

    /**
     * Add up rates, remaining, and profit for one month.
     * Remaining = Final Rate − Advance
     * Profit = Final Rate − DIG Rate
     */
    public static function totalsForMonth(string $month): array
    {
        $query = static::query()->forMonth($month);

        $digRate = (float) (clone $query)->sum('dig_rate');
        $finalRate = (float) (clone $query)->sum('final_rate');
        $advance = (float) (clone $query)->sum('advance');
        $remaining = (float) (clone $query)->sum('remaining');
        $profit = round($finalRate - $digRate, 2);

        return [
            'entries' => (clone $query)->count(),
            'dig_rate' => $digRate,
            'final_rate' => $finalRate,
            'advance' => $advance,
            'remaining' => $remaining,
            'profit' => $profit,
        ];
    }
}
