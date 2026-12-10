<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Database\Seeders\CatalogAttributeSeeder;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data dasar. Akun admin pertama dibuat terpisah (lihat README).
     */
    public function run(): void
    {
        $this->call([
            AdminRbacSeeder::class,
            CatalogAttributeSeeder::class,
        ]);
    }
}
