<?php
require __DIR__ . '/bootstrap.php';

$ajax = ($_POST['ajax'] ?? '') === '1';
$back = (string)($_POST['back'] ?? 'index.php');
$boleh = ['index.php', 'company.php', 'panelis.php', 'import.php'];
$backOk = false;
foreach ($boleh as $b) {
    if (str_starts_with($back, $b)) {
        $backOk = true;
    }
}
if (!$backOk) {
    $back = 'index.php'; // cegah open redirect
}

function reply(bool $ok, string $msg, array $extra = []): never
{
    global $ajax, $back;
    if ($ajax) {
        json_out(['ok' => $ok, 'message' => $msg] + $extra);
    }
    flash($msg, $ok ? 'ok' : 'err');
    redirect($back);
}

function str_post(string $k): string
{
    return trim((string)($_POST[$k] ?? ''));
}

function int_post(string $k): int
{
    return (int)($_POST[$k] ?? 0);
}

function posisi_milik(int $posisiId, int $cid): bool
{
    return (bool)q1("SELECT 1 FROM posisi WHERE id = ? AND company_id = ?", [$posisiId, $cid]);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Metode tidak diizinkan.');
    }
    $action = str_post('action');
    $cid = int_post('company');

    switch ($action) {
        case 'company_create': {
            $nama = str_post('nama');
            if ($nama === '') {
                throw new InvalidArgumentException('Nama perusahaan wajib diisi.');
            }
            ex("INSERT INTO companies (nama) VALUES (?)", [$nama]);
            reply(true, 'Perusahaan ditambahkan.');
        }

        case 'ambang': {
            need_company($cid);
            $v = parse_skala($_POST['ambang'] ?? '', 1, 10, false);
            if ($v === null) {
                throw new InvalidArgumentException('Ambang wajib diisi.');
            }
            ex("UPDATE companies SET ambang_admin = ? WHERE id = ?", [$v, $cid]);
            reply(true, 'Ambang rekomendasi disimpan.');
        }

        case 'posisi_add': {
            need_company($cid);
            $nama = str_post('nama');
            if ($nama === '') {
                throw new InvalidArgumentException('Nama posisi wajib diisi.');
            }
            ex("INSERT INTO posisi (company_id, nama) VALUES (?, ?)", [$cid, $nama]);
            reply(true, 'Posisi magang ditambahkan.');
        }

        case 'posisi_delete': {
            ex("DELETE FROM posisi WHERE id = ? AND company_id = ?", [int_post('id'), $cid]);
            reply(true, 'Posisi magang dihapus beserta panelisnya.');
        }

        case 'panelis_add': {
            $pos = int_post('posisi_id');
            if (!posisi_milik($pos, $cid)) {
                throw new InvalidArgumentException('Posisi tidak valid.');
            }
            $nama = str_post('nama');
            if ($nama === '') {
                throw new InvalidArgumentException('Nama panelis wajib diisi.');
            }
            ex("INSERT INTO panelis (posisi_id, nama) VALUES (?, ?)", [$pos, $nama]);
            reply(true, 'Panelis ditambahkan.');
        }

        case 'panelis_delete': {
            ex("DELETE FROM panelis WHERE id = ? AND posisi_id IN (SELECT id FROM posisi WHERE company_id = ?)",
                [int_post('id'), $cid]);
            reply(true, 'Panelis dihapus beserta nilainya.');
        }

        case 'nilai': {
            // Penilaian 1–10 oleh panelis (dipanggil dari halaman panelis)
            $candId = int_post('candidate_id');
            $pid = int_post('panelis_id');
            $kind = str_post('kind');
            $c = cand_of($cid, $candId);

            $tahapWajib = match ($kind) {
                'adm' => 'administrasi',
                'wwc' => 'wawancara',
                default => throw new InvalidArgumentException('Jenis penilaian tidak dikenal.'),
            };
            if ($c['tahap'] !== $tahapWajib) {
                throw new RuntimeException('Kandidat tidak sedang di tahap ' . TAHAP_LABEL[$tahapWajib] . '.');
            }
            if (!q1("SELECT 1 FROM panelis WHERE id = ? AND posisi_id = ?", [$pid, (int)$c['posisi_id']])) {
                throw new RuntimeException('Panelis ini tidak menilai posisi kandidat tersebut.');
            }
            $nilai = parse_skala($_POST['nilai'] ?? '', 1, 10, true);
            simpan_nilai($kind, $candId, $pid, $nilai === null ? null : (int)$nilai);
            reply(true, 'Nilai disimpan.', ['cells' => cells_for_candidate($cid, $candId)]);
        }

        case 'psikotes': {
            // Input manual nilai psikotes (cadangan jika tidak lewat psikotes_api.php)
            $candId = int_post('candidate_id');
            $c = cand_of($cid, $candId);
            if ($c['psikotes_token'] === null) {
                throw new RuntimeException('Kandidat belum dikirim ke psikotes.');
            }
            $nilai = parse_skala($_POST['nilai'] ?? '', 0, 100, false);
            ex("UPDATE candidates SET psikotes_nilai = ?, psikotes_at = NOW() WHERE id = ?", [$nilai, $candId]);
            reply(true, 'Nilai psikotes disimpan.', ['cells' => cells_for_candidate($cid, $candId)]);
        }

        case 'approve': {
            $msg = ubah_tahap($cid, int_post('candidate_id'), str_post('ke'));
            reply(true, $msg);
        }

        default:
            throw new InvalidArgumentException('Aksi tidak dikenal.');
    }
} catch (PDOException $ex) {
    reply(false, 'Gagal menyimpan. Data tidak valid atau sudah dipakai (misalnya nama posisi/panelis ganda, atau posisi masih punya kandidat).');
} catch (Throwable $ex) {
    reply(false, $ex->getMessage());
}
