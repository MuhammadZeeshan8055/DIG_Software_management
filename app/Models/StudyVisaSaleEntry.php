<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudyVisaSaleEntry extends Model
{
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
        'student_name',
        'father_name',
        'contact',
        'email',
        'country',
        'programme',
        'package',
        'advance',
        'remaining',
        'status',
        'remarks',
        'report_month',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'package' => 'decimal:2',
            'advance' => 'decimal:2',
            'remaining' => 'decimal:2',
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
     * Add up package, advance, and remaining for one month.
     * Remaining = Package − Advance
     */
    public static function totalsForMonth(string $month): array
    {
        $query = static::query()->forMonth($month);

        $package = (float) (clone $query)->sum('package');
        $advance = (float) (clone $query)->sum('advance');
        $remaining = (float) (clone $query)->sum('remaining');

        return [
            'entries' => (clone $query)->count(),
            'package' => $package,
            'advance' => $advance,
            'remaining' => $remaining,
        ];
    }
}
