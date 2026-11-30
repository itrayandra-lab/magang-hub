<?php
declare(strict_types=1);

/** Pemetaan header kolom Excel ke kolom tabel candidates. */
const COL_MAP = [
    'Nama' => 'nama',
    'IPK' => 'ipk',
    'Jenjang' => 'jenjang',
    'Program Studi' => 'prodi',
    'Nama Universitas' => 'univ',
    'Telepon' => 'telp',
    'Email' => 'email',
    'Alamat Domisili' => 'alamat',
    'Pengalaman Kerja' => 'pengalaman',
    'Disabilitas' => 'disabilitas',
    'Waktu Melamar' => 'waktu_melamar',
    'Link CV' => 'link_cv',
];

/** Daftar posisi asal (kolom "Posisi" di Excel) beserta jumlah baris masing-masing. */
function import_preview(string $path): array
{
    $rows = xlsx_read($path);
    $posisi = [];
    foreach ($rows as $r) {
        $raw = trim((string)($r['Posisi'] ?? ''));
        if ($raw === '') {
            $raw = '(kosong)';
        }
        $posisi[$raw] = ($posisi[$raw] ?? 0) + 1;
    }
    return ['total' => count($rows), 'posisi' => $posisi];
}

/** Tebak posisi magang dari teks posisi asal (hanya saran, admin tetap memilih). */
function suggest_posisi(string $raw, array $posisiList): ?int
{
    $r = mb_strtolower($raw);
    $kw = [
        'konten kreator' => ['content', 'kreator', 'konten'],
        'produksi' => ['production', 'produksi'],
        'marketing' => ['market'],
    ];
    foreach ($posisiList as $p) {
        $nama = mb_strtolower($p['nama']);
        foreach ($kw[$nama] ?? [$nama] as $k) {
            if (mb_strpos($r, $k) !== false) {
                return (int)$p['id'];
            }
        }
    }
    return null;
}

/**
 * Import file Excel untuk satu perusahaan.
 * $map = [posisi_asal => posisi_id]; baris dengan posisi tanpa pemetaan dilewati.
 * Upsert berdasarkan cand_key. Tahap, token, dan nilai TIDAK ikut ditimpa.
 * Kandidat lama yang tidak ada di file dibiarkan.
 */
function import_peserta(string $path, int $cid, array $map): array
{
    $validPos = array_map('intval', array_column(q("SELECT id FROM posisi WHERE company_id = ?", [$cid]), 'id'));
    $rows = xlsx_read($path);

    $known = array_flip(array_column(q("SELECT cand_key FROM candidates WHERE company_id = ?", [$cid]), 'cand_key'));
    $before = $known;
    $inFile = [];
    $stats = ['diimpor' => 0, 'baru' => 0, 'diperbarui' => 0, 'dilewati_kosong' => 0, 'dilewati_posisi' => 0];

    $sql = "INSERT INTO candidates
                (company_id, posisi_id, posisi_asal, cand_key, nama, ipk, jenjang, prodi, univ, telp, email,
                 alamat, pengalaman, disabilitas, waktu_melamar, link_cv)
            VALUES
                (:company_id, :posisi_id, :posisi_asal, :cand_key, :nama, :ipk, :jenjang, :prodi, :univ, :telp, :email,
                 :alamat, :pengalaman, :disabilitas, :waktu_melamar, :link_cv)
            ON DUPLICATE KEY UPDATE
                posisi_id = VALUES(posisi_id), posisi_asal = VALUES(posisi_asal), nama = VALUES(nama),
                ipk = VALUES(ipk), jenjang = VALUES(jenjang), prodi = VALUES(prodi), univ = VALUES(univ),
                telp = VALUES(telp), email = VALUES(email), alamat = VALUES(alamat),
                pengalaman = VALUES(pengalaman), disabilitas = VALUES(disabilitas),
                waktu_melamar = VALUES(waktu_melamar), link_cv = VALUES(link_cv)";
    $stmt = db()->prepare($sql);

    db()->beginTransaction();
    try {
        foreach ($rows as $r) {
            $raw = trim((string)($r['Posisi'] ?? ''));
            if ($raw === '') {
                $raw = '(kosong)';
            }
            $d = [];
            foreach (COL_MAP as $header => $col) {
                $d[$col] = trim((string)($r[$header] ?? ''));
            }
            if ($d['nama'] === '') {
                $stats['dilewati_kosong']++;
                continue;
            }
            $pid = (int)($map[$raw] ?? 0);
            if (!$pid || !in_array($pid, $validPos, true)) {
                $stats['dilewati_posisi']++;
                continue;
            }

            $key = $cid . '|' . mb_strtolower($d['email'] !== '' ? $d['email'] : $d['nama']) . '|' . mb_strtolower($raw);
            isset($known[$key]) ? $stats['diperbarui']++ : $stats['baru']++;
            $known[$key] = 1;
            $inFile[$key] = true;

            $stmt->execute([
                'company_id' => $cid,
                'posisi_id' => $pid,
                'posisi_asal' => $raw,
                'cand_key' => $key,
            ] + $d);
            $stats['diimpor']++;
        }
        db()->commit();
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }

    $stats['tidak_di_file'] = count(array_diff_key($before, $inFile));
    return $stats;
}
