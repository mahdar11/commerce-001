<?php

// Order (FSD §7).
return [
    // Order belum dibayar baru dikedaluwarsakan sekian menit setelah batas bayar, memberi waktu
    // callback Xendit yang terlambat untuk pembayaran di detik-detik terakhir.
    'expire_grace_minutes' => 5,

    // Bila Xendit sudah mengabarkan pembayaran tetapi belum selesai diproses, order dibiarkan terbuka
    // sampai sekian menit setelah batas bayar. Harus kurang dari checkout.reservation_grace_minutes.
    'expire_hold_minutes' => 25,

    // Pesanan belum dibayar menahan stok; pembeli yang sudah punya sebanyak ini tidak bisa memesan lagi.
    'max_unpaid_per_customer' => 3,

    // FSD §6: order diterima lebih dari sekian hari tanpa komplain (tidak ditahan CS) menjadi selesai.
    'auto_complete_days' => 3,
];
