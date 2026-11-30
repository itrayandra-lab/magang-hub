<?php
require __DIR__ . '/bootstrap.php';

$companies = q("SELECT c.*,
        (SELECT COUNT(*) FROM candidates k WHERE k.company_id = c.id) AS total,
        (SELECT COUNT(*) FROM posisi p WHERE p.company_id = c.id) AS posisi,
        (SELECT COUNT(*) FROM candidates k WHERE k.company_id = c.id AND k.tahap = 'diterima') AS diterima
    FROM companies c ORDER BY c.nama");

page_start('Seleksi Magang');
?>
<h3>Pilih perusahaan</h3>
<div class="cards">
<?php foreach ($companies as $c): ?>
    <a class="card link" href="company.php?c=<?= (int)$c['id'] ?>">
        <div class="big" style="font-size:18px"><?= e($c['nama']) ?></div>
        <div class="muted small" style="margin-top:8px">
            <?= (int)$c['posisi'] ?> posisi magang · <?= (int)$c['total'] ?> kandidat · <?= (int)$c['diterima'] ?> diterima
        </div>
    </a>
<?php endforeach; ?>
</div>

<div class="section">
    <h3>Tambah perusahaan</h3>
    <form method="post" action="api.php" class="row">
        <input type="hidden" name="action" value="company_create">
        <input type="hidden" name="back" value="index.php">
        <input name="nama" placeholder="Nama perusahaan" required size="40">
        <button class="primary">Tambah</button>
    </form>
</div>
<?php page_end();
