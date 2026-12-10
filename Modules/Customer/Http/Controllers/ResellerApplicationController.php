<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Domain\Exceptions\InvalidResellerApplication;
use Modules\Customer\Http\Requests\ResellerApplicationRequest;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Services\ResellerApplications;

final class ResellerApplicationController
{
    public function __construct(private readonly ResellerApplications $applications) {}

    public function show(Request $request): Response
    {
        $customer = $this->customer($request);
        $latest = $this->applications->latestFor($customer);

        try {
            $reapplyFrom = $this->applications->reapplyFrom($customer);
            $canApply = $reapplyFrom === null;
        } catch (InvalidResellerApplication) {
            $reapplyFrom = null;
            $canApply = false;
        }

        return Inertia::render('Customer/Account/Reseller', [
            'is_reseller' => $customer->group()->value === 'reseller',
            'email_verified' => $customer->hasVerifiedEmail(),
            'can_apply' => $canApply,
            'reapply_from' => $reapplyFrom?->toDateString(),
            'application' => $latest === null ? null : [
                'status' => $latest->status,
                'store_name' => $latest->store_name,
                'note' => $latest->note,
                'created_at' => $latest->created_at->toIso8601String(),
            ],
        ]);
    }

    public function store(ResellerApplicationRequest $request): RedirectResponse
    {
        $this->applications->submit($this->customer($request), $request->applicationData());

        return to_route('customer.reseller')->with('flash.success', 'Pengajuan terkirim. Kami kabari lewat email setelah ditinjau.');
    }

    private function customer(Request $request): Customer
    {
        $customer = $request->user('web');
        abort_unless($customer instanceof Customer, 403);

        return $customer;
    }
}
