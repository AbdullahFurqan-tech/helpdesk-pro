<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Throwable;

/**
 * The period a report covers.
 *
 * Reports default to the last 30 days, accept explicit `from` / `to` dates and
 * are capped so a stray date cannot ask the database for years of history.
 */
final class ReportRange
{
    public const DEFAULT_DAYS = 30;

    public const MAX_DAYS = 366;

    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
    ) {}

    public static function fromRequest(?string $from, ?string $to): self
    {
        $end = self::parse($to, now()->endOfDay(), endOfDay: true);
        $start = self::parse($from, $end->copy()->subDays(self::DEFAULT_DAYS - 1)->startOfDay());

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        if ($start->diffInDays($end) > self::MAX_DAYS) {
            $start = $end->copy()->subDays(self::MAX_DAYS)->startOfDay();
        }

        return new self($start, $end);
    }

    /**
     * The last $days days, including today.
     */
    public static function trailing(int $days): self
    {
        $end = now()->endOfDay();

        return new self($end->copy()->subDays(max($days, 1) - 1)->startOfDay(), $end);
    }

    /**
     * The same length of time immediately before this range, for comparison.
     */
    public function previous(): self
    {
        return new self(
            $this->from->copy()->subDays($this->days()),
            $this->from->copy()->subSecond(),
        );
    }

    /**
     * Number of calendar days the range spans, inclusive.
     */
    public function days(): int
    {
        return (int) $this->from->copy()->startOfDay()->diffInDays($this->to->copy()->startOfDay()) + 1;
    }

    public function label(): string
    {
        return $this->from->format('M j, Y').' – '.$this->to->format('M j, Y');
    }

    /**
     * Query string values that reproduce this range.
     *
     * @return array{from: string, to: string}
     */
    public function query(): array
    {
        return [
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
        ];
    }

    public function preset(): string
    {
        return match ($this->days()) {
            7 => '7d',
            30 => '30d',
            90 => '90d',
            default => 'custom',
        };
    }

    private static function parse(?string $value, Carbon $fallback, bool $endOfDay = false): Carbon
    {
        if ($value === null || trim($value) === '') {
            return $fallback;
        }

        try {
            $date = Carbon::parse($value);
        } catch (Throwable) {
            return $fallback;
        }

        return $endOfDay
            ? $date->endOfDay()
            : $date->startOfDay();
    }
}
