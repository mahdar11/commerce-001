<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ResellerApplicationRequest extends FormRequest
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
        return [
            'store_name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            // Hanya http/https: link ini dibuka admin, jadi skema lain (javascript:) ditolak.
            'store_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'monthly_estimate' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'store_url.url' => 'Link toko harus diawali http:// atau https://.',
            'monthly_estimate.min' => 'Perkiraan pembelian minimal 1 pcs per bulan.',
        ];
    }

    /**
     * Hanya field form yang dipakai; status atau grup dari klien diabaikan.
     *
     * @return array{store_name: string, city: string, store_url: string|null, monthly_estimate: int|null}
     */
    public function applicationData(): array
    {
        return [
            'store_name' => (string) $this->input('store_name'),
            'city' => (string) $this->input('city'),
            'store_url' => $this->filled('store_url') ? (string) $this->input('store_url') : null,
            'monthly_estimate' => $this->filled('monthly_estimate') ? (int) $this->input('monthly_estimate') : null,
        ];
    }
}
