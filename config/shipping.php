<?php

// Pengiriman (FSD §6). Kredensial JNE ada di config/services.php.
return [
    // jne = API JNE (wajib di production). flat = tarif tetap khusus development, ditolak saat APP_ENV=production.
    'driver' => env('SHIPPING_DRIVER', 'jne'),

    // Berat kardus/plastik yang ditambahkan ke berat barang sebelum dibulatkan per kg.
    'packing_weight_g' => (int) env('SHIPPING_PACKING_WEIGHT_G', 100),

    // Whitelist layanan yang ditawarkan ke pembeli, dengan nama tampilan. JTR tidak dipakai di MVP.
    'services' => [
        'REG' => 'JNE Reguler',
        'YES' => 'JNE YES',
        'OKE' => 'JNE OKE',
    ],

    'tariff_cache_hours' => 12,

    // Pengirim di resi JNE (gudang toko). Wajib diisi sebelum resi bisa dibuat.
    'shipper' => [
        'name' => env('SHIPPING_SHIPPER_NAME', ''),
        'phone' => env('SHIPPING_SHIPPER_PHONE', ''),
        'address' => env('SHIPPING_SHIPPER_ADDRESS', ''),
        'city' => env('SHIPPING_SHIPPER_CITY', ''),
        'zip' => env('SHIPPING_SHIPPER_ZIP', ''),
    ],

    // Isi paket di resi. Sengaja umum agar nama barang pembeli tidak tercetak di label.
    'goods_description' => env('SHIPPING_GOODS_DESCRIPTION', 'Pakaian dan aksesori fashion'),

    // Tarif tetap per kg untuk SHIPPING_DRIVER=flat (bukan tarif JNE sungguhan).
    'flat' => [
        'REG' => ['per_kg' => 12_000, 'etd_from' => 2, 'etd_to' => 3],
        'YES' => ['per_kg' => 20_000, 'etd_from' => 1, 'etd_to' => 1],
        'OKE' => ['per_kg' => 9_000, 'etd_from' => 3, 'etd_to' => 5],
    ],
];
