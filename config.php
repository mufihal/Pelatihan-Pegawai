<?php
// Pengaturan pemasangan. Pilih salah satu database.
return [
    'database' => 'sqlite',            // 'sqlite' = langsung jalan tanpa MySQL, 'mysql' = pakai MySQL/MariaDB
    'mysql' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'nama' => 'kompetensi_sdm',    // dibuat otomatis kalau belum ada
        'user' => 'root',
        'sandi' => '',
    ],
    'zona_waktu' => 'Asia/Jakarta',    // WITA: Asia/Makassar, WIT: Asia/Jayapura
];
