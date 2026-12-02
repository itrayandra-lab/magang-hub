<?php
/** @var array $D @var int $cid @var array $company @var string $back */
$f = $_GET['tahap'] ?? 'administrasi';
$posF = (int)($_GET['posisi'] ?? 0);
$rows = array_values(array_filter($D['cands'], fn($c) =>
    ($f === 'semua' || $c['tahap'] === $f)
    && ($posF === 0 || (int)$c['posisi_id'] === $posF)));
$ambang = fmt_num((float)$company['ambang_admin'], 1);
?>
<div class="section">
    <p class="muted small" style="margin-top:0">
        Panelis menilai setiap kandidat 1–10 lewat halaman panelis masing-masing posisi (tombol “Buka halaman panelis” di tab Posisi &amp; Panelis).
        Approve ke psikotes bisa dilakukan setelah minimal satu panelis menilai. Rekomendasi muncul setelah semua panelis posisi itu sudah menilai: rata-rata ≥ <b><?= $ambang ?></b> = lolos.
        Keputusan lolos ke psikotes tetap diambil manual.
    </p>
    <form method="get" class="filters">
        <input type="hidden" name="c" value="<?= $cid ?>">
        <input type="hidden" name="tab" value="administrasi">
        <select name="posisi">
            <option value="0">Semua posisi</option>
            <?php foreach ($D['posisi'] as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= $posF === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['nama']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="tahap">
            <option value="semua" <?= $f === 'semua' ? 'selected' : '' ?>>Semua status</option>
            <?php foreach (TAHAP_LABEL as $k => $label): ?>
                <option value="<?= $k ?>" <?= $f === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="primary">Terapkan</button>
        <a class="btn" href="company.php?c=<?= $cid ?>&tab=administrasi">Reset</a>
    </form>
    <p class="muted small"><?= count($rows) ?> kandidat</p>

    <div class="tbl"><table>
        <thead><tr>
            <th>#</th><th>Nama</th><th>Posisi</th><th>Nilai panelis (1–10)</th><th>Rata-rata</th><th>Rekomendasi</th><th>Tahap</th><th>Keputusan</th>
        </tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="8" class="muted">Tidak ada kandidat di tahap ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $i => $c): $id = (int)$c['id']; ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td>
                    <b><?= e($c['nama']) ?></b>
                    <div class="small"><?= e($c['alamat']) ?></div>
                    <div class="small" style="margin-top:4px">
                        <b>IPK <?= e($c['ipk']) ?></b> · <?= e($c['jenjang']) ?> – <?= e($c['prodi']) ?>, <?= e($c['univ']) ?>
                    </div>
                    <details><summary>Detail</summary>
                        <div class="small">
                            <b>Email:</b> <?= e($c['email']) ?><br>
                            <b>Telepon:</b> <?= e($c['telp']) ?><br>
                            <b>Disabilitas:</b> <?= e($c['disabilitas']) ?><br>
                            <b>Pengalaman:</b><br><?= nl2br(e($c['pengalaman'])) ?><br>
                            <?php if ($c['link_cv']): ?><a target="_blank" rel="noopener" href="<?= e($c['link_cv']) ?>">Buka CV</a><?php endif; ?>
                        </div>
                    </details>
                </td>
                <td><?= e($c['posisi_nama']) ?></td>
                <td><span data-calc="nadm-<?= $id ?>"><?= cell_html($c, $D, 'nadm') ?></span></td>
                <td><span data-calc="adm-<?= $id ?>"><?= cell_html($c, $D, 'adm') ?></span></td>
                <td><span data-calc="rek-<?= $id ?>"><?= cell_html($c, $D, 'rek') ?></span></td>
                <td><span data-calc="tahap-<?= $id ?>"><?= cell_html($c, $D, 'tahap') ?></span></td>
                <td class="nowrap">
                    <?php if ($c['tahap'] === 'administrasi'): ?>
                        <?= aksi_form($cid, $id, 'psikotes', $back, 'Approve → Psikotes', 'ok',
                            $c['h']['adm']['terisi'] === 0, 'Menunggu penilaian dari minimal satu panelis') ?>
                        <?= aksi_form($cid, $id, 'ditolak', $back, 'Tolak', 'bad') ?>
                    <?php else: ?>
                        <span class="muted small">–</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
