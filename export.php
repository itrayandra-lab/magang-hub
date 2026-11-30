<?php
require __DIR__ . '/bootstrap.php';

$cid = (int)($_GET['c'] ?? 0);
try {
    $D = company_data($cid);
} catch (RuntimeException $ex) {
    http_response_code(404);
    exit($ex->getMessage());
}
$posisiId = (int)($_GET['posisi'] ?? 0);
$list = hasil_ranking($D['cands'], $posisiId ?: null);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="hasil-' . $cid . '-' . date('Ymd-His') . '.csv"');

// BOM agar Excel membaca UTF-8; pemisah ';' dan desimal ',' sesuai Excel Indonesia
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');
fputcsv($out, ['Peringkat', 'Posisi', 'Nama', 'Email', 'Rata-rata administrasi', 'Psikotes', 'Rata-rata wawancara', 'Tahap'], ';');

$n = fn(?float $v, int $dec = 2) => $v === null ? '' : number_format($v, $dec, ',', '');
foreach ($list as $c) {
    fputcsv($out, [
        $c['rank'],
        $c['posisi_nama'],
        $c['nama'],
        $c['email'],
        $n($c['h']['adm']['avg']),
        $n($c['h']['psi'], 1),
        $n($c['h']['wwc']['avg']),
        TAHAP_LABEL[$c['tahap']] ?? $c['tahap'],
    ], ';');
}
fclose($out);
