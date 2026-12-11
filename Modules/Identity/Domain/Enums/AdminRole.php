<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Enums;

/**
 * Peran admin sesuai matriks RBAC di FSD §8.
 */
enum AdminRole: string
{
    case SuperAdmin = 'super-admin';
    case CatalogAdmin = 'catalog-admin';
    case OrderAdmin = 'order-admin';
    case WarehouseStaff = 'warehouse-staff';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::CatalogAdmin => 'Admin Katalog',
            self::OrderAdmin => 'Admin Order/CS',
            self::WarehouseStaff => 'Staf Gudang',
        };
    }

    /** Ringkasan hak akses untuk form akun admin. */
    public function summary(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Semua menu, termasuk voucher, akun admin, dan audit log.',
            self::CatalogAdmin => 'Produk, harga, banner, dan halaman.',
            self::OrderAdmin => 'Pesanan, pengiriman, persetujuan reseller, dan laporan.',
            self::WarehouseStaff => 'Stok, lihat pesanan, dan cetak label.',
        };
    }

    /**
     * @return list<AdminPermission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => AdminPermission::cases(),
            self::CatalogAdmin => [
                AdminPermission::Access,
                AdminPermission::CatalogManage,
                AdminPermission::CatalogPrice,
                AdminPermission::CmsManage,
                AdminPermission::ResellersPrice,
            ],
            self::OrderAdmin => [
                AdminPermission::Access,
                AdminPermission::OrdersView,
                AdminPermission::OrdersProcess,
                AdminPermission::OrdersCancel,
                AdminPermission::ShippingLabel,
                AdminPermission::ShippingManualAwb,
                AdminPermission::ResellersApprove,
                AdminPermission::ReportsView,
            ],
            self::WarehouseStaff => [
                AdminPermission::Access,
                AdminPermission::InventoryAdjust,
                AdminPermission::OrdersView,
                AdminPermission::ShippingLabel,
            ],
        };
    }
}
