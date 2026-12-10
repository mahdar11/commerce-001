<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cek permission RBAC untuk guard admin. Gate default memakai guard web, jadi dicek langsung di sini.
 */
final class RequireAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $admin = $request->user('admin');

        if (! $admin instanceof AdminUser || ! $admin->hasPermissionTo($permission, 'admin')) {
            abort(403);
        }

        return $next($request);
    }
}
