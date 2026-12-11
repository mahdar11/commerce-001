<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Halaman error toko dan panel admin. Bila halaman ini sendiri gagal dibuat (atau toko sedang
 * dalam pemeliharaan), yang tampil adalah resources/views/errors/minimal.blade.php.
 */
final class ErrorPage
{
    private const STATUSES = [403, 404, 405, 419, 429, 500];

    public function __construct(
        private readonly Repository $config,
        private readonly ResponseFactory $inertia,
        private readonly HandleInertiaRequests $shared,
        private readonly ExceptionHandler $errors,
    ) {}

    public function render(Response $response, Request $request): Response
    {
        $status = $response->getStatusCode();
        $debugPage = $status >= 500 && (bool) $this->config->get('app.debug');
        if (! in_array($status, self::STATUSES, true) || $debugPage || $request->expectsJson() || $request->is('api/*')) {
            return $response;
        }

        try {
            $page = $this->page($status, $request);
        } catch (Throwable $e) {
            $this->errors->report($e);

            return $response;
        }

        if ($response->headers->has('Retry-After')) {
            $page->headers->set('Retry-After', (string) $response->headers->get('Retry-After'));
        }

        return $page;
    }

    /** @return array{title: string, message: string} */
    public static function text(int $status, bool $admin = false): array
    {
        [$title, $message] = match (true) {
            $status === 403 && $admin => ['Anda tidak punya izin', 'Menu ini hanya untuk peran tertentu. Minta Super Admin bila Anda membutuhkannya.'],
            $status === 403 => ['Halaman ini tidak bisa dibuka', 'Link mungkin sudah kedaluwarsa, atau bukan untuk akun Anda.'],
            $status === 404, $status === 405 => ['Halaman tidak ditemukan', $admin
                ? 'Alamatnya mungkin salah, atau datanya sudah dihapus.'
                : 'Alamatnya mungkin salah ketik, atau produknya sudah tidak dijual.'],
            $status === 419 => ['Halaman ini sudah terlalu lama terbuka', 'Permintaan terakhir Anda belum dikirim. Muat ulang, lalu coba lagi.'],
            $status === 429 => ['Terlalu banyak percobaan', 'Tunggu sekitar satu menit, lalu coba lagi.'],
            $status === 503 => ['Toko sedang diperbarui', 'Kami segera kembali. Coba lagi beberapa menit lagi.'],
            $admin => ['Ada gangguan', 'Sebelum mengulang, periksa dulu apakah perubahan terakhir Anda sudah tersimpan.'],
            default => ['Ada gangguan di toko', 'Coba lagi sebentar lagi. Bila baru saja memesan atau membayar, cek dulu halaman Pesanan sebelum mengulang.'],
        };

        return ['title' => $title, 'message' => $message];
    }

    private function page(int $status, Request $request): Response
    {
        $admin = $request->is('admin', 'admin/*');
        // Menu toko membaca database; saat ada gangguan atau dibanjiri request, halamannya dibuat tanpa itu.
        $bare = $admin || $status === 429 || $status >= 500 || ! $request->hasSession();

        // Error bisa terjadi sebelum middleware Inertia berjalan, jadi data bersamanya disiapkan di sini.
        $this->inertia->flushShared();
        $this->inertia->version(fn () => $this->shared->version($request));
        if (! $bare) {
            $this->inertia->share($this->shared->share($request));
        }

        $page = $this->inertia->render('SharedKernel/Error', [
            'status' => $status,
            ...self::text($status, $admin),
            'bare' => $bare,
            'links' => $this->links($status, $admin, $request),
        ])->toResponse($request);

        return $page->setStatusCode($status);
    }

    /** @return list<array{label: string, href: string}> */
    private function links(int $status, bool $admin, Request $request): array
    {
        $home = $admin ? ['label' => 'Ke dasbor', 'href' => '/admin'] : ['label' => 'Ke beranda', 'href' => '/'];

        return match ($status) {
            419 => [['label' => 'Muat ulang', 'href' => $this->previous($request, $home['href'])], $home],
            429 => [['label' => 'Coba lagi', 'href' => $this->previous($request, $home['href'])], $home],
            500 => [['label' => 'Coba lagi', 'href' => $request->isMethod('GET') ? $this->local($request->getRequestUri(), $home['href']) : $this->previous($request, $home['href'])], $home],
            default => [$home],
        };
    }

    /** Halaman asal, hanya bila dari situs ini (T16). */
    private function previous(Request $request, string $fallback): string
    {
        $referer = (string) $request->headers->get('Referer');
        $origin = $request->getSchemeAndHttpHost();

        return str_starts_with($referer, $origin.'/') ? $this->local(substr($referer, strlen($origin)), $fallback) : $fallback;
    }

    /** "//situs" dan "/\situs" dibaca peramban sebagai alamat situs lain. */
    private function local(string $path, string $fallback): string
    {
        return preg_match('#^/(?![/\\\\])#', $path) === 1 ? $path : $fallback;
    }
}
