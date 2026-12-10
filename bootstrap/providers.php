<?php

use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;
use Modules\Catalog\Providers\CatalogServiceProvider;
use Modules\Customer\Providers\CustomerServiceProvider;
use Modules\Identity\Providers\IdentityServiceProvider;
use Modules\Inventory\Providers\InventoryServiceProvider;

return [
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    CatalogServiceProvider::class,
    CustomerServiceProvider::class,
    IdentityServiceProvider::class,
    InventoryServiceProvider::class,
];
