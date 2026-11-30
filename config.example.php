<?php
// Konfigurasi aplikasi. Sesuaikan dengan environment Anda.
return [
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'magang_hub',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // URL halaman sistem psikotes. Link dikirim ke kandidat: {psikotes_url}?token=...
    // Ganti dengan alamat sistem psikotes setelah dibuat.
    'psikotes_url' => 'http://localhost:8000/psikotes/mulai',

    // Kunci rahasia untuk sistem psikotes saat mengirim nilai ke psikotes_api.php
    // (header X-API-Key). WAJIB diganti sebelum dipakai.
    'psikotes_api_key' => 'ganti-dengan-kunci-rahasia',

    // Folder sementara untuk file Excel yang sedang di-import
    'upload_dir' => __DIR__ . '/storage/tmp',
];
