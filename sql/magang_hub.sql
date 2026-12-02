-- ============================================================
-- Database: magang_hub
-- Struktur tabel + data awal (perusahaan & posisi magang).
-- Tidak berisi data kandidat maupun nilai.
-- Cara import: jalankan seluruh file ini di aplikasi database Anda
-- (DBeaver / HeidiSQL / Navicat / phpMyAdmin → Import / Run SQL).
-- ============================================================

CREATE DATABASE IF NOT EXISTS magang_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE magang_hub;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- Perusahaan ----------
CREATE TABLE IF NOT EXISTS companies (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    ambang_admin DECIMAL(4,2) NOT NULL DEFAULT 7.00,
    email_subjek VARCHAR(255) NULL,
    email_isi TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_company_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Posisi magang per perusahaan ----------
CREATE TABLE IF NOT EXISTS posisi (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id INT UNSIGNED NOT NULL,
    nama VARCHAR(150) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_posisi (company_id, nama),
    CONSTRAINT fk_posisi_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Panelis per posisi ----------
CREATE TABLE IF NOT EXISTS panelis (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    posisi_id INT UNSIGNED NOT NULL,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_panelis_posisi FOREIGN KEY (posisi_id) REFERENCES posisi(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Kandidat ----------
CREATE TABLE IF NOT EXISTS candidates (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Penilaian administrasi (skala 1–10 per panelis) ----------
CREATE TABLE IF NOT EXISTS nilai_administrasi (
    candidate_id INT UNSIGNED NOT NULL,
    panelis_id INT UNSIGNED NOT NULL,
    nilai TINYINT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (candidate_id, panelis_id),
    CONSTRAINT fk_na_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    CONSTRAINT fk_na_panelis FOREIGN KEY (panelis_id) REFERENCES panelis(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Penilaian wawancara (skala 1–10 per panelis) ----------
CREATE TABLE IF NOT EXISTS nilai_wawancara (
    candidate_id INT UNSIGNED NOT NULL,
    panelis_id INT UNSIGNED NOT NULL,
    nilai TINYINT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (candidate_id, panelis_id),
    CONSTRAINT fk_nw_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    CONSTRAINT fk_nw_panelis FOREIGN KEY (panelis_id) REFERENCES panelis(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Pengiriman email per batch (potongan 50) ----------
CREATE TABLE IF NOT EXISTS email_batch (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id INT UNSIGNED NOT NULL,
    subjek VARCHAR(255) NOT NULL,
    isi TEXT NOT NULL,
    total INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_eb_company (company_id),
    CONSTRAINT fk_eb_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_penerima (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    batch_id INT UNSIGNED NOT NULL,
    email VARCHAR(191) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    status ENUM('antre','terkirim','gagal') NOT NULL DEFAULT 'antre',
    error VARCHAR(500) NULL,
    dikirim_at TIMESTAMP NULL,
    KEY idx_ep_batch_status (batch_id, status),
    CONSTRAINT fk_ep_batch FOREIGN KEY (batch_id) REFERENCES email_batch(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Data awal: dua perusahaan dengan tiga posisi magang ----------
INSERT IGNORE INTO companies (nama) VALUES
    ('CV Dian Indah Abadi'),
    ('PT Lunaray Cahya Abadi');

INSERT IGNORE INTO posisi (company_id, nama)
SELECT c.id, p.nama
FROM companies c
CROSS JOIN (
    SELECT 'Konten Kreator' AS nama
    UNION ALL SELECT 'Produksi'
    UNION ALL SELECT 'Marketing'
) p
WHERE c.nama IN ('CV Dian Indah Abadi', 'PT Lunaray Cahya Abadi');
