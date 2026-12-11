<?php

declare(strict_types=1);

namespace Modules\Audit\Domain\Contracts;

/**
 * Nilai sebelum → sesudah untuk aksi admin yang sedang berjalan (FR-20: "mengubah apa"). Dipakai
 * untuk data sensitif seperti harga dan stok. Disimpan bersama catatan audit request itu, dan hanya
 * bila aksinya berhasil; di luar request admin (konsol, antrean) catatan ini tidak disimpan.
 */
interface AuditTrail
{
    /**
     * @param  array<string, array{0: mixed, 1: mixed}>  $fields  field => [sebelum, sesudah]; yang sama dilewati
     */
    public function change(string $subjectType, int|string $subjectId, ?string $label, array $fields): void;
}
