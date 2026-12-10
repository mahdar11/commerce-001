<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

afterEach(fn () => Carbon::setTestNow());

it('talks to PostgreSQL in UTC so timestamptz keeps the right instant (FSD §1)', function () {
    Carbon::setTestNow('2026-12-10 03:00:00');

    expect(DB::selectOne('show timezone')->TimeZone)->toBe('UTC')
        ->and(DB::selectOne("select (?::timestamptz at time zone 'UTC')::text as utc", [now()->addHour()])->utc)->toBe('2026-12-10 04:00:00');
});
