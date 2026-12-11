<?php

declare(strict_types=1);

namespace Modules\Audit\Infrastructure\Recording;

use Illuminate\Http\UploadedFile;

/**
 * Input admin yang aman disimpan di log (ancaman T12): rahasia diganti penanda, file hanya
 * metadatanya, teks panjang dipotong, dan kedalaman/jumlah elemen dibatasi.
 */
final class InputSanitizer
{
    public const HIDDEN = '[disembunyikan]';

    private const MAX_STRING = 500;

    private const MAX_ITEMS = 50;

    private const MAX_DEPTH = 4;

    /** Nama field yang selalu disembunyikan, di mana pun letaknya. */
    private const SECRET = '/(^_token$|password|secret|api_?key|token$|recovery_code)/i';

    /**
     * @param  array<mixed>  $input
     * @param  bool  $twoFactor  route 2FA: field "code" berisi kode OTP
     * @return array<mixed>
     */
    public function clean(array $input, bool $twoFactor = false): array
    {
        return $this->walk($input, $twoFactor, 0);
    }

    /**
     * @param  array<mixed>  $input
     * @return array<mixed>
     */
    private function walk(array $input, bool $twoFactor, int $depth): array
    {
        $clean = [];
        foreach (array_slice($input, 0, self::MAX_ITEMS, true) as $key => $value) {
            if ($key === '_token' || $key === '_method') {
                continue;
            }
            if (is_string($key) && (preg_match(self::SECRET, $key) === 1 || ($twoFactor && $key === 'code'))) {
                $clean[$key] = self::HIDDEN;

                continue;
            }
            $clean[$key] = $this->value($value, $twoFactor, $depth);
        }

        return $clean;
    }

    private function value(mixed $value, bool $twoFactor, int $depth): mixed
    {
        return match (true) {
            $value instanceof UploadedFile => [
                'file' => mb_substr($value->getClientOriginalName(), 0, 120),
                'size_kb' => (int) round(($value->getSize() ?: 0) / 1024),
                'mime' => $value->getClientMimeType(),
            ],
            is_array($value) => $depth >= self::MAX_DEPTH ? '[terlalu dalam]' : $this->walk($value, $twoFactor, $depth + 1),
            is_string($value) => mb_strlen($value) > self::MAX_STRING ? mb_substr($value, 0, self::MAX_STRING).'…' : $value,
            is_int($value), is_float($value), is_bool($value), $value === null => $value,
            default => '['.get_debug_type($value).']',
        };
    }
}
