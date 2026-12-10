<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Http\Requests\AddressRequest;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Customer\Infrastructure\Queries\AddressBookQuery;
use Modules\Customer\Infrastructure\Services\AddressBook;

/**
 * Buku alamat pembeli (ERD customer_addresses). Alamat orang lain selalu 404.
 */
final class AddressController
{
    public function __construct(private readonly AddressBook $book, private readonly AddressBookQuery $query) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Customer/Account/Addresses/Index', [
            'addresses' => $this->query->forCustomer($this->customerId($request)),
            'max' => CustomerAddress::MAX_PER_CUSTOMER,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Customer/Account/Addresses/Create');
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $this->book->add($this->customerId($request), $request->addressData(), $request->makeDefault());

        return to_route('customer.addresses.index')->with('flash.success', 'Alamat disimpan.');
    }

    public function edit(Request $request, int $address): Response
    {
        return Inertia::render('Customer/Account/Addresses/Edit', [
            'address' => $this->query->one($this->own($request, $address)),
        ]);
    }

    public function update(AddressRequest $request, int $address): RedirectResponse
    {
        $this->book->update($this->own($request, $address), $request->addressData(), $request->makeDefault());

        return to_route('customer.addresses.index')->with('flash.success', 'Alamat disimpan.');
    }

    public function makeDefault(Request $request, int $address): RedirectResponse
    {
        $this->book->makeDefault($this->own($request, $address));

        return to_route('customer.addresses.index')->with('flash.success', 'Alamat utama diganti.');
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $this->book->remove($this->own($request, $address));

        return to_route('customer.addresses.index')->with('flash.success', 'Alamat dihapus.');
    }

    private function customerId(Request $request): int
    {
        return (int) $request->user('web')?->getAuthIdentifier();
    }

    private function own(Request $request, int $id): CustomerAddress
    {
        return CustomerAddress::query()->where('customer_id', $this->customerId($request))->findOrFail($id);
    }
}
