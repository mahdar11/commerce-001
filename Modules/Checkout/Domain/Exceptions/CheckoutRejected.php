<?php

declare(strict_types=1);

namespace Modules\Checkout\Domain\Exceptions;

use DomainException;
use Modules\Order\Domain\Contracts\Exceptions\TooManyUnpaidOrders;
use Modules\Promotion\Domain\Contracts\Exceptions\VoucherRejected;
use Modules\SharedKernel\Domain\ValueObjects\Money;

/**
 * Checkout ditolak karena aturan bisnis. Dirender sebagai error API FSD §1:
 * {message, code, errors: {field: [message]}}.
 */
final class CheckoutRejected extends DomainException
{
    private function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly string $field,
        public readonly int $status = 422,
    ) {
        parent::__construct($message);
    }

    public static function emptyCart(): self
    {
        return new self('Keranjang masih kosong.', 'CART_EMPTY', 'cart');
    }

    public static function soldOut(): self
    {
        return new self('Stok barang di keranjang sudah habis. Periksa keranjang.', 'INSUFFICIENT_STOCK', 'cart');
    }

    public static function insufficientStock(string $productName): self
    {
        return new self("Stok {$productName} tidak cukup lagi. Periksa keranjang.", 'INSUFFICIENT_STOCK', 'cart');
    }

    public static function cartChanged(): self
    {
        return new self('Ada barang di keranjang yang sudah tidak dijual. Periksa keranjang.', 'CART_CHANGED', 'cart');
    }

    /** Isi keranjang diambil checkout lain yang berjalan bersamaan. */
    public static function cartTaken(): self
    {
        return new self('Keranjang baru saja berubah atau sudah dipesan. Periksa keranjang dan halaman Pesanan.', 'CART_CHANGED', 'cart');
    }

    public static function tooManyUnpaid(TooManyUnpaidOrders $reason): self
    {
        return new self($reason->getMessage(), 'TOO_MANY_UNPAID_ORDERS', 'orders');
    }

    public static function unknownAddress(): self
    {
        return new self('Pilih alamat dari buku alamat Anda.', 'INVALID_ADDRESS', 'address_id');
    }

    public static function serviceUnavailable(): self
    {
        return new self('Layanan JNE ini tidak tersedia untuk alamat tersebut.', 'SHIPPING_SERVICE_UNAVAILABLE', 'shipping_service');
    }

    public static function voucher(VoucherRejected $reason): self
    {
        return new self($reason->getMessage(), $reason->errorCode, 'voucher_code');
    }

    public static function totalChanged(Money $total): self
    {
        return new self("Total belanja berubah menjadi {$total->format()}. Periksa lagi sebelum membayar.", 'TOTAL_CHANGED', 'expected_total', 409);
    }
}
