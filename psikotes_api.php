<?php
/**
 * Endpoint untuk sistem psikotes: mengirim nilai psikotes kandidat.
 *
 * POST  token=<token dari link>  nilai=<0–100>
 * Header: X-API-Key: <psikotes_api_key di config.php>
 *
 * Contoh respons: {"ok":true,"message":"..."}
 */
require __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Gunakan metode POST.'], 405);
}

$key = $_SERVER['HTTP_X_API_KEY'] ?? ($_POST['api_key'] ?? '');
if (!hash_equals($GLOBALS['cfg']['psikotes_api_key'], (string)$key)) {
    json_out(['ok' => false, 'message' => 'API key tidak valid.'], 401);
}

$token = (string)($_POST['token'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
    json_out(['ok' => false, 'message' => 'Token tidak valid.'], 400);
}

try {
    $nilai = parse_skala($_POST['nilai'] ?? '', 0, 100, false);
} catch (InvalidArgumentException $ex) {
    json_out(['ok' => false, 'message' => $ex->getMessage()], 400);
}
if ($nilai === null) {
    json_out(['ok' => false, 'message' => 'Nilai wajib diisi.'], 400);
}

$c = q1("SELECT id, tahap FROM candidates WHERE psikotes_token = ?", [$token]);
if (!$c) {
    json_out(['ok' => false, 'message' => 'Token tidak ditemukan.'], 404);
}
if ($c['tahap'] !== 'psikotes') {
    json_out(['ok' => false, 'message' => 'Kandidat tidak sedang di tahap psikotes.'], 409);
}

ex("UPDATE candidates SET psikotes_nilai = ?, psikotes_at = NOW() WHERE id = ?", [$nilai, (int)$c['id']]);
json_out(['ok' => true, 'message' => 'Nilai psikotes tersimpan.']);
