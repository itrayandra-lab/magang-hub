<?php
/** @var array $D @var int $cid */
$posisiF = (int)($_GET['posisi'] ?? 0);
$list = hasil_ranking($D['cands'], $posisiF ?: null);
?>
<div class="section">
    <p class="muted small" style="margin-top:0">
        Diurutkan dari rata-rata nilai wawancara, lalu nilai psikotes. Peringkat dihitung per posisi magang.
    </p>
    <div class="row" style="justify-content:space-between">
        <form method="get" class="filters" style="margin:0">
            <input type="hidden" name="c" value="<?= $cid ?>">
            <input type="hidden" name="tab" value="hasil">
            <select name="posisi">
                <option value="0">Semua posisi</option>
                <?php foreach ($D['posisi'] as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= $posisiF === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <button>Terapkan</button>
        </form>
        <a class="btn" href="export.php?c=<?= $cid ?>&posisi=<?= $posisiF ?>">Ekspor CSV</a>
    </div>

    <div class="tbl"><table>
        <thead><tr>
            <th>Peringkat</th><th>Nama</th><th>Posisi</th><th>Administrasi</th><th>Psikotes</th><th>Wawancara</th><th>Tahap</th>
        </tr></thead>
        <tbody>
        <?php if (!$list): ?>
            <tr><td colspan="7" class="muted">Belum ada kandidat dengan penilaian wawancara.</td></tr>
        <?php endif; ?>
        <?php foreach ($list as $c): $id = (int)$c['id']; ?>
            <tr>
                <td><b><?= $c['rank'] ?></b></td>
                <td><?= e($c['nama']) ?></td>
                <td><?= e($c['posisi_nama']) ?></td>
                <td><?= fmt_num($c['h']['adm']['avg']) ?></td>
                <td><?= e(fmt_num($c['h']['psi'], 1)) ?></td>
                <td><b><?= fmt_num($c['h']['wwc']['avg']) ?></b></td>
                <td><?= html_tahap($c['tahap']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
