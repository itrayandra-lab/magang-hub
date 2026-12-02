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

    // Pengirim email per perusahaan. Kunci = nama perusahaan persis seperti di tabel companies.
    // secure: 'ssl' (port 465), 'tls' (port 587, STARTTLS), atau '' (tanpa enkripsi).
    // Isi host, pass, dan nama sesuai email hosting. config.php jangan di-commit.
    'smtp' => [
        'PT Lunaray Cahya Abadi' => [
            'nama' => 'HRD Lunaray',
            'from' => 'hrd@lunaray.id',
            'host' => '',
            'port' => 465,
            'secure' => 'ssl',
            'user' => 'hrd@lunaray.id',
            'pass' => '',
        ],
        'CV Dian Indah Abadi' => [
            'nama' => 'HRD Dian Indah Abadi',
            'from' => 'hrd@dianindahabadi.com',
            'host' => '',
            'port' => 465,
            'secure' => 'ssl',
            'user' => 'hrd@dianindahabadi.com',
            'pass' => '',
        ],
    ],

    // API WhatsApp (sendText). api_key WAJIB diisi di config.php; jangan di-commit.
    'whatsapp' => [
        'api_url' => 'https://wa.raycorpgroup.com/api/sendText',
        'api_key' => '',
        'session' => 'default',
    ],

    // Folder sementara untuk file Excel yang sedang di-import
    'upload_dir' => __DIR__ . '/storage/tmp',
];
