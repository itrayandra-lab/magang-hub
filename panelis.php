<?php
/**
 * Halaman penilaian untuk satu panelis (tanpa login).
 * Panelis hanya melihat kandidat dari posisinya dan hanya bisa mengubah nilainya sendiri.
 */
require __DIR__ . '/bootstrap.php';

$pid = (int)($_GET['id'] ?? 0);
$p = q1("SELECT p.id, p.nama, p.posisi_id, po.nama AS posisi_nama, po.company_id, co.nama AS company_nama
         FROM panelis p
         JOIN posisi po ON po.id = p.posisi_id
         JOIN companies co ON co.id = po.company_id
         WHERE p.id = ?", [$pid]);
if (!$p) {
    http_response_code(404);
    exit('Panelis tidak ditemukan.');
}

$cid = (int)$p['company_id'];
$D = company_data($cid);
$mine = array_values(array_filter($D['cands'], fn($c) => (int)$c['posisi_id'] === (int)$p['posisi_id']));
$adm = array_values(array_filter($mine, fn($c) => $c['tahap'] === 'administrasi'));
$wwc = array_values(array_filter($mine, fn($c) => $c['tahap'] === 'wawancara'));

$sudahAdm = count(array_filter($adm, fn($c) => isset($D['nilaiAdm'][(int)$c['id']][$pid])));
$sudahWwc = count(array_filter($wwc, fn($c) => isset($D['nilaiWwc'][(int)$c['id']][$pid])));

page_start('Penilaian – ' . $p['nama'], '', '');
?>
<div class="section">
    <h3 style="margin-bottom:4px">Halo, <?= e($p['nama']) ?></h3>
    <p class="muted small" style="margin:0">
        <?= e($p['company_nama']) ?> · Posisi magang: <b><?= e($p['posisi_nama']) ?></b><br>
        Beri nilai 1–10 untuk setiap kandidat. Nilai tersimpan otomatis saat Anda memilih angka.
    </p>
</div>

<div class="section">
    <h3>A. Penilaian administrasi (<?= $sudahAdm ?>/<?= count($adm) ?> sudah dinilai)</h3>
    <?php if (!$adm): ?><p class="muted">Tidak ada kandidat yang menunggu penilaian administrasi.</p><?php endif; ?>
    <?php if ($adm): ?>
    <div class="tbl"><table>
        <thead><tr><th>Nama</th><th>Kontak</th><th>IPK &amp; Pendidikan</th><th>Detail</th><th>Nilai (1–10)</th></tr></thead>
        <tbody>
        <?php foreach ($adm as $c): $id = (int)$c['id']; ?>
            <tr>
                <td><b><?= e($c['nama']) ?></b></td>
                <td>
                    <?= e($c['telp']) ?>
                    <div class="small"><?= e($c['alamat']) ?></div>
                </td>
                <td>
                    <b>IPK <?= e($c['ipk']) ?></b><br>
                    <?= e($c['jenjang']) ?> – <?= e($c['prodi']) ?><div class="muted small"><?= e($c['univ']) ?></div>
                </td>
                <td>
                    <div class="small">
                        <b>Pengalaman:</b><br><?= nl2br(e($c['pengalaman'])) ?><br>
                        <b>Disabilitas:</b> <?= e($c['disabilitas']) ?><br>
                        <?php if ($c['link_cv']): ?><a target="_blank" rel="noopener" href="<?= e($c['link_cv']) ?>">Buka CV</a><?php endif; ?>
                    </div>
                </td>
                <td><?= select_nilai($cid, $id, $pid, 'adm', $D['nilaiAdm'][$id][$pid] ?? null) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<div class="section">
    <h3>B. Penilaian wawancara (<?= $sudahWwc ?>/<?= count($wwc) ?> sudah dinilai)</h3>
    <?php if (!$wwc): ?><p class="muted">Belum ada kandidat yang dijadwalkan wawancara.</p><?php endif; ?>
    <?php if ($wwc): ?>
    <div class="tbl"><table>
        <thead><tr><th>Nama</th><th>Nilai psikotes</th><th>Nilai wawancara (1–10)</th></tr></thead>
        <tbody>
        <?php foreach ($wwc as $c): $id = (int)$c['id']; ?>
            <tr>
                <td><b><?= e($c['nama']) ?></b></td>
                <td><?= e(fmt_num($c['h']['psi'], 1)) ?></td>
                <td><?= select_nilai($cid, $id, $pid, 'wwc', $D['nilaiWwc'][$id][$pid] ?? null) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php page_end();
