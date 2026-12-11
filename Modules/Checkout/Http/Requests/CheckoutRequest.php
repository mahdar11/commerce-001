<?php

declare(strict_types=1);

namespace Modules\Checkout\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body checkout hanya berisi pilihan pembeli. Harga, ongkir, diskon, dan total dari client
 * diabaikan (AC-03); expected_total hanya dibandingkan, tidak pernah dipakai.
 */
final class CheckoutRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var array<string, string> $services */
        $services = config('shipping.services', []);

        return [
            'address_id' => ['required', 'integer', 'min:1'],
            'shipping_service' => ['required', 'string', Rule::in(array_keys($services))],
            'notes' => ['nullable', 'string', 'max:500'],
            'expected_total' => ['nullable', 'integer', 'min:0'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $address = 'Pilih alamat dari buku alamat Anda.';

        return [
            'address_id.required' => $address,
            'address_id.integer' => $address,
            'address_id.min' => $address,
            'shipping_service.required' => 'Pilih layanan pengiriman.',
            'shipping_service.in' => 'Pilih layanan pengiriman.',
            'voucher_code.max' => 'Kode voucher tidak ditemukan.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ];
    }

    public function customerId(): int
    {
        return (int) $this->user('web')?->getAuthIdentifier();
    }

    public function idempotencyKey(): string
    {
        return (string) $this->header('Idempotency-Key');
    }

    public function notes(): ?string
    {
        $notes = trim((string) $this->input('notes'));

        return $notes === '' ? null : $notes;
    }

    public function expectedTotal(): ?int
    {
        return $this->filled('expected_total') ? $this->integer('expected_total') : null;
    }

    public function voucherCode(): ?string
    {
        $code = trim((string) $this->input('voucher_code'));

        return $code === '' ? null : $code;
    }

    /** Sidik jari isi request untuk Idempotency-Key: kunci sama + isi beda = 409. */
    public function fingerprint(): string
    {
        $payload = [
            'address_id' => $this->integer('address_id'),
            'expected_total' => $this->expectedTotal(),
            'notes' => $this->notes(),
            'shipping_service' => (string) $this->input('shipping_service'),
            ...($this->voucherCode() === null ? [] : ['voucher_code' => $this->voucherCode()]),
        ];
        ksort($payload);

        return hash('sha256', (string) json_encode($payload));
    }
}
