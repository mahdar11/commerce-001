<?php

declare(strict_types=1);

namespace Modules\SharedKernel\Http;

/**
 * Teks dari input yang belum divalidasi. Pengirim bisa menaruh daftar atau objek di kolom teks (S7);
 * itu dibaca sebagai kosong, lalu ditolak validasi seperti kolom yang tidak diisi.
 */
final class TextInput
{
    public static function trimmed(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
