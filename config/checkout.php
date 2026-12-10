<?php

// Checkout (FSD §3, §4).
return [
    // Batas waktu bayar; sama dengan invoice_duration Xendit (3600 detik).
    'payment_ttl_minutes' => 60,

    // Reservasi stok berlaku lebih lama dari batas bayar. Pelepasan normal lewat order kedaluwarsa
    // (orders:expire-unpaid); inventory:release-expired hanya jaring pengaman.
    'reservation_grace_minutes' => 30,

    // Idempotency-Key disimpan 24 jam (ERD idempotency_keys).
    'idempotency_ttl_hours' => 24,
];
