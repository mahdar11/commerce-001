<?php

declare(strict_types=1);

namespace Modules\Report\Domain\ValueObjects;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** Rentang tanggal laporan dalam waktu toko (WIB); tanggal awal dan akhir ikut dihitung. */
final readonly class ReportPeriod
{
    public const TIMEZONE = 'Asia/Jakarta';

    /** Lebih dari ini, grafik dikelompokkan per bulan agar batangnya tetap terbaca. */
    private const MAX_DAILY = 62;

    private function __construct(
        private CarbonImmutable $first,
        private CarbonImmutable $last,
    ) {
        if ($last->lessThan($first)) {
            throw new InvalidArgumentException('Tanggal akhir sebelum tanggal awal.');
        }
    }

    /** @param string $from Y-m-d */
    public static function between(string $from, string $to): self
    {
        return new self(CarbonImmutable::parse($from, self::TIMEZONE)->startOfDay(), CarbonImmutable::parse($to, self::TIMEZONE)->startOfDay());
    }

    public static function lastDays(int $days): self
    {
        $today = CarbonImmutable::today(self::TIMEZONE);

        return new self($today->subDays($days - 1), $today);
    }

    public static function day(int $daysAgo = 0): self
    {
        $day = CarbonImmutable::today(self::TIMEZONE)->subDays($daysAgo);

        return new self($day, $day);
    }

    public function from(): CarbonImmutable
    {
        return $this->first;
    }

    /** Batas akhir; tidak ikut dihitung. */
    public function until(): CarbonImmutable
    {
        return $this->last->addDay();
    }

    /** @return array{from: string, to: string} */
    public function dates(): array
    {
        return ['from' => $this->first->format('Y-m-d'), 'to' => $this->last->format('Y-m-d')];
    }

    /** @return 'day'|'month' */
    public function bucket(): string
    {
        return $this->first->diffInDays($this->last) >= self::MAX_DAILY ? 'month' : 'day';
    }

    /** @return list<string> tanggal awal tiap batang grafik (Y-m-d) */
    public function buckets(): array
    {
        $monthly = $this->bucket() === 'month';
        $dates = [];
        for ($date = $monthly ? $this->first->startOfMonth() : $this->first; $date->lessThanOrEqualTo($this->last); $date = $monthly ? $date->addMonth() : $date->addDay()) {
            $dates[] = $date->format('Y-m-d');
        }

        return $dates;
    }

    /** Batang grafik yang memuat tanggal $day (Y-m-d). */
    public function bucketOf(string $day): string
    {
        return $this->bucket() === 'month' ? substr($day, 0, 7).'-01' : $day;
    }
}
