<?php

// Order (FSD §7).
return [
    // Order belum dibayar baru dikedaluwarsakan sekian menit setelah batas bayar, memberi waktu
    // callback Xendit yang terlambat untuk pembayaran di detik-detik terakhir.
    'expire_grace_minutes' => 5,
];
