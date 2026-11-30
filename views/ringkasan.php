<?php
/** @var array $D @var int $cid */
$cands = $D['cands'];
$hitung = fn(string $t, ?array $list = null) => count(array_filter($list ?? $cands, fn($c) => $c['tahap'] === $t));
?>
<div class="cards">
    <div class="card"><div class="muted small">Total kandidat</div><div class="big"><?= count($cands) ?></div></div>
    <?php foreach (TAHAP_LABEL as $k => $label): ?>
        <div class="card"><div class="muted small"><?= e($label) ?></div><div class="big"><?= $hitung($k) ?></div></div>
    <?php endforeach; ?>
</div>

<div class="section">
    <h3>Per posisi magang</h3>
    <div class="tbl"><table>
        <thead><tr>
            <th>Posisi</th><th>Total</th><th>Administrasi</th><th>Psikotes</th><th>Wawancara</th><th>Diterima</th><th>Ditolak</th><th>Panelis</th>
        </tr></thead>
        <tbody>
        <?php if (!$D['posisi']): ?>
            <tr><td colspan="8" class="muted">Belum ada posisi magang. Tambahkan di tab Posisi &amp; Panelis.</td></tr>
        <?php endif; ?>
        <?php foreach ($D['posisi'] as $p):
            $g = array_values(array_filter($cands, fn($c) => (int)$c['posisi_id'] === (int)$p['id']));
            $np = count(array_filter($D['panelis'], fn($x) => (int)$x['posisi_id'] === (int)$p['id']));
        ?>
            <tr>
                <td><b><?= e($p['nama']) ?></b></td>
                <td><?= count($g) ?></td>
                <td><?= $hitung('administrasi', $g) ?></td>
                <td><?= $hitung('psikotes', $g) ?></td>
                <td><?= $hitung('wawancara', $g) ?></td>
                <td><?= $hitung('diterima', $g) ?></td>
                <td><?= $hitung('ditolak', $g) ?></td>
                <td><?= $np ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
