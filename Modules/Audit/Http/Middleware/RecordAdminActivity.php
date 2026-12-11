<?php

declare(strict_types=1);

namespace Modules\Audit\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\ViewErrorBag;
use Modules\Audit\Infrastructure\Models\ActivityLog;
use Modules\Audit\Infrastructure\Recording\InputSanitizer;
use Modules\Audit\Infrastructure\Recording\RequestAuditTrail;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * FR-20 / FSD §8: setiap aksi tulis di panel admin tercatat (siapa, apa, objek, input, hasil, IP,
 * kapan). Dipasang di grup web dan hanya bekerja untuk POST/PUT/PATCH/DELETE ke /admin, sehingga
 * fitur admin baru ikut tercatat tanpa perlu diingat satu per satu.
 */
final class RecordAdminActivity
{
    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(
        private readonly InputSanitizer $sanitizer,
        private readonly RequestAuditTrail $trail,
        private readonly LoggerInterface $log,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), self::WRITE_METHODS, true) || ! $request->is('admin', 'admin/*')) {
            return $next($request);
        }

        $this->trail->pull(); // sisa dari luar request admin tidak ikut tercatat
        // Diambil sebelum dan sesudah: logout menghapus admin dari sesi, login baru mengisinya.
        $before = $request->user('admin')?->getAuthIdentifier();
        $input = $this->sanitizer->clean($request->all(), $request->is('admin/two-factor-challenge', 'admin/user/*two-factor*'));

        $response = $next($request);

        try {
            $this->record($request, $response, $input, $before);
        } catch (Throwable $e) {
            // Aksinya sudah terjadi; gagal mencatat tidak boleh mengubah jawaban ke admin.
            $this->log->error('Audit log gagal dicatat', ['event' => $request->route()?->getName(), 'exception' => $e::class]);
            report($e);
        }

        return $response;
    }

    /** @param array<mixed> $input */
    private function record(Request $request, Response $response, array $input, mixed $before): void
    {
        $route = $request->route();
        $causer = $request->user('admin')?->getAuthIdentifier() ?? $before;
        [$subjectType, $subjectId] = $route instanceof Route ? $this->subject($route) : [null, null];
        $errors = $this->errorFields($request);

        $outcome = $this->outcome($response, $errors);
        $properties = ['outcome' => $outcome, 'status' => $response->getStatusCode(), 'input' => $input];
        if ($errors !== []) {
            $properties['errors'] = $errors;
        }
        // Perubahan dari aksi yang gagal sudah di-rollback; jangan sampai tercatat seolah terjadi.
        $changes = $this->trail->pull();
        if ($outcome === 'success' && $changes !== []) {
            $properties['changes'] = $changes;
        }

        ActivityLog::create([
            'causer_type' => $causer === null ? null : 'admin',
            'causer_id' => $causer === null ? null : (int) $causer,
            'event' => mb_substr($route?->getName() ?? $request->getMethod().' '.$request->path(), 0, 120),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'properties' => $properties,
            'ip_address' => $request->ip(),
        ]);
    }

    /** @param list<string> $errors */
    private function outcome(Response $response, array $errors): string
    {
        $status = $response->getStatusCode();

        return match (true) {
            in_array($status, [401, 403, 419], true) => 'denied',
            $status >= 500 => 'error',
            $status >= 400 || $errors !== [] => 'rejected',
            default => 'success',
        };
    }

    /** @return array{0: string|null, 1: string|null} parameter route pertama sebagai objek aksi */
    private function subject(Route $route): array
    {
        foreach ($route->parameters() as $name => $value) {
            $id = match (true) {
                is_object($value) && method_exists($value, 'getRouteKey') => $value->getRouteKey(),
                default => $value,
            };

            return is_scalar($id) ? [mb_substr($name, 0, 64), mb_substr((string) $id, 0, 64)] : [mb_substr($name, 0, 64), null];
        }

        return [null, null];
    }

    /** @return list<string> nama field yang ditolak validasi di request ini (bukan pesannya) */
    private function errorFields(Request $request): array
    {
        if (! $request->hasSession()) {
            return [];
        }
        $session = $request->session();
        $flashedNow = $session->get('_flash.new', []);
        $bag = $session->get('errors');
        if (! is_array($flashedNow) || ! in_array('errors', $flashedNow, true) || ! $bag instanceof ViewErrorBag) {
            return [];
        }

        return array_values(array_unique(array_map(
            fn (mixed $key) => (string) $key,
            $bag->getBag('default')->keys(),
        )));
    }
}
