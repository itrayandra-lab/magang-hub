<?php
require __DIR__ . '/bootstrap.php';

$cid = (int)($_GET['c'] ?? 0);
$company = company_row($cid);
if (!$company) {
    http_response_code(404);
    exit('Perusahaan tidak ditemukan. <a href="index.php">Kembali</a>');
}

$tabs = [
    'ringkasan' => 'Ringkasan',
    'pendaftar' => 'Pendaftar & Email',
    'administrasi' => '1. Administrasi',
    'psikotes' => '2. Psikotes',
    'wawancara' => '3. Wawancara',
    'hasil' => '4. Hasil & Ranking',
    'pengaturan' => 'Posisi & Panelis',
];
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'ringkasan';
$back = "company.php?c=$cid&tab=$tab";
$D = company_data($cid);

$nav = '<nav>';
foreach ($tabs as $k => $label) {
    $nav .= '<a class="' . ($k === $tab ? 'on' : '') . '" href="company.php?c=' . $cid . '&tab=' . $k . '">' . e($label) . '</a>';
}
$nav .= '<a href="import.php?c=' . $cid . '">Import Excel</a></nav>';

page_start($company['nama'] . ' – Seleksi Magang', '— ' . e($company['nama']), $nav);
include __DIR__ . '/views/' . $tab . '.php';
page_end();
