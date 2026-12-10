<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Contracts;

/** Nama admin untuk riwayat di modul lain (mis. mutasi stok), tanpa membaca tabel admin_users. */
interface AdminDirectory
{
    /**
     * @param  list<int>  $adminIds
     * @return array<int, string> nama per id; admin yang tidak ada dilewati
     */
    public function names(array $adminIds): array;
}
