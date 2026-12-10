<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Domain\Enums\ResellerApplicationStatus;
use Modules\Customer\Http\Requests\Admin\ReviewNoteRequest;
use Modules\Customer\Infrastructure\Models\ResellerApplication;
use Modules\Customer\Infrastructure\Queries\AdminResellerQuery;
use Modules\Customer\Infrastructure\Services\ResellerApplications;

/**
 * Peninjauan reseller (FSD §8: Super Admin dan Admin Order/CS). Penolakan domain dipetakan
 * ke error form "application" oleh CustomerServiceProvider.
 */
final class ResellerReviewController
{
    public function __construct(private readonly ResellerApplications $applications) {}

    public function index(Request $request, AdminResellerQuery $query): Response
    {
        $status = $request->validate([
            'status' => ['nullable', Rule::enum(ResellerApplicationStatus::class)],
        ])['status'] ?? ResellerApplicationStatus::Pending->value;

        return Inertia::render('Customer/Admin/Resellers/Index', [
            'filters' => ['status' => $status],
            'applications' => $query->paginate($status),
        ]);
    }

    public function approve(Request $request, ResellerApplication $application): RedirectResponse
    {
        $this->applications->approve($application, $this->adminId($request));

        return back()->with('flash.success', "Pengajuan {$application->store_name} disetujui.");
    }

    public function reject(ReviewNoteRequest $request, ResellerApplication $application): RedirectResponse
    {
        $this->applications->reject($application, $this->adminId($request), (string) $request->input('note'));

        return back()->with('flash.success', "Pengajuan {$application->store_name} ditolak.");
    }

    public function revoke(ReviewNoteRequest $request, ResellerApplication $application): RedirectResponse
    {
        $this->applications->revoke($application, $this->adminId($request), (string) $request->input('note'));

        return back()->with('flash.success', "Status reseller {$application->store_name} dicabut.");
    }

    private function adminId(Request $request): int
    {
        return (int) $request->user('admin')?->getAuthIdentifier();
    }
}
