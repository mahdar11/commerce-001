<?php

declare(strict_types=1);

namespace Modules\Promotion\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Domain\Contracts\CategoryDirectory;
use Modules\Promotion\Http\Requests\VoucherRequest;
use Modules\Promotion\Infrastructure\Models\Voucher;
use Modules\Promotion\Infrastructure\Queries\VoucherQuery;
use Modules\Promotion\Infrastructure\Services\VoucherEditor;

/** Voucher di panel admin (FR-14, AC-09). */
final class VoucherController
{
    public function __construct(
        private readonly VoucherQuery $query,
        private readonly VoucherEditor $editor,
        private readonly CategoryDirectory $categories,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Promotion/Admin/Vouchers/Index', ['vouchers' => $this->query->all()]);
    }

    public function create(): Response
    {
        return Inertia::render('Promotion/Admin/Vouchers/Create', ['categories' => $this->categories->options()]);
    }

    public function store(VoucherRequest $request): RedirectResponse
    {
        $voucher = $this->editor->create($request->voucherData(), $request->categoryIds());

        return $this->backToList("Voucher {$voucher->code} disimpan.");
    }

    public function edit(Voucher $voucher): Response
    {
        return Inertia::render('Promotion/Admin/Vouchers/Edit', [
            'voucher' => $this->query->forEdit($voucher),
            'categories' => $this->categories->options(),
        ]);
    }

    public function update(VoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $this->editor->update($voucher, $request->voucherData(), $request->categoryIds());

        return $this->backToList("Voucher {$voucher->code} disimpan.");
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $this->editor->delete($voucher);

        return $this->backToList("Voucher {$voucher->code} dihapus.");
    }

    private function backToList(string $message): RedirectResponse
    {
        return to_route('admin.vouchers.index')->with('flash.success', $message);
    }
}
