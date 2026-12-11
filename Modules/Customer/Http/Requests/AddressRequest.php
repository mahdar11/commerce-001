<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Modules\SharedKernel\Http\TextInput;
use Modules\Shipping\Domain\Contracts\ShippingLocations;

final class AddressRequest extends FormRequest
{
    /**
     * Nomor HP disimpan satu format (08xxxxxxxxxx) agar label JNE dan pencarian konsisten.
     */
    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[\s\-.()]/', '', TextInput::trimmed($this->input('phone')));
        $phone = preg_replace('/^(\+62|62)/', '0', (string) $phone);

        $this->merge(['phone' => $phone]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:30'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^08\d{7,12}$/'],
            'address_line' => ['required', 'string', 'min:5', 'max:255'],
            'shipping_location_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_numeric($value) || app(ShippingLocations::class)->find((int) $value) === null) {
                    $fail('Pilih kecamatan dari daftar.');
                }
            }],
            'postal_code' => ['required', 'regex:/^\d{5}$/'],
            'is_default' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor HP harus nomor seluler Indonesia, mis. 081234567890.',
            'postal_code.regex' => 'Kode pos harus 5 angka.',
            'address_line.min' => 'Tulis alamat lengkap: jalan, nomor rumah, RT/RW.',
        ];
    }

    /**
     * @return array{label: string, recipient_name: string, phone: string, address_line: string, shipping_location_id: int, postal_code: string}
     */
    public function addressData(): array
    {
        return [
            'label' => (string) $this->string('label')->trim(),
            'recipient_name' => (string) $this->string('recipient_name')->trim(),
            'phone' => (string) $this->input('phone'),
            'address_line' => (string) $this->string('address_line')->trim(),
            'shipping_location_id' => $this->integer('shipping_location_id'),
            'postal_code' => (string) $this->input('postal_code'),
        ];
    }

    public function makeDefault(): bool
    {
        return $this->boolean('is_default');
    }
}
