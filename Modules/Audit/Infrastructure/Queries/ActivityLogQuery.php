<?php

declare(strict_types=1);

namespace Modules\Audit\Infrastructure\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Modules\Audit\Infrastructure\Models\ActivityLog;
use Modules\Identity\Domain\Contracts\AdminDirectory;

/**
 * Halaman audit log (Super Admin). Tanggal filter dibaca sebagai hari di WIB.
 *
 * @phpstan-type ActivityRow array{id: int, created_at: string, actor: string|null, label: string, event: string, area: string|null, subject_type: string|null, subject_id: string|null, subject_url: string|null, outcome: string, ip_address: string|null, properties: array<string, mixed>}
 */
final class ActivityLogQuery
{
    public const OUTCOMES = ['success', 'rejected', 'denied', 'error'];

    private const PER_PAGE = 50;

    private const TIMEZONE = 'Asia/Jakarta';

    public function __construct(private readonly AdminDirectory $admins) {}

    /**
     * @param  array{admin?: int|null, area?: string|null, outcome?: string|null, from?: string|null, to?: string|null}  $filters
     * @return LengthAwarePaginator<int, ActivityRow>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = ActivityLog::query();

        if (($filters['admin'] ?? null) !== null) {
            $query->where('causer_id', $filters['admin']);
        }
        if (($filters['outcome'] ?? null) !== null) {
            $query->where('properties->outcome', $filters['outcome']);
        }
        if (($filters['area'] ?? null) !== null && isset(ActivityLabels::AREAS[$filters['area']])) {
            $prefixes = ActivityLabels::AREAS[$filters['area']][1];
            $query->where(function (Builder $q) use ($prefixes): void {
                foreach ($prefixes as $prefix) {
                    $q->orWhere('event', 'like', addcslashes($prefix, '%_\\').'%');
                }
            });
        }
        if (($filters['from'] ?? null) !== null) {
            $query->where('created_at', '>=', Carbon::parse($filters['from'], self::TIMEZONE)->startOfDay()->utc());
        }
        if (($filters['to'] ?? null) !== null) {
            $query->where('created_at', '<', Carbon::parse($filters['to'], self::TIMEZONE)->addDay()->startOfDay()->utc());
        }

        $page = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();
        $names = $this->admins->names(array_values(array_unique(array_filter(
            array_map(fn (ActivityLog $log) => $log->causer_id, $page->items()),
        ))));

        /** @var LengthAwarePaginator<int, ActivityRow> */
        return $page->through(fn (ActivityLog $log) => [
            'id' => $log->id,
            'created_at' => $log->created_at->toIso8601String(),
            'actor' => $log->causer_id === null ? null : ($names[$log->causer_id] ?? "Admin #{$log->causer_id}"),
            'label' => ActivityLabels::event($log->event),
            'event' => $log->event,
            'area' => ActivityLabels::area($log->event),
            'subject_type' => $log->subject_type,
            'subject_id' => $log->subject_id,
            'subject_url' => ActivityLabels::subjectUrl($log->subject_type, $log->subject_id),
            'outcome' => is_string($log->properties['outcome'] ?? null) ? $log->properties['outcome'] : 'success',
            'ip_address' => $log->ip_address,
            'properties' => $log->properties,
        ]);
    }

    /** @return list<array{id: int, name: string}> admin yang pernah tercatat, untuk filter */
    public function admins(): array
    {
        $ids = ActivityLog::query()->whereNotNull('causer_id')->distinct()->pluck('causer_id')->map(fn (mixed $id) => (int) $id)->all();
        $names = $this->admins->names(array_values($ids));
        asort($names);

        return array_map(fn (int $id, string $name) => ['id' => $id, 'name' => $name], array_keys($names), $names);
    }

    /** @return list<array{value: string, label: string}> */
    public static function areas(): array
    {
        return array_map(
            fn (string $key, array $area) => ['value' => $key, 'label' => $area[0]],
            array_keys(ActivityLabels::AREAS),
            ActivityLabels::AREAS,
        );
    }
}
