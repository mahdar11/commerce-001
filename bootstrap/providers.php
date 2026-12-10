<?php

use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;
use Modules\Cart\Providers\CartServiceProvider;
use Modules\Catalog\Providers\CatalogServiceProvider;
use Modules\Customer\Providers\CustomerServiceProvider;
use Modules\Identity\Providers\IdentityServiceProvider;
use Modules\Inventory\Providers\InventoryServiceProvider;
use Modules\Shipping\Providers\ShippingServiceProvider;

return [
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    CartServiceProvider::class,
    CatalogServiceProvider::class,
    CustomerServiceProvider::class,
    IdentityServiceProvider::class,
    InventoryServiceProvider::class,
    ShippingServiceProvider::class,
];
