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

/** Pengiriman (batch) milik perusahaan ini. */
function batch_milik(int $bid, int $cid): array
{
    return q1("SELECT * FROM email_batch WHERE id = ? AND company_id = ?", [$bid, $cid])
        ?? throw new RuntimeException('Pengiriman tidak ditemukan.');
}

/** Jumlah penerima per status dalam satu pengiriman. */
function batch_status(int $bid): array
{
    $r = q1("SELECT SUM(status = 'terkirim') AS terkirim, SUM(status = 'gagal') AS gagal, SUM(status = 'antre') AS antre
             FROM email_penerima WHERE batch_id = ?", [$bid]);
    return ['terkirim' => (int)$r['terkirim'], 'gagal' => (int)$r['gagal'], 'antre' => (int)$r['antre']];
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

        case 'email_buat': {
            // Membuat pengiriman (batch) dan daftar penerimanya; pengiriman sebenarnya dilakukan email_proses
            $comp = need_company($cid);
            $tahap = str_post('tahap') ?: 'semua';
            if ($tahap !== 'semua' && !isset(TAHAP_LABEL[$tahap])) {
                throw new InvalidArgumentException('Tahap tidak valid.');
            }
            $subjek = trim(str_replace(["\r", "\n"], ' ', str_post('subjek')));
            $isi = trim((string)($_POST['isi'] ?? ''));
            if ($subjek === '' || ($isi === '' && !badan_tetap($GLOBALS['cfg']['smtp'][$comp['nama']] ?? []))) {
                throw new InvalidArgumentException('Subjek dan isi email wajib diisi.');
            }
            // Penerima diambil dari database, bukan dari input form
            $penerima = [];
            foreach (kandidat_pendaftar($cid, $tahap, int_post('posisi')) as $c) {
                if (filter_var($c['email'], FILTER_VALIDATE_EMAIL)) {
                    $penerima[$c['email']] = $c['nama'];
                }
            }
            if (!$penerima) {
                throw new InvalidArgumentException('Tidak ada penerima dengan email yang valid.');
            }
            db()->beginTransaction();
            try {
                ex("INSERT INTO email_batch (company_id, subjek, isi, total) VALUES (?, ?, ?, ?)",
                    [$cid, $subjek, $isi, count($penerima)]);
                $bid = (int)db()->lastInsertId();
                $ph = [];
                $p = [];
                foreach ($penerima as $email => $nama) {
                    $ph[] = '(?, ?, ?)';
                    array_push($p, $bid, $email, $nama);
                }
                ex("INSERT INTO email_penerima (batch_id, email, nama) VALUES " . implode(', ', $ph), $p);
                db()->commit();
            } catch (Throwable $e) {
                db()->rollBack();
                throw $e;
            }
            reply(true, 'Pengiriman dibuat untuk ' . count($penerima) . ' penerima.', ['batch' => $bid]);
        }

        case 'email_proses': {
            // Kirim satu potongan (EMAIL_CHUNK penerima) dari pengiriman; dipanggil berulang oleh browser
            set_time_limit(0);
            $comp = need_company($cid);
            $b = batch_milik(int_post('batch'), $cid);
            $rows = q("SELECT id, email, nama FROM email_penerima WHERE batch_id = ? AND status = 'antre'
                       ORDER BY id LIMIT " . EMAIL_CHUNK, [$b['id']]);
            if ($rows) {
                $map = [];
                foreach ($rows as $r) {
                    $map[$r['email']] = $r['nama'];
                }
                try {
                    $hasil = kirim_email_banyak(smtp_config($comp['nama']), $map, $b['subjek'], $b['isi']);
                    foreach ($hasil['ok'] as $email) {
                        ex("UPDATE email_penerima SET status = 'terkirim', error = NULL, dikirim_at = NOW()
                            WHERE batch_id = ? AND email = ? AND status = 'antre'", [$b['id'], $email]);
                    }
                    foreach ($hasil['gagal'] as $email => $msg) {
                        ex("UPDATE email_penerima SET status = 'gagal', error = ?
                            WHERE batch_id = ? AND email = ? AND status = 'antre'",
                            [mb_substr($msg, 0, 500), $b['id'], $email]);
                    }
                } catch (RuntimeException $e) {
                    // Koneksi/login gagal: potongan ini ditandai gagal (bisa dikirim ulang), lanjut ke potongan berikutnya
                    $ids = implode(',', array_map(fn($r) => (int)$r['id'], $rows));
                    ex("UPDATE email_penerima SET status = 'gagal', error = ? WHERE id IN ($ids)",
                        [mb_substr($e->getMessage(), 0, 500)]);
                }
            }
            reply(true, 'Potongan dikirim.', batch_status($b['id']));
        }

        case 'email_ulang': {
            // Kembalikan penerima yang gagal ke antrean
            $b = batch_milik(int_post('batch'), $cid);
            ex("UPDATE email_penerima SET status = 'antre', error = NULL WHERE batch_id = ? AND status = 'gagal'", [$b['id']]);
            reply(true, 'Penerima yang gagal dimasukkan ke antrean lagi.', batch_status($b['id']));
        }

        case 'email_laporan': {
            $b = batch_milik(int_post('batch'), $cid);
            $gagal = q("SELECT email, nama, error FROM email_penerima WHERE batch_id = ? AND status = 'gagal' ORDER BY id", [$b['id']]);
            reply(true, '', ['subjek' => $b['subjek'], 'dibuat' => $b['created_at'], 'total' => (int)$b['total'],
                'gagal_list' => $gagal] + batch_status($b['id']));
        }

        case 'email_simpan': {
            $comp = need_company($cid);
            $subjek = trim(str_replace(["\r", "\n"], ' ', str_post('subjek')));
            $isi = trim((string)($_POST['isi'] ?? ''));
            if ($subjek === '' || ($isi === '' && !badan_tetap($GLOBALS['cfg']['smtp'][$comp['nama']] ?? []))) {
                throw new InvalidArgumentException('Subjek dan isi email wajib diisi.');
            }
            ex("UPDATE companies SET email_subjek = ?, email_isi = ? WHERE id = ?", [$subjek, $isi, $cid]);
            reply(true, 'Template email disimpan sebagai default perusahaan ini.');
        }

        case 'email_tes': {
            // Kirim satu email ke alamat uji; tidak mengubah data pendaftar
            $comp = need_company($cid);
            $to = str_post('tes_ke');
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Alamat email tes tidak valid.');
            }
            $subjek = trim(str_replace(["\r", "\n"], ' ', str_post('subjek')));
            $isi = trim((string)($_POST['isi'] ?? ''));
            if ($subjek === '' || ($isi === '' && !badan_tetap($GLOBALS['cfg']['smtp'][$comp['nama']] ?? []))) {
                throw new InvalidArgumentException('Subjek dan isi email wajib diisi.');
            }
            $hasil = kirim_email_banyak(smtp_config($comp['nama']), [$to => 'Penguji'], '[TES] ' . $subjek, $isi);
            $g = $hasil['gagal'];
            reply($g === [], $g === []
                ? "Email tes terkirim ke $to."
                : 'Email tes gagal: ' . implode('; ', array_map(fn($e, $m) => "$e ($m)", array_keys($g), $g)));
        }

        case 'wa_tes': {
            // Kirim satu pesan WhatsApp ke nomor uji; tidak mengubah data pendaftar
            need_company($cid);
            $tes = str_post('tes_wa');
            $chat = wa_chat_id($tes);
            if ($chat === null) {
                throw new InvalidArgumentException('Nomor WhatsApp tes tidak valid.');
            }
            $link = str_post('link');
            $isi = trim((string)($_POST['isi'] ?? ''));
            if ($link === '' || $isi === '') {
                throw new InvalidArgumentException('Link registrasi dan isi pesan wajib diisi.');
            }
            kirim_wa($chat, wa_pesan($isi, $link));
            reply(true, "Pesan tes WhatsApp terkirim ke $tes.");
        }

        case 'wa_kirim': {
            // Satu sesi (WA_SESI nomor) dari offset; browser memanggil berulang dengan jeda 30 detik (assets/kirim-wa.js)
            set_time_limit(0);
            need_company($cid);
            $link = str_post('link');
            $isi = trim((string)($_POST['isi'] ?? ''));
            if ($link === '' || $isi === '') {
                throw new InvalidArgumentException('Link registrasi dan isi pesan wajib diisi.');
            }
            $tahap = str_post('tahap') ?: 'semua';
            if ($tahap !== 'semua' && !isset(TAHAP_LABEL[$tahap])) {
                throw new InvalidArgumentException('Tahap tidak valid.');
            }
            // Nomor diambil dari database, diurutkan agar tiap sesi memakai urutan yang sama
            $nomor = [];
            foreach (kandidat_pendaftar($cid, $tahap, int_post('posisi')) as $c) {
                $chat = wa_chat_id((string)$c['telp']);
                if ($chat !== null) {
                    $nomor[$chat] ??= $c['nama'] . ' · ' . $c['telp'];
                }
            }
            ksort($nomor);
            $semua = array_keys($nomor);
            if (!$semua) {
                throw new InvalidArgumentException('Tidak ada penerima dengan nomor WhatsApp yang valid.');
            }
            $offset = max(0, int_post('offset'));
            $sesi = array_slice($semua, $offset, WA_SESI);
            $pesan = wa_pesan($isi, $link);
            $ok = [];
            $gagal = [];
            foreach ($sesi as $i => $chat) {
                if ($i > 0) {
                    usleep(WA_JEDA_PESAN_US);
                }
                try {
                    kirim_wa($chat, $pesan);
                    $ok[] = $nomor[$chat];
                } catch (RuntimeException $ex) {
                    $gagal[] = $nomor[$chat] . ' — ' . $ex->getMessage();
                }
            }
            reply(true, 'Sesi selesai.', ['total' => count($semua), 'next' => $offset + count($sesi),
                'ok' => count($ok), 'ok_list' => $ok, 'gagal_list' => $gagal]);
        }

        default:
            throw new InvalidArgumentException('Aksi tidak dikenal.');
    }
} catch (PDOException $ex) {
    reply(false, 'Gagal menyimpan. Data tidak valid atau sudah dipakai (misalnya nama posisi/panelis ganda, atau posisi masih punya kandidat).');
} catch (Throwable $ex) {
    reply(false, $ex->getMessage());
}
