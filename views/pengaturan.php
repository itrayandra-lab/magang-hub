<?php
/** @var array $D @var int $cid @var array $company @var string $back */
?>
<div class="section">
    <h3>Ambang rekomendasi administrasi</h3>
    <form method="post" action="api.php" class="row">
        <input type="hidden" name="action" value="ambang">
        <input type="hidden" name="company" value="<?= $cid ?>">
        <input type="hidden" name="back" value="<?= e($back) ?>">
        Rata-rata ≥ <input type="number" name="ambang" min="1" max="10" step="0.1"
                           value="<?= e((float)$company['ambang_admin']) ?>" style="width:90px">
        <button>Simpan</button>
    </form>
    <p class="muted small">Ini hanya memberi rekomendasi. Keputusan lolos tetap diambil admin secara manual.</p>
</div>

<?php foreach ($D['posisi'] as $p): ?>
    <div class="section">
        <div class="row" style="justify-content:space-between">
            <h3 style="margin:0"><?= e($p['nama']) ?></h3>
            <form method="post" action="api.php" onsubmit="return confirm('Hapus posisi ini beserta panelisnya? Posisi yang sudah punya kandidat tidak bisa dihapus.')">
                <input type="hidden" name="action" value="posisi_delete">
                <input type="hidden" name="company" value="<?= $cid ?>">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="bad">Hapus posisi</button>
            </form>
        </div>
        <?php
        $pans = array_values(array_filter($D['panelis'], fn($x) => (int)$x['posisi_id'] === (int)$p['id']));
        ?>
        <?php if (!$pans): ?><p class="muted small">Belum ada panelis untuk posisi ini.</p><?php endif; ?>
        <?php foreach ($pans as $pn):
            $link = 'panelis.php?id=' . (int)$pn['id'];
        ?>
            <div class="row">
                <b><?= e($pn['nama']) ?></b>
                <a href="<?= e($link) ?>" target="_blank">Buka halaman penilaian</a>
                <button type="button" data-copy="<?= e(rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/' . $link) ?>">Salin link</button>
                <form method="post" action="api.php" onsubmit="return confirm('Hapus panelis ini beserta nilainya?')" style="margin:0">
                    <input type="hidden" name="action" value="panelis_delete">
                    <input type="hidden" name="company" value="<?= $cid ?>">
                    <input type="hidden" name="id" value="<?= (int)$pn['id'] ?>">
                    <input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="bad">Hapus</button>
                </form>
            </div>
        <?php endforeach; ?>
        <form method="post" action="api.php" class="row" style="margin-top:8px">
            <input type="hidden" name="action" value="panelis_add">
            <input type="hidden" name="company" value="<?= $cid ?>">
            <input type="hidden" name="posisi_id" value="<?= (int)$p['id'] ?>">
            <input type="hidden" name="back" value="<?= e($back) ?>">
            <input name="nama" placeholder="Nama panelis" required>
            <button>+ Tambah panelis</button>
        </form>
    </div>
<?php endforeach; ?>

<div class="section">
    <h3>Tambah posisi magang</h3>
    <form method="post" action="api.php" class="row">
        <input type="hidden" name="action" value="posisi_add">
        <input type="hidden" name="company" value="<?= $cid ?>">
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <input name="nama" placeholder="Nama posisi" required>
        <button>Tambah</button>
    </form>
</div>
