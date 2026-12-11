<?php

use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;
use Modules\Audit\Providers\AuditServiceProvider;
use Modules\Cart\Providers\CartServiceProvider;
use Modules\Catalog\Providers\CatalogServiceProvider;
use Modules\Checkout\Providers\CheckoutServiceProvider;
use Modules\Cms\Providers\CmsServiceProvider;
use Modules\Customer\Providers\CustomerServiceProvider;
use Modules\Identity\Providers\IdentityServiceProvider;
use Modules\Inventory\Providers\InventoryServiceProvider;
use Modules\Notification\Providers\NotificationServiceProvider;
use Modules\Order\Providers\OrderServiceProvider;
use Modules\Payment\Providers\PaymentServiceProvider;
use Modules\Promotion\Providers\PromotionServiceProvider;
use Modules\Report\Providers\ReportServiceProvider;
use Modules\Shipping\Providers\ShippingServiceProvider;

return [
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    AuditServiceProvider::class,
    CartServiceProvider::class,
    CatalogServiceProvider::class,
    CheckoutServiceProvider::class,
    CmsServiceProvider::class,
    CustomerServiceProvider::class,
    IdentityServiceProvider::class,
    InventoryServiceProvider::class,
    NotificationServiceProvider::class,
    OrderServiceProvider::class,
    PaymentServiceProvider::class,
    PromotionServiceProvider::class,
    ReportServiceProvider::class,
    ShippingServiceProvider::class,
];
