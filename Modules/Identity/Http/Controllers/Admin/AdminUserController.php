<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Identity\Http\Requests\AdminUserRequest;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Queries\AdminUserQuery;
use Modules\Identity\Infrastructure\Services\AdminPasswordLinks;
use Modules\Identity\Infrastructure\Services\AdminUserEditor;

/** Akun admin: daftar, tambah, dan ubah (FR-02). */
final class AdminUserController
{
    public function __construct(
        private readonly AdminUserQuery $query,
        private readonly AdminUserEditor $editor,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Identity/Admin/Users/Index', ['users' => $this->query->all((int) $request->user('admin')?->getAuthIdentifier())]);
    }

    public function create(): Response
    {
        return Inertia::render('Identity/Admin/Users/Create', ['roles' => $this->query->roles()]);
    }

    public function store(AdminUserRequest $request, AdminPasswordLinks $links): RedirectResponse
    {
        $admin = $this->editor->create($request->name(), $request->email(), $request->role());
        $links->send($admin);

        return to_route('admin.users.index')->with('flash.success', "Akun {$admin->name} dibuat. Link untuk membuat kata sandi dikirim ke {$admin->email}.");
    }

    public function edit(Request $request, AdminUser $admin): Response
    {
        return Inertia::render('Identity/Admin/Users/Edit', [
            'user' => $this->query->forEdit($admin, (int) $request->user('admin')?->getAuthIdentifier()),
            'roles' => $this->query->roles(),
        ]);
    }

    public function update(AdminUserRequest $request, AdminUser $admin): RedirectResponse
    {
        $this->editor->update($admin, (int) $request->user('admin')?->getAuthIdentifier(), $request->name(), $request->email(), $request->role());

        return to_route('admin.users.index')->with('flash.success', "Akun {$request->name()} disimpan.");
    }
}
