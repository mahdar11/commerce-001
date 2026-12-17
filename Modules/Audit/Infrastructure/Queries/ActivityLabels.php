<?php

declare(strict_types=1);

namespace Modules\Audit\Infrastructure\Queries;

/** Nama aksi dan area yang mudah dibaca untuk halaman audit. Route yang belum dikenal tampil apa adanya. */
final class ActivityLabels
{
    /** area => [label, awalan nama route] */
    public const AREAS = [
        'account' => ['Akun admin', ['login', 'logout', 'two-factor', 'password', 'admin.password.']],
        'users' => ['Pengguna', ['admin.users.']],
        'orders' => ['Pesanan', ['admin.orders.']],
        'inventory' => ['Stok', ['admin.inventory.']],
        'catalog' => ['Katalog', ['admin.catalog.']],
        'resellers' => ['Reseller', ['admin.resellers.']],
        'vouchers' => ['Voucher', ['admin.vouchers.']],
        'cms' => ['Konten', ['admin.cms.']],
        'queues' => ['Antrean', ['horizon.']],
    ];

    private const EVENTS = [
        'login.store' => 'Masuk',
        'logout' => 'Keluar',
        'two-factor.login.store' => 'Verifikasi 2FA saat masuk',
        'two-factor.enable' => 'Aktifkan 2FA',
        'two-factor.disable' => 'Nonaktifkan 2FA',
        'two-factor.confirm' => 'Konfirmasi 2FA',
        'two-factor.regenerate-recovery-codes' => 'Buat ulang kode pemulihan 2FA',
        'password.confirm.store' => 'Konfirmasi password',
        'admin.password.store' => 'Buat kata sandi lewat link email',
        'admin.users.store' => 'Tambah akun admin',
        'admin.users.update' => 'Ubah akun admin',
        'admin.users.deactivate' => 'Nonaktifkan akun admin',
        'admin.users.activate' => 'Aktifkan akun admin',
        'admin.users.reset-two-factor' => 'Reset 2FA akun admin',
        'admin.users.invite' => 'Kirim link kata sandi admin',
        'admin.orders.process' => 'Mulai proses pesanan',
        'admin.orders.ship' => 'Tandai diserahkan ke JNE',
        'admin.orders.awb' => 'Input resi manual',
        'admin.orders.cancel' => 'Batalkan pesanan',
        'admin.orders.complete' => 'Tandai pesanan selesai',
        'admin.orders.labels' => 'Cetak label massal',
        'admin.inventory.receive' => 'Barang masuk',
        'admin.inventory.adjust' => 'Stock opname',
        'admin.catalog.products.store' => 'Tambah produk',
        'admin.catalog.products.update' => 'Ubah produk',
        'admin.catalog.products.activate' => 'Aktifkan produk',
        'admin.catalog.products.deactivate' => 'Nonaktifkan produk',
        'admin.catalog.products.variants.store' => 'Tambah varian',
        'admin.catalog.variants.update' => 'Ubah varian',
        'admin.catalog.variants.destroy' => 'Hapus varian',
        'admin.catalog.products.group-prices.update' => 'Ubah harga reseller',
        'admin.catalog.products.images.store' => 'Unggah foto produk',
        'admin.catalog.products.images.reorder' => 'Urutkan foto produk',
        'admin.catalog.images.update' => 'Ubah foto produk',
        'admin.catalog.images.destroy' => 'Hapus foto produk',
        'admin.catalog.categories.store' => 'Tambah kategori',
        'admin.catalog.categories.update' => 'Ubah kategori',
        'admin.catalog.categories.destroy' => 'Hapus kategori',
        'admin.cms.pages.store' => 'Tambah halaman',
        'admin.cms.pages.update' => 'Ubah halaman',
        'admin.cms.pages.destroy' => 'Hapus halaman',
        'admin.cms.banners.store' => 'Tambah banner',
        'admin.cms.banners.update' => 'Ubah banner',
        'admin.cms.banners.destroy' => 'Hapus banner',
        'admin.catalog.brands.store' => 'Tambah brand',
        'admin.catalog.brands.update' => 'Ubah brand',
        'admin.catalog.brands.destroy' => 'Hapus brand',
        'admin.catalog.tags.store' => 'Tambah tag',
        'admin.catalog.tags.update' => 'Ubah tag',
        'admin.catalog.tags.destroy' => 'Hapus tag',
        'admin.catalog.size-charts.store' => 'Tambah size chart',
        'admin.catalog.size-charts.update' => 'Ubah size chart',
        'admin.catalog.size-charts.destroy' => 'Hapus size chart',
        'admin.catalog.attributes.values.store' => 'Tambah nilai atribut',
        'admin.catalog.attribute-values.update' => 'Ubah nilai atribut',
        'admin.catalog.attribute-values.destroy' => 'Hapus nilai atribut',
        'admin.vouchers.store' => 'Tambah voucher',
        'admin.vouchers.update' => 'Ubah voucher',
        'admin.vouchers.destroy' => 'Hapus voucher',
        'admin.resellers.approve' => 'Setujui reseller',
        'admin.resellers.reject' => 'Tolak reseller',
        'admin.resellers.revoke' => 'Cabut status reseller',
        'horizon.retry-jobs.show' => 'Ulangi job antrean',
        'horizon.jobs-batches.retry' => 'Ulangi kelompok job antrean',
        'horizon.monitoring.store' => 'Pantau tag antrean',
        'horizon.monitoring-tag.destroy' => 'Berhenti memantau tag antrean',
    ];

    public static function has(string $event): bool
    {
        return isset(self::EVENTS[$event]);
    }

    public static function event(string $event): string
    {
        return self::EVENTS[$event] ?? $event;
    }

    public static function area(string $event): ?string
    {
        $key = self::areaKey($event);

        return $key === null ? null : self::AREAS[$key][0];
    }

    public static function areaKey(string $event): ?string
    {
        foreach (self::AREAS as $key => [, $prefixes]) {
            foreach ($prefixes as $prefix) {
                if (str_starts_with($event, $prefix)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /** Halaman admin untuk objek aksi, bila ada. */
    public static function subjectUrl(?string $type, ?string $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return match ($type) {
            'order' => "/admin/orders/{$id}",
            'variant' => "/admin/inventory/{$id}",
            'admin' => "/admin/users/{$id}/edit",
            'product' => "/admin/products/{$id}/edit",
            default => null,
        };
    }
}
