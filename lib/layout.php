<?php
declare(strict_types=1);

/** Pembuka halaman: head, header, navigasi opsional, dan flash message. */
function page_start(string $title, string $headerExtra = '', string $nav = ''): void
{
    $flash = take_flash();
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title><link rel="stylesheet" href="assets/style.css?v=001"></head><body>';
    echo '<header><h1><a href="index.php">Seleksi Magang</a> ' . $headerExtra . '</h1></header>';
    echo $nav;
    echo '<main>';
    if ($flash) {
        echo '<div class="flash ' . e($flash['type']) . '">' . e($flash['msg']) . '</div>';
    }
}

function page_end(): void
{
    echo '</main><script src="assets/app.js?v=001"></script></body></html>';
}

/** Tombol aksi approve/tolak sebagai form POST ke api.php. */
function aksi_form(int $cid, int $candId, string $ke, string $back, string $label, string $cls,
                   bool $disabled = false, string $title = ''): string
{
    return '<form method="post" action="api.php" class="inline">'
        . '<input type="hidden" name="action" value="approve">'
        . '<input type="hidden" name="company" value="' . $cid . '">'
        . '<input type="hidden" name="candidate_id" value="' . $candId . '">'
        . '<input type="hidden" name="ke" value="' . e($ke) . '">'
        . '<input type="hidden" name="back" value="' . e($back) . '">'
        . '<button class="' . e($cls) . '"' . ($disabled ? ' disabled' : '') . ' title="' . e($title) . '">'
        . e($label) . '</button></form>';
}

/** Dropdown nilai 1–10 untuk penilaian panelis (disimpan otomatis saat berubah). */
function select_nilai(int $cid, int $candId, int $pid, string $kind, ?int $nilai): string
{
    $html = '<select data-save data-action="nilai" data-kind="' . $kind . '" data-company="' . $cid
        . '" data-cand="' . $candId . '" data-panelis="' . $pid . '">'
        . '<option value="">–</option>';
    for ($k = 1; $k <= 10; $k++) {
        $html .= '<option value="' . $k . '"' . ($nilai === $k ? ' selected' : '') . '>' . $k . '</option>';
    }
    return $html . '</select>';
}
