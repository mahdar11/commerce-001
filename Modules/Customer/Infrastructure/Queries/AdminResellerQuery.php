<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Customer\Infrastructure\Models\ResellerApplication;

/**
 * @phpstan-type ResellerRow array{id: int, store_name: string, city: string, store_url: string|null, monthly_estimate: int|null, status: string, note: string|null, created_at: string, reviewed_at: string|null, customer: array{name: string, email: string, phone: string|null}}
 */
final class AdminResellerQuery
{
    /**
     * @return LengthAwarePaginator<int, ResellerRow>
     */
    public function paginate(string $status): LengthAwarePaginator
    {
        return ResellerApplication::query()
            ->with('customer:id,name,email,phone')
            ->where('status', $status)
            ->orderBy($status === 'pending' ? 'created_at' : 'reviewed_at', $status === 'pending' ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ResellerApplication $application) => [
                'id' => $application->id,
                'store_name' => $application->store_name,
                'city' => $application->city,
                'store_url' => $application->store_url,
                'monthly_estimate' => $application->monthly_estimate,
                'status' => $application->status,
                'note' => $application->note,
                'created_at' => $application->created_at->toIso8601String(),
                'reviewed_at' => $application->reviewed_at?->toIso8601String(),
                'customer' => [
                    'name' => $application->customer->name,
                    'email' => $application->customer->email,
                    'phone' => $application->customer->phone,
                ],
            ]);
    }
}
