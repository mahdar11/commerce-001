<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan untuk semua respons (NFR-03, T7, T14). */
final class SecurityHeaders
{
    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Cross-Origin-Opener-Policy' => 'same-origin',
        'Permissions-Policy' => 'camera=(), geolocation=(), microphone=(), payment=()',
    ];

    public function __construct(
        private readonly Repository $config,
        private readonly Vite $vite,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            $response->headers->set($name, $value);
        }
        // Tanpa includeSubDomains: subdomain lain milik toko mungkin belum HTTPS.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($this->needsPolicy($request, $response)) {
            $response->headers->set('Content-Security-Policy', $this->policy());
        }

        return $response;
    }

    private function needsPolicy(Request $request, Response $response): bool
    {
        if (! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }
        // Server dev Vite, dasbor Horizon, dan halaman debug Laravel memakai script inline.
        $horizon = trim((string) $this->config->get('horizon.path'), '/');
        $debugPage = (bool) $this->config->get('app.debug') && $response->getStatusCode() >= 500;

        return ! $this->vite->isRunningHot() && ! $debugPage && ! $request->is($horizon, "{$horizon}/*");
    }

    private function policy(): string
    {
        $policy = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'"],
            // Atribut style dari hasil SSR dan bilah progres Inertia perlu inline; script tetap tidak boleh.
            'style-src' => ["'self'", "'unsafe-inline'"],
            'img-src' => ["'self'", 'data:', ...$this->imageOrigins()],
            'connect-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
        ];

        return implode('; ', array_map(fn (string $name, array $sources): string => $name.' '.implode(' ', $sources), array_keys($policy), $policy));
    }

    /**
     * Dibaca dari config, bukan dari disknya: salah atur penyimpanan foto tidak boleh mematikan seluruh situs.
     *
     * @return list<string> asal foto produk (domain toko sendiri, S3, atau CDN)
     */
    private function imageOrigins(): array
    {
        $disk = (string) $this->config->get('catalog.images.disk');
        $url = parse_url((string) ($this->config->get("filesystems.disks.{$disk}.url") ?? $this->config->get("filesystems.disks.{$disk}.endpoint") ?? ''));
        if (! is_array($url) || ! isset($url['scheme'], $url['host'])) {
            return [];
        }

        return ["{$url['scheme']}://{$url['host']}".(isset($url['port']) ? ":{$url['port']}" : '')];
    }
}
