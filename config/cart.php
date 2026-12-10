<?php

// Keranjang (FSD §3). Batas qty per baris juga dijaga CHECK di DB (1..10).
return [
    'max_qty_per_item' => 10,
    'max_lines' => 50,
    'guest_ttl_days' => 30,
    'cookie' => 'cart_token',
];
