<?php

declare(strict_types=1);

namespace Modules\Audit\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Audit\Infrastructure\Queries\ActivityLabels;
use Modules\Audit\Infrastructure\Queries\ActivityLogQuery;

/** FSD §8: lihat audit log = Super Admin (izin audit.view, dijaga di route). */
final class AuditLogController
{
    public function __construct(private readonly ActivityLogQuery $query) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'admin' => ['nullable', 'integer', 'min:1'],
            'area' => ['nullable', Rule::in(array_keys(ActivityLabels::AREAS))],
            'outcome' => ['nullable', Rule::in(ActivityLogQuery::OUTCOMES)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $filters = [
            'admin' => isset($filters['admin']) ? (int) $filters['admin'] : null,
            'area' => $filters['area'] ?? null,
            'outcome' => $filters['outcome'] ?? null,
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
        ];

        return Inertia::render('Audit/Admin/Index', [
            'filters' => $filters,
            'logs' => $this->query->paginate($filters),
            'admins' => $this->query->admins(),
            'areas' => ActivityLogQuery::areas(),
        ]);
    }
}
