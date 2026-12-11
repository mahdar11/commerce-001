<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

/** Form akun admin. Akses dijaga middleware admin.permission:users.manage di route. */
final class AdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $admin = $this->route('admin');

        return [
            'name' => ['required', 'string', 'max:120'],
            // Kolom citext: pembandingan tidak membedakan huruf besar/kecil.
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('admin_users', 'email')->ignore($admin instanceof AdminUser ? $admin->id : null)],
            'role' => ['required', 'string', Rule::enum(AdminRole::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Isi nama.',
            'name.max' => 'Nama paling panjang 120 karakter.',
            'email.required' => 'Isi email.',
            'email.email' => 'Email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun admin lain.',
            'role.required' => 'Pilih peran.',
            'role.*' => 'Pilih salah satu peran.',
        ];
    }

    public function name(): string
    {
        return (string) $this->input('name');
    }

    public function email(): string
    {
        return (string) $this->input('email');
    }

    public function role(): AdminRole
    {
        return AdminRole::from((string) $this->input('role'));
    }
}
