<?php

return [

    /*
    | Foto produk (FR-05, threat model T11). Produksi memakai disk S3 (CATALOG_IMAGE_DISK=s3);
    | lokal memakai disk "public". Semua foto di-re-encode ke WebP sebelum disimpan.
    */
    'images' => [
        'disk' => env('CATALOG_IMAGE_DISK', 'public'),
        'max_kilobytes' => 5120,
        // Batas piksel dicek dari header sebelum decode, untuk mencegah "decompression bomb".
        // GD memakai ±4 byte per piksel, jadi 16 MP ≈ 64 MB memori.
        'max_pixels' => 16_000_000,
        'max_edge' => 2000,
        'quality' => 85,
        // Versi kecil untuk kartu, kategori, dan keranjang: tajam di layar retina, sekitar seperempat ukuran foto penuh.
        'thumb_edge' => 1000,
        'thumb_quality' => 75,
    ],

];
