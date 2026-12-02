<?php
/**
 * Membuat database, tabel, dan data awal (dua perusahaan + posisi magang).
 * Aman dijalankan berulang (IF NOT EXISTS / INSERT IGNORE).
 * Jalankan lewat browser (/install.php) atau: php install.php
 */
$cfg = require __DIR__ . '/config.php';
$d = $cfg['db'];
header('Content-Type: text/plain; charset=utf-8');

$pdo = new PDO("mysql:host={$d['host']};port={$d['port']};charset={$d['charset']}", $d['user'], $d['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$d['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$d['name']}`");

$opt = "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$ddl = [
"CREATE TABLE IF NOT EXISTS companies (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    ambang_admin DECIMAL(4,2) NOT NULL DEFAULT 7.00,
    email_subjek VARCHAR(255) NULL,
    email_isi TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_company_nama (nama)
) $opt",

"CREATE TABLE IF NOT EXISTS posisi (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id INT UNSIGNED NOT NULL,
    nama VARCHAR(150) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_posisi (company_id, nama),
    CONSTRAINT fk_posisi_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) $opt",

"CREATE TABLE IF NOT EXISTS panelis (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    posisi_id INT UNSIGNED NOT NULL,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_panelis_posisi FOREIGN KEY (posisi_id) REFERENCES posisi(id) ON DELETE CASCADE
) $opt",

"CREATE TABLE IF NOT EXISTS candidates (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id INT UNSIGNED NOT NULL,
    posisi_id INT UNSIGNED NOT NULL,
    posisi_asal VARCHAR(191) NOT NULL,
    cand_key VARCHAR(255) NOT NULL,
    nama VARCHAR(191) NOT NULL,
    ipk VARCHAR(20) NULL,
    jenjang VARCHAR(50) NULL,
    prodi TEXT NULL,
    univ TEXT NULL,
    telp VARCHAR(50) NULL,
    email VARCHAR(191) NULL,
    alamat TEXT NULL,
    pengalaman TEXT NULL,
    disabilitas TEXT NULL,
    waktu_melamar VARCHAR(50) NULL,
    link_cv TEXT NULL,
    tahap ENUM('administrasi','psikotes','wawancara','diterima','ditolak') NOT NULL DEFAULT 'administrasi',
    psikotes_token CHAR(32) NULL,
    psikotes_nilai DECIMAL(5,2) NULL,
    psikotes_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cand_key (cand_key),
    UNIQUE KEY uq_psikotes_token (psikotes_token),
    CONSTRAINT fk_cand_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_cand_posisi FOREIGN KEY (posisi_id) REFERENCES posisi(id) ON DELETE RESTRICT
) $opt",

// Penilaian administrasi: skala 1–10 per panelis
"CREATE TABLE IF NOT EXISTS nilai_administrasi (
    candidate_id INT UNSIGNED NOT NULL,
    panelis_id INT UNSIGNED NOT NULL,
    nilai TINYINT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (candidate_id, panelis_id),
    CONSTRAINT fk_na_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    CONSTRAINT fk_na_panelis FOREIGN KEY (panelis_id) REFERENCES panelis(id) ON DELETE CASCADE
) $opt",

// Penilaian wawancara: skala 1–10 per panelis
"CREATE TABLE IF NOT EXISTS nilai_wawancara (
    candidate_id INT UNSIGNED NOT NULL,
    panelis_id INT UNSIGNED NOT NULL,
    nilai TINYINT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (candidate_id, panelis_id),
    CONSTRAINT fk_nw_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    CONSTRAINT fk_nw_panelis FOREIGN KEY (panelis_id) REFERENCES panelis(id) ON DELETE CASCADE
) $opt",
"CREATE TABLE IF NOT EXISTS email_batch (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id INT UNSIGNED NOT NULL,
    subjek VARCHAR(255) NOT NULL,
    isi TEXT NOT NULL,
    total INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_eb_company (company_id),
    CONSTRAINT fk_eb_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) $opt",

"CREATE TABLE IF NOT EXISTS email_penerima (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    batch_id INT UNSIGNED NOT NULL,
    email VARCHAR(191) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    status ENUM('antre','terkirim','gagal') NOT NULL DEFAULT 'antre',
    error VARCHAR(500) NULL,
    dikirim_at TIMESTAMP NULL,
    KEY idx_ep_batch_status (batch_id, status),
    CONSTRAINT fk_ep_batch FOREIGN KEY (batch_id) REFERENCES email_batch(id) ON DELETE CASCADE
) $opt",
];
foreach ($ddl as $sql) {
    $pdo->exec($sql);
}

// Data awal: dua perusahaan dengan tiga posisi magang (bisa diubah di aplikasi)
$companies = ['CV Dian Indah Abadi', 'PT Lunaray Cahya Abadi'];
$posisi = ['Konten Kreator', 'Produksi', 'Marketing'];
$insC = $pdo->prepare("INSERT IGNORE INTO companies (nama) VALUES (?)");
$insP = $pdo->prepare("INSERT IGNORE INTO posisi (company_id, nama) SELECT id, ? FROM companies WHERE nama = ?");
foreach ($companies as $c) {
    $insC->execute([$c]);
    foreach ($posisi as $p) {
        $insP->execute([$p, $c]);
    }
}

if (!is_dir($cfg['upload_dir'])) {
    mkdir($cfg['upload_dir'], 0777, true);
}

echo "Database '{$d['name']}' siap.\n";
echo "Perusahaan: " . implode(', ', $companies) . "\n";
echo "Buka index.php untuk mulai.\n";
