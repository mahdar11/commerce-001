<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Customer\Domain\Exceptions\AddressLimitReached;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;

/**
 * Buku alamat pembeli. Setiap perubahan mengunci baris customer agar jumlah alamat dan
 * "satu alamat utama" tetap benar walau ada dua request bersamaan.
 */
final class AddressBook
{
    /**
     * @param  array{label: string, recipient_name: string, phone: string, address_line: string, shipping_location_id: int, postal_code: string}  $data
     */
    public function add(int $customerId, array $data, bool $makeDefault): CustomerAddress
    {
        return DB::transaction(function () use ($customerId, $data, $makeDefault): CustomerAddress {
            $this->lockCustomer($customerId);
            $count = CustomerAddress::query()->where('customer_id', $customerId)->count();

            if ($count >= CustomerAddress::MAX_PER_CUSTOMER) {
                throw AddressLimitReached::of(CustomerAddress::MAX_PER_CUSTOMER);
            }

            $address = new CustomerAddress($data);
            $address->customer_id = $customerId;
            $address->is_default = false;
            $address->save();

            if ($makeDefault || $count === 0) {
                $this->setDefault($address);
            }

            return $address;
        });
    }

    /**
     * @param  array{label: string, recipient_name: string, phone: string, address_line: string, shipping_location_id: int, postal_code: string}  $data
     */
    public function update(CustomerAddress $address, array $data, bool $makeDefault): void
    {
        DB::transaction(function () use ($address, $data, $makeDefault): void {
            $this->lockCustomer($address->customer_id);
            $address->update($data);

            if ($makeDefault) {
                $this->setDefault($address);
            }
        });
    }

    public function makeDefault(CustomerAddress $address): void
    {
        DB::transaction(function () use ($address): void {
            $this->lockCustomer($address->customer_id);
            $this->setDefault($address);
        });
    }

    /**
     * Alamat utama yang dihapus digantikan alamat yang terakhir diubah.
     */
    public function remove(CustomerAddress $address): void
    {
        DB::transaction(function () use ($address): void {
            $this->lockCustomer($address->customer_id);
            $wasDefault = (bool) CustomerAddress::query()->whereKey($address->id)->value('is_default');
            $address->delete();

            if ($wasDefault) {
                $next = CustomerAddress::query()->where('customer_id', $address->customer_id)
                    ->orderByDesc('updated_at')->orderByDesc('id')->first();
                if ($next !== null) {
                    $this->setDefault($next);
                }
            }
        });
    }

    private function lockCustomer(int $customerId): void
    {
        Customer::query()->whereKey($customerId)->lockForUpdate()->firstOrFail();
    }

    /** Lepas alamat utama lama dulu: indeks unik parsial hanya mengizinkan satu. */
    private function setDefault(CustomerAddress $address): void
    {
        CustomerAddress::query()->where('customer_id', $address->customer_id)->whereKeyNot($address->id)
            ->where('is_default', true)->update(['is_default' => false]);
        CustomerAddress::query()->whereKey($address->id)->update(['is_default' => true]);
        $address->is_default = true;
    }
}
