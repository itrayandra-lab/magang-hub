<?php
declare(strict_types=1);

const TAHAP_LABEL = [
    'administrasi' => 'Administrasi',
    'psikotes' => 'Psikotes',
    'wawancara' => 'Wawancara',
    'diterima' => 'Diterima',
    'ditolak' => 'Ditolak',
];

/* ---------- Ambil data ---------- */

function company_row(int $cid): ?array
{
    return q1("SELECT * FROM companies WHERE id = ?", [$cid]);
}

function need_company(int $cid): array
{
    return company_row($cid) ?? throw new RuntimeException('Perusahaan tidak ditemukan.');
}

function cand_of(int $cid, int $candId): array
{
    return q1("SELECT * FROM candidates WHERE id = ? AND company_id = ?", [$candId, $cid])
        ?? throw new RuntimeException('Kandidat tidak ditemukan.');
}

/** Pendaftar perusahaan, difilter tahap ('semua' = tanpa filter) dan posisi (0 = semua). */
function kandidat_pendaftar(int $cid, string $tahap, int $posisi): array
{
    $sql = "SELECT c.*, po.nama AS posisi_nama FROM candidates c
            JOIN posisi po ON po.id = c.posisi_id WHERE c.company_id = ?";
    $p = [$cid];
    if ($tahap !== 'semua') {
        $sql .= " AND c.tahap = ?";
        $p[] = $tahap;
    }
    if ($posisi > 0) {
        $sql .= " AND c.posisi_id = ?";
        $p[] = $posisi;
    }
    return q($sql . " ORDER BY c.id", $p);
}

/** Peta nilai [candidate_id][panelis_id] = nilai (int) dari tabel penilaian. */
function nilai_map(string $tabel, int $cid): array
{
    // $tabel hanya dipanggil dengan nama tabel internal (bukan input pengguna)
    $map = [];
    $rows = q("SELECT n.candidate_id, n.panelis_id, n.nilai FROM $tabel n
               JOIN candidates c ON c.id = n.candidate_id WHERE c.company_id = ?", [$cid]);
    foreach ($rows as $r) {
        $map[(int)$r['candidate_id']][(int)$r['panelis_id']] = (int)$r['nilai'];
    }
    return $map;
}

/** Semua data satu perusahaan beserta nilai yang sudah dihitung per kandidat. */
function company_data(int $cid): array
{
    $company = need_company($cid);
    $posisi = q("SELECT id, nama FROM posisi WHERE company_id = ? ORDER BY nama", [$cid]);
    $panelis = q("SELECT p.id, p.nama, p.posisi_id FROM panelis p
                  JOIN posisi po ON po.id = p.posisi_id
                  WHERE po.company_id = ? ORDER BY p.id", [$cid]);
    $nilaiAdm = nilai_map('nilai_administrasi', $cid);
    $nilaiWwc = nilai_map('nilai_wawancara', $cid);
    $ambang = (float)$company['ambang_admin'];

    $cands = q("SELECT c.*, po.nama AS posisi_nama FROM candidates c
                JOIN posisi po ON po.id = c.posisi_id
                WHERE c.company_id = ? ORDER BY c.id", [$cid]);
    foreach ($cands as $i => $c) {
        $pp = array_values(array_filter($panelis, fn($p) => (int)$p['posisi_id'] === (int)$c['posisi_id']));
        $cands[$i]['pp'] = $pp;
        $cands[$i]['h'] = hitung_kandidat($c, $pp, $nilaiAdm, $nilaiWwc, $ambang);
    }
    return compact('company', 'posisi', 'panelis', 'cands', 'nilaiAdm', 'nilaiWwc');
}

/* ---------- Perhitungan ---------- */

/** Rata-rata nilai dari panelis posisi tersebut yang sudah mengisi. */
function skor_panelis(int $cid, array $pp, array $map): array
{
    $vals = [];
    foreach ($pp as $p) {
        $v = $map[$cid][(int)$p['id']] ?? null;
        if ($v !== null) {
            $vals[] = (float)$v;
        }
    }
    $n = count($vals);
    $total = count($pp);
    return [
        'terisi' => $n,
        'total' => $total,
        'avg' => $n ? array_sum($vals) / $n : null,
        'lengkap' => $total > 0 && $n === $total,
    ];
}

/**
 * adm / wwc : rata-rata penilaian panelis (skala 1–10)
 * psi       : nilai psikotes (0–100) dari sistem psikotes
 * rek       : rekomendasi administrasi, hanya jika penilaian semua panelis sudah lengkap
 */
function hitung_kandidat(array $c, array $pp, array $nilaiAdm, array $nilaiWwc, float $ambang): array
{
    $id = (int)$c['id'];
    $adm = skor_panelis($id, $pp, $nilaiAdm);
    $wwc = skor_panelis($id, $pp, $nilaiWwc);
    $rek = $adm['lengkap'] ? ($adm['avg'] >= $ambang ? 'lolos' : 'tidak') : null;
    return [
        'adm' => $adm,
        'wwc' => $wwc,
        'psi' => $c['psikotes_nilai'] === null ? null : (float)$c['psikotes_nilai'],
        'rek' => $rek,
    ];
}

/** Ranking kandidat yang sudah punya rata-rata wawancara, per posisi. */
function hasil_ranking(array $cands, ?int $posisiId = null): array
{
    $list = array_values(array_filter($cands, fn($c) =>
        $c['h']['wwc']['avg'] !== null && ($posisiId === null || (int)$c['posisi_id'] === $posisiId)));
    usort($list, fn($a, $b) =>
        [$b['h']['wwc']['avg'], $b['h']['psi'] ?? -1] <=> [$a['h']['wwc']['avg'], $a['h']['psi'] ?? -1]);
    $per = [];
    foreach ($list as $i => $c) {
        $pid = (int)$c['posisi_id'];
        $per[$pid] = ($per[$pid] ?? 0) + 1;
        $list[$i]['rank'] = $per[$pid];
    }
    return $list;
}

function fmt_num(?float $v, int $dec = 2): string
{
    return $v === null ? '–' : number_format($v, $dec, ',', '.');
}

/** Validasi angka: kosong -> null; selain itu harus dalam rentang (dan bulat bila diminta). */
function parse_skala($raw, float $min, float $max, bool $bulat): ?float
{
    $s = str_replace(',', '.', trim((string)$raw));
    if ($s === '') {
        return null;
    }
    if (!is_numeric($s)) {
        throw new InvalidArgumentException("Nilai harus angka {$min}–{$max}.");
    }
    $v = (float)$s;
    if ($v < $min || $v > $max || ($bulat && floor($v) !== $v)) {
        throw new InvalidArgumentException("Nilai harus {$min}–{$max}" . ($bulat ? ' (bilangan bulat)' : '') . '.');
    }
    return $bulat ? $v : round($v, 2);
}

/* ---------- Fragmen HTML ---------- */

function html_tahap(string $t): string
{
    $cls = match ($t) {
        'diterima' => 'ok',
        'ditolak' => 'bad',
        'psikotes', 'wawancara' => 'info',
        default => 'muted',
    };
    return '<span class="badge ' . $cls . '">' . e(TAHAP_LABEL[$t] ?? $t) . '</span>';
}

function html_rek(?string $r): string
{
    return match ($r) {
        'lolos' => '<span class="badge ok">Rekomendasi lolos</span>',
        'tidak' => '<span class="badge bad">Di bawah ambang</span>',
        default => '<span class="badge muted">Menunggu nilai</span>',
    };
}

function html_skor(array $s): string
{
    $a = $s['avg'] === null ? '–' : '<b>' . fmt_num($s['avg']) . '</b>';
    return $a . ' <span class="muted small">(' . $s['terisi'] . '/' . $s['total'] . ')</span>';
}

function html_nilai_list(array $c, array $map): string
{
    if (!$c['pp']) {
        return '<span class="muted small">Belum ada panelis</span>';
    }
    $out = [];
    foreach ($c['pp'] as $p) {
        $v = $map[(int)$c['id']][(int)$p['id']] ?? null;
        $out[] = '<span class="chip">' . e($p['nama']) . ': <b>' . ($v === null ? '–' : (int)$v) . '</b></span>';
    }
    return implode(' ', $out);
}

/** Isi satu sel data (dipakai halaman dan respons AJAX agar selalu sama). */
function cell_html(array $c, array $D, string $kind): string
{
    return match ($kind) {
        'adm' => html_skor($c['h']['adm']),
        'rek' => html_rek($c['h']['rek']),
        'wwc' => html_skor($c['h']['wwc']),
        'psi' => e(fmt_num($c['h']['psi'], 1)),
        'tahap' => html_tahap($c['tahap']),
        'nadm' => html_nilai_list($c, $D['nilaiAdm']),
        'nwwc' => html_nilai_list($c, $D['nilaiWwc']),
        default => '',
    };
}

/** Semua sel data satu kandidat, dikirim balik ke browser setelah nilai disimpan. */
function cells_for_candidate(int $cid, int $candId): array
{
    $D = company_data($cid);
    $out = [];
    foreach ($D['cands'] as $c) {
        if ((int)$c['id'] !== $candId) {
            continue;
        }
        foreach (['adm', 'rek', 'wwc', 'psi', 'tahap', 'nadm', 'nwwc'] as $k) {
            $out["$k-$candId"] = cell_html($c, $D, $k);
        }
    }
    return $out;
}

function psikotes_link(?string $token): string
{
    return $token === null ? '' : $GLOBALS['cfg']['psikotes_url'] . '?token=' . $token;
}

/* ---------- Tulis data ---------- */

/** Simpan nilai 1–10 dari satu panelis. Nilai null berarti dihapus. */
function simpan_nilai(string $kind, int $candId, int $pid, ?int $nilai): void
{
    $tabel = match ($kind) {
        'adm' => 'nilai_administrasi',
        'wwc' => 'nilai_wawancara',
        default => throw new InvalidArgumentException('Jenis nilai tidak dikenal.'),
    };
    if ($nilai === null) {
        ex("DELETE FROM $tabel WHERE candidate_id = ? AND panelis_id = ?", [$candId, $pid]);
    } else {
        ex("INSERT INTO $tabel (candidate_id, panelis_id, nilai) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)", [$candId, $pid, $nilai]);
    }
}

/**
 * Perpindahan tahap oleh admin (manual).
 *  administrasi -> psikotes  : minimal satu panelis sudah menilai; link psikotes dibuat
 *  psikotes     -> wawancara : nilai psikotes sudah masuk
 *  wawancara    -> diterima  : penilaian wawancara semua panelis sudah lengkap
 *  mana saja    -> ditolak
 */
function ubah_tahap(int $cid, int $candId, string $ke): string
{
    $c = cand_of($cid, $candId);
    $t = $c['tahap'];
    $D = company_data($cid);
    $h = null;
    foreach ($D['cands'] as $x) {
        if ((int)$x['id'] === $candId) {
            $h = $x['h'];
        }
    }

    switch ($ke) {
        case 'psikotes':
            if ($t !== 'administrasi') {
                throw new RuntimeException('Kandidat tidak sedang di tahap administrasi.');
            }
            if ($h['adm']['terisi'] === 0) {
                throw new RuntimeException('Belum ada panelis yang menilai kandidat ini.');
            }
            $token = $c['psikotes_token'] ?: buat_token();
            ex("UPDATE candidates SET tahap = 'psikotes', psikotes_token = ? WHERE id = ?", [$token, $candId]);
            return 'Kandidat lolos administrasi dan mendapat link psikotes.';

        case 'wawancara':
            if ($t !== 'psikotes') {
                throw new RuntimeException('Kandidat tidak sedang di tahap psikotes.');
            }
            if ($h['psi'] === null) {
                throw new RuntimeException('Nilai psikotes belum masuk.');
            }
            ex("UPDATE candidates SET tahap = 'wawancara' WHERE id = ?", [$candId]);
            return 'Kandidat masuk tahap wawancara.';

        case 'diterima':
            if ($t !== 'wawancara') {
                throw new RuntimeException('Kandidat tidak sedang di tahap wawancara.');
            }
            if (!$h['wwc']['lengkap']) {
                throw new RuntimeException('Penilaian wawancara belum lengkap dari semua panelis.');
            }
            ex("UPDATE candidates SET tahap = 'diterima' WHERE id = ?", [$candId]);
            return 'Kandidat diterima.';

        case 'ditolak':
            if (!in_array($t, ['administrasi', 'psikotes', 'wawancara'], true)) {
                throw new RuntimeException('Keputusan kandidat ini sudah final.');
            }
            ex("UPDATE candidates SET tahap = 'ditolak' WHERE id = ?", [$candId]);
            return 'Kandidat ditolak.';

        default:
            throw new InvalidArgumentException('Tahap tujuan tidak valid.');
    }
}
