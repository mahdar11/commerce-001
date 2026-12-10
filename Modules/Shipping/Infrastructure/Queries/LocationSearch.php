<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Queries;

use Modules\Shipping\Infrastructure\Models\ShippingLocation;

final class LocationSearch
{
    public const LIMIT = 20;

    /**
     * Setiap kata harus muncul di "kecamatan kota provinsi" (tidak peka huruf besar/kecil).
     *
     * @return list<array{id: int, label: string, postal_code: string|null}>
     */
    public function search(string $query): array
    {
        $words = array_slice(preg_split('/\s+/', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5);

        $locations = ShippingLocation::query();
        foreach ($words as $word) {
            // % dan _ dari pembeli diperlakukan sebagai teks biasa.
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word).'%';
            $locations->whereRaw("(district || ' ' || city || ' ' || province) ILIKE ?", [$pattern]);
        }

        return array_values($locations->orderBy('district')->orderBy('city')->limit(self::LIMIT)->get()
            ->map(fn (ShippingLocation $location) => [
                'id' => $location->id,
                'label' => $location->toSnapshot()->label(),
                'postal_code' => $location->postal_code,
            ])->all());
    }
}
