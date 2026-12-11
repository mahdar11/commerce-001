<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Services\AdminPasswordLinks;
use Modules\Identity\Infrastructure\Services\AdminUserEditor;

/** Menutup, membuka, dan memulihkan akses akun admin (FR-02). */
final class AdminAccessController
{
    public function __construct(
        private readonly AdminUserEditor $editor,
        private readonly AdminPasswordLinks $links,
    ) {}

    public function deactivate(Request $request, AdminUser $admin): RedirectResponse
    {
        $this->editor->deactivate($admin, $this->actorId($request));

        return back()->with('flash.success', "Akun {$admin->name} dinonaktifkan.");
    }

    public function activate(Request $request, AdminUser $admin): RedirectResponse
    {
        $this->editor->activate($admin, $this->actorId($request));

        return back()->with('flash.success', "Akun {$admin->name} diaktifkan lagi.");
    }

    public function resetTwoFactor(Request $request, AdminUser $admin): RedirectResponse
    {
        $this->editor->resetTwoFactor($admin, $this->actorId($request));

        return back()->with('flash.success', "2FA {$admin->name} direset. Saat masuk berikutnya, {$admin->name} memasang 2FA lagi.");
    }

    public function invite(AdminUser $admin): RedirectResponse
    {
        $this->links->send($admin);

        return back()->with('flash.success', "Link kata sandi dikirim ke {$admin->email}.");
    }

    private function actorId(Request $request): int
    {
        return (int) $request->user('admin')?->getAuthIdentifier();
    }
}
