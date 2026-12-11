<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->dir = storage_path('framework/testing/logs-'.Str::random(8));
    File::ensureDirectoryExists($this->dir);
    config(['logging.channels.daily.path' => $this->dir.'/laravel.log']);
});

afterEach(fn () => File::deleteDirectory($this->dir));

it('keeps application logs for 90 days (privacy policy)', function () {
    foreach (['laravel-lama.log' => 91, 'laravel-baru.log' => 89, 'laravel.log' => 0, 'catatan.txt' => 400] as $name => $age) {
        File::put("{$this->dir}/{$name}", 'x');
        touch("{$this->dir}/{$name}", now()->subDays($age)->getTimestamp());
    }

    $this->artisan('logs:prune')->assertSuccessful();

    expect(collect(File::files($this->dir))->map->getFilename()->sort()->values()->all())
        ->toBe(['catatan.txt', 'laravel-baru.log', 'laravel.log']);
});

it('also drops failed queue jobs, which can hold buyer emails', function () {
    foreach (['lama' => 91, 'baru' => 89] as $uuid => $age) {
        DB::table('failed_jobs')->insert(['uuid' => $uuid, 'connection' => 'redis', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()->subDays($age)]);
    }

    $this->artisan('logs:prune')->assertSuccessful();

    expect(DB::table('failed_jobs')->pluck('uuid')->all())->toBe(['baru']);
});

it('writes one log file per day by default, and prunes daily', function () {
    expect(config('logging.channels.daily.days'))->toBe(90);
    $this->artisan('schedule:list')->expectsOutputToContain('logs:prune');
});
