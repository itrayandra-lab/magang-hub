-- Migrasi untuk database yang sudah ada. Jalankan sekali di database magang_hub.
-- (Kolom companies.email_subjek/email_isi mungkin sudah ada; jika muncul error "Duplicate column", lewati baris itu.)

ALTER TABLE companies
  ADD COLUMN email_subjek VARCHAR(255) NULL,
  ADD COLUMN email_isi TEXT NULL;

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
