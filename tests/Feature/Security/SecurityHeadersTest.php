<?php

declare(strict_types=1);

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;

beforeEach(function () {
    // Tanpa server dev Vite, seperti di production.
    Vite::useHotFile(storage_path('framework/testing/tidak-ada'));
});

/** @return array<string, list<string>> */
function cspOf(string $header): array
{
    $policy = [];
    foreach (explode(';', $header) as $directive) {
        $parts = preg_split('/\s+/', trim($directive)) ?: [];
        $policy[(string) array_shift($parts)] = $parts;
    }

    return $policy;
}

describe('security headers (T7, T14)', function () {
    it('are on every page, including errors and the admin login', function (string $path) {
        $response = $this->get($path);

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=(), payment=()');
        expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self'");
    })->with(['/', '/login', '/admin/login', '/tidak-ada']);

    it('are on API answers too', function () {
        $this->getJson('/api/v1/cart')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeaderMissing('Content-Security-Policy');
    });

    it('forbid injected scripts, framing, and foreign form targets', function () {
        $csp = cspOf((string) $this->get('/')->headers->get('Content-Security-Policy'));

        expect($csp['default-src'])->toBe(["'self'"])
            ->and($csp['script-src'])->toBe(["'self'"])
            ->and($csp['object-src'])->toBe(["'none'"])
            ->and($csp['base-uri'])->toBe(["'self'"])
            ->and($csp['form-action'])->toBe(["'self'"])
            ->and($csp['frame-ancestors'])->toBe(["'none'"]);
    });

    it('have no inline script of our own for the policy to block', function (string $path) {
        $html = (string) $this->get($path)->getContent();

        expect(preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $html))->toBe(0)
            ->and(preg_match('/\son[a-z]+\s*=\s*"/i', strip_tags($html, '<a><body><button><div><form><img><input>')))->toBe(0);
    })->with(['/', '/admin/login']);

    it('allow product photos from the image storage', function () {
        config([
            'catalog.images.disk' => 's3',
            'filesystems.disks.s3' => ['driver' => 's3', 'key' => 'k', 'secret' => 's', 'region' => 'ap-southeast-3', 'bucket' => 'toko', 'url' => 'https://cdn.toko.test/foto', 'throw' => false],
        ]);

        expect(cspOf((string) $this->get('/login')->headers->get('Content-Security-Policy'))['img-src'])->toBe(["'self'", 'data:', 'https://cdn.toko.test']);
    });

    it('stay out of the way of the Vite dev server and of debug error pages', function () {
        $hot = (string) tempnam(sys_get_temp_dir(), 'hot');
        file_put_contents($hot, 'http://localhost:5173');
        Vite::useHotFile($hot);
        $this->get('/login')->assertHeaderMissing('Content-Security-Policy')->assertHeader('X-Frame-Options', 'DENY');
        unlink($hot);
        Vite::useHotFile(storage_path('framework/testing/tidak-ada'));

        Route::get('/uji-rusak', fn () => throw new RuntimeException('rusak'));
        config(['app.debug' => true]);
        $this->get('/uji-rusak')->assertStatus(500)->assertHeaderMissing('Content-Security-Policy');
        config(['app.debug' => false]);
        $this->get('/uji-rusak')->assertStatus(500)->assertHeader('Content-Security-Policy');
    });

    it('force HTTPS only once the site is served over HTTPS', function () {
        $this->get('http://localhost/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    });

    it('leave the Horizon dashboard working', function () {
        $response = app(SecurityHeaders::class)->handle(Request::create('/admin/horizon/dashboard'), fn () => response('<html></html>', 200, ['Content-Type' => 'text/html']));

        expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
            ->and($response->headers->get('X-Frame-Options'))->toBe('DENY');
    });
});

describe('cross-site requests (T13)', function () {
    it('gets no CORS permission from any other site', function (string $path) {
        $this->withHeaders(['Origin' => 'https://situs-lain.test'])->getJson($path)->assertHeaderMissing('Access-Control-Allow-Origin');
    })->with(['/', '/api/v1/cart']);
});

describe('proxies', function () {
    it('are not believed unless listed', function () {
        Route::get('/uji-ip', fn (Request $request) => $request->ip());

        $this->get('/uji-ip', ['X-Forwarded-For' => '203.0.113.9'])->assertContent('127.0.0.1');
        config(['trustedproxy.proxies' => ['127.0.0.1']]);
        $this->get('/uji-ip', ['X-Forwarded-For' => '203.0.113.9'])->assertContent('203.0.113.9');
    });
});

it('sends cookies over HTTPS only in production', function () {
    $config = fn (string $env) => (function () use ($env): mixed {
        $previous = $_ENV['APP_ENV'] ?? null;
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = $env;
        $value = (require config_path('session.php'))['secure'];
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = $previous;

        return $value;
    })();

    expect($config('production'))->toBeTrue()->and($config('local'))->toBeNull();
});
