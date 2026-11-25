
<?php

// config/online_sales.php
return [
    // Keterangan yang memakai alamat customer (alamat, kelurahan, kecamatan wajib diisi).
    'delivery' => 'Antar',

    // Keterangan ambil di toko. Alamat, kelurahan, dan kecamatan diisi server dengan nilai di bawah.
    'pickups' => ['Amsen PND', 'Amsen Gudang'],

    // Isi alamat, kelurahan, dan kecamatan untuk transaksi ambil di toko.
    'pickup_filled' => 'Sumbersari',
];