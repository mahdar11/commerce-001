<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Enums;

/**
 * Permission panel admin. Nilai string dipakai sebagai nama di spatie/laravel-permission.
 */
enum AdminPermission: string
{
    case Access = 'admin.access';
    case CatalogManage = 'catalog.manage';
    case CatalogPrice = 'catalog.price';
    case InventoryAdjust = 'inventory.adjust';
    case OrdersView = 'orders.view';
    case OrdersProcess = 'orders.process';
    case OrdersCancel = 'orders.cancel';
    /** Pesanan milik akun yang sudah dihapus (NFR-10). */
    case OrdersArchive = 'orders.archive';
    case ShippingLabel = 'shipping.label';
    case ShippingManualAwb = 'shipping.manual_awb';
    case VouchersManage = 'vouchers.manage';
    case CmsManage = 'cms.manage';
    case ReportsView = 'reports.view';
    case ReportsExport = 'reports.export';
    case UsersManage = 'users.manage';
    case AuditView = 'audit.view';
    case IntegrationsManage = 'settings.integrations';
    case ResellersApprove = 'resellers.approve';
    case ResellersPrice = 'resellers.price';
}
