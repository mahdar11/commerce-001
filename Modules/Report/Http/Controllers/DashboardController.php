<?php

declare(strict_types=1);

namespace Modules\Report\Http\Controllers;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Report\Application\ShowDashboard;

final class DashboardController
{
    public function __invoke(Request $request, ShowDashboard $show): Response
    {
        $can = fn (string $permission): bool => ($admin = $request->user('admin')) instanceof Authorizable && $admin->can($permission);

        return Inertia::render('Report/Dashboard', $show($can('reports.view'), $can('orders.view'), $can('inventory.adjust')));
    }
}
