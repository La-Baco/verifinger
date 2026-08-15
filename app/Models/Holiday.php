<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property \Carbon\Carbon $date
 * @property \Carbon\Carbon|null $end_date
 * @property string $name
 * @property string|null $description
 * @property bool $is_active
 * @property bool $is_range
 * @property int $total_days
 * @property string $formatted_range
 * @property \Carbon\Carbon $effective_end_date
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Holiday extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'end_date',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Check if this holiday is a multi-day date range.
     */
    public function getIsRangeAttribute(): bool
    {
        return $this->end_date !== null && $this->end_date->gt($this->date);
    }

    /**
     * Get the effective end date of the holiday.
     */
    public function getEffectiveEndDateAttribute(): Carbon
    {
        return $this->end_date ?? $this->date;
    }

    /**
     * Get total number of days for this holiday.
     */
    public function getTotalDaysAttribute(): int
    {
        if (!$this->is_range) {
            return 1;
        }

        return $this->date->diffInDays($this->end_date) + 1;
    }

    /**
     * Formatted string of date or date range.
     */
    public function getFormattedRangeAttribute(): string
    {
        if (!$this->is_range) {
            return $this->date->translatedFormat('d F Y');
        }

        if ($this->date->format('Y-m') === $this->end_date->format('Y-m')) {
            return $this->date->translatedFormat('d') . ' - ' . $this->end_date->translatedFormat('d F Y');
        }

        if ($this->date->format('Y') === $this->end_date->format('Y')) {
            return $this->date->translatedFormat('d M') . ' - ' . $this->end_date->translatedFormat('d M Y');
        }

        return $this->date->translatedFormat('d M Y') . ' - ' . $this->end_date->translatedFormat('d M Y');
    }

    /**
     * Query scope: active holidays covering the given date.
     */
    public function scopeActiveOnDate(Builder $query, string|Carbon $date): Builder
    {
        $dateStr = $date instanceof Carbon ? $date->format('Y-m-d') : Carbon::parse($date)->format('Y-m-d');

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($dateStr) {
                // Single day holiday
                $q->where(function (Builder $q1) use ($dateStr) {
                    $q1->whereDate('date', $dateStr)
                       ->where(function (Builder $sub) use ($dateStr) {
                           $sub->whereNull('end_date')
                               ->orWhereDate('end_date', $dateStr);
                       });
                })
                // Multi-day holiday range
                ->orWhere(function (Builder $q2) use ($dateStr) {
                    $q2->whereDate('date', '<=', $dateStr)
                       ->whereNotNull('end_date')
                       ->whereDate('end_date', '>=', $dateStr);
                });
            });
    }

    /**
     * Query scope: active holidays overlapping the given month and year.
     */
    public function scopeForMonthAndYear(Builder $query, int $month, int $year): Builder
    {
        $monthStart = Carbon::createFromDate($year, $month, 1)->startOfMonth()->format('Y-m-d');
        $monthEnd = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($monthStart, $monthEnd) {
                $q->whereDate('date', '<=', $monthEnd)
                  ->where(function (Builder $sub) use ($monthStart) {
                      $sub->where(function ($s1) use ($monthStart) {
                          $s1->whereNull('end_date')->whereDate('date', '>=', $monthStart);
                      })->orWhere(function ($s2) use ($monthStart) {
                          $s2->whereNotNull('end_date')->whereDate('end_date', '>=', $monthStart);
                      });
                  });
            });
    }

    /**
     * Static helper: Find active holiday on a given date (supports single date and ranges).
     */
    public static function forDate(string|Carbon $date): ?self
    {
        return self::activeOnDate($date)->first();
    }
}
