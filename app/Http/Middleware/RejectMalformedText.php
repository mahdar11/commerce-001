<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Teks yang bukan UTF-8 atau berisi byte nol ditolak PostgreSQL dan menjadi error 500 (T8). Peramban
 * tidak pernah mengirimnya, jadi ditolak di depan. Isi file unggahan tidak diperiksa.
 */
final class RejectMalformedText
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($this->malformed([$request->query->all(), $request->input(), (string) $request->header('Idempotency-Key')]), 400);

        return $next($request);
    }

    /** @param  array<array-key, mixed>  $values */
    private function malformed(array $values): bool
    {
        foreach ($values as $key => $value) {
            if ((is_string($key) && $this->badText($key)) || (is_string($value) && $this->badText($value)) || (is_array($value) && $this->malformed($value))) {
                return true;
            }
        }

        return false;
    }

    private function badText(string $text): bool
    {
        return str_contains($text, "\0") || ! mb_check_encoding($text, 'UTF-8');
    }
}
