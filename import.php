<?php
require __DIR__ . '/bootstrap.php';

$cid = (int)($_REQUEST['c'] ?? 0);
$company = company_row($cid);
if (!$company) {
    http_response_code(404);
    exit('Perusahaan tidak ditemukan. <a href="index.php">Kembali</a>');
}
$dir = $GLOBALS['cfg']['upload_dir'];
$tmp = (string)($_REQUEST['tmp'] ?? '');
if ($tmp !== '' && !preg_match('/^[a-f0-9]{32}$/', $tmp)) {
    $tmp = '';
}

/* ---------- POST: unggah lalu konfirmasi pemetaan ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';

        if ($action === 'upload') {
            $f = $_FILES['file'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Upload gagal. Pilih file .xlsx terlebih dahulu.');
            }
            if (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'xlsx') {
                throw new RuntimeException('Format file harus .xlsx.');
            }
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            $tok = buat_token();
            if (!move_uploaded_file($f['tmp_name'], "$dir/$tok.xlsx")) {
                throw new RuntimeException('File tidak bisa disimpan sementara.');
            }
            // Cek bisa dibaca sebelum lanjut ke pemetaan
            import_preview("$dir/$tok.xlsx");
            redirect("import.php?c=$cid&tmp=$tok");
        }

        if ($action === 'commit') {
            if ($tmp === '' || !is_file("$dir/$tmp.xlsx")) {
                throw new RuntimeException('File import sudah tidak ada. Upload ulang.');
            }
            $path = "$dir/$tmp.xlsx";
            $raws = array_keys(import_preview($path)['posisi']);

            // Pemetaan: indeks posisi asal => id posisi magang
            $map = [];
            foreach ($raws as $i => $raw) {
                $pid = (int)($_POST['map'][$i] ?? 0);
                if ($pid) {
                    $map[(string)$raw] = $pid;
                }
            }
            $s = import_peserta($path, $cid, $map);
            unlink($path);

            flash("Import selesai: {$s['diimpor']} kandidat baru ditambahkan, "
                . "{$s['dilewati_duplikat']} kandidat lama/duplikat dilewati tanpa diperbarui. "
                . "{$s['dilewati_posisi']} baris dilewati karena posisinya tidak dipetakan, "
                . "{$s['dilewati_kosong']} baris kosong. "
                . "{$s['tidak_di_file']} kandidat lama tidak ada di file ini dan tidak dihapus.");
            redirect("company.php?c=$cid&tab=administrasi");
        }
        throw new RuntimeException('Aksi tidak dikenal.');
    } catch (Throwable $ex) {
        flash($ex->getMessage(), 'err');
        redirect("import.php?c=$cid" . ($tmp !== '' ? "&tmp=$tmp" : ''));
    }
}

/* ---------- GET ---------- */
$D = company_data($cid);
$nav = '<nav><a href="company.php?c=' . $cid . '&tab=pengaturan">← Kembali ke ' . e($company['nama']) . '</a></nav>';
page_start('Import – ' . $company['nama'], '— Import: ' . e($company['nama']), $nav);

$preview = null;
if ($tmp !== '' && is_file("$dir/$tmp.xlsx")) {
    $preview = import_preview("$dir/$tmp.xlsx");
}

if ($preview === null): ?>
    <div class="section">
        <h3>1. Pilih file Excel</h3>
        <form method="post" action="import.php" enctype="multipart/form-data" class="row">
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="c" value="<?= $cid ?>">
            <input type="file" name="file" accept=".xlsx" required>
            <button class="primary">Lanjut</button>
        </form>
        <p class="muted small">File untuk <b><?= e($company['nama']) ?></b>. Pada langkah berikutnya Anda menentukan posisi magang untuk setiap posisi asal di file.</p>
    </div>
<?php else: ?>
    <div class="section">
        <h3>2. Tentukan posisi magang</h3>
        <p class="muted small" style="margin-top:0">
            File berisi <b><?= $preview['total'] ?></b> baris. Setiap posisi asal di file harus dipetakan ke posisi magang
            di perusahaan ini. Pilih “Lewati” untuk posisi yang tidak diambil.
        </p>
        <?php if (!$D['posisi']): ?>
            <p class="bad">Perusahaan ini belum punya posisi magang. Tambahkan di tab Posisi &amp; Panelis dulu.</p>
        <?php else: ?>
        <form method="post" action="import.php">
            <input type="hidden" name="action" value="commit">
            <input type="hidden" name="c" value="<?= $cid ?>">
            <input type="hidden" name="tmp" value="<?= e($tmp) ?>">
            <div class="tbl"><table>
                <thead><tr><th>Posisi asal (di Excel)</th><th>Jumlah baris</th><th>Dipetakan ke posisi magang</th></tr></thead>
                <tbody>
                <?php $i = 0; foreach ($preview['posisi'] as $raw => $jumlah):
                    $saran = suggest_posisi((string)$raw, $D['posisi']);
                ?>
                    <tr>
                        <td><b><?= e($raw) ?></b></td>
                        <td><?= $jumlah ?></td>
                        <td>
                            <select name="map[<?= $i ?>]">
                                <option value="0">– Lewati –</option>
                                <?php foreach ($D['posisi'] as $p): ?>
                                    <option value="<?= (int)$p['id'] ?>" <?= $saran === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php $i++; endforeach; ?>
                </tbody>
            </table></div>
            <p class="muted small">Peserta dikenali dari email + posisi asal. Saat import ulang, data yang sudah ada dilewati tanpa diperbarui; hanya peserta baru yang ditambahkan. Keputusan dan nilai yang sudah ada tidak dihapus.</p>
            <button class="primary">Import sekarang</button>
            <a class="btn" href="import.php?c=<?= $cid ?>">Batal</a>
        </form>
        <?php endif; ?>
    </div>
<?php endif;

page_end();
