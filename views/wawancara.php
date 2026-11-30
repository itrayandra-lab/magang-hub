<?php
/** @var array $D @var int $cid @var string $back */
$f = $_GET['tahap'] ?? 'wawancara';
$rows = array_values(array_filter($D['cands'], fn($c) =>
    in_array($c['tahap'], ['wawancara', 'diterima', 'ditolak'], true) && ($f === 'semua' || $c['tahap'] === $f)));
?>
<div class="section">
    <p class="muted small" style="margin-top:0">
        Setiap panelis menilai kandidat 1–10 lewat halaman panelisnya; nilai muncul di sini dan dirata-rata otomatis.
        Keputusan diterima atau ditolak dipilih manual berdasarkan hasil ini.
    </p>
    <form method="get" class="filters">
        <input type="hidden" name="c" value="<?= $cid ?>">
        <input type="hidden" name="tab" value="wawancara">
        <select name="tahap">
            <option value="semua" <?= $f === 'semua' ? 'selected' : '' ?>>Semua</option>
            <?php foreach (['wawancara', 'diterima', 'ditolak'] as $k): ?>
                <option value="<?= $k ?>" <?= $f === $k ? 'selected' : '' ?>><?= e(TAHAP_LABEL[$k]) ?></option>
            <?php endforeach; ?>
        </select>
        <button>Terapkan</button>
    </form>

    <div class="tbl"><table>
        <thead><tr>
            <th>Nama</th><th>Posisi</th><th>Psikotes</th><th>Nilai wawancara panelis (1–10)</th><th>Rata-rata</th><th>Tahap</th><th>Keputusan</th>
        </tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="7" class="muted">Belum ada kandidat di tahap wawancara.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $c): $id = (int)$c['id']; ?>
            <tr>
                <td><b><?= e($c['nama']) ?></b><div class="muted small"><?= e($c['email']) ?></div></td>
                <td><?= e($c['posisi_nama']) ?></td>
                <td><?= e(fmt_num($c['h']['psi'], 1)) ?></td>
                <td>
                    <?php if ($c['tahap'] === 'wawancara'):
                        foreach ($c['pp'] as $p):
                            $v = $D['nilaiWwc'][$id][(int)$p['id']] ?? null; ?>
                            <label class="chip"><?= e($p['nama']) ?>
                                <?= select_nilai($cid, $id, (int)$p['id'], 'wwc', $v) ?>
                            </label>
                        <?php endforeach;
                        if (!$c['pp']): ?><span class="muted small">Belum ada panelis</span><?php endif;
                    else:
                        echo cell_html($c, $D, 'nwwc');
                    endif; ?>
                </td>
                <td><span data-calc="wwc-<?= $id ?>"><?= cell_html($c, $D, 'wwc') ?></span></td>
                <td><span data-calc="tahap-<?= $id ?>"><?= cell_html($c, $D, 'tahap') ?></span></td>
                <td class="nowrap">
                    <?php if ($c['tahap'] === 'wawancara'): ?>
                        <?= aksi_form($cid, $id, 'diterima', $back, 'Terima', 'ok',
                            !$c['h']['wwc']['lengkap'], 'Menunggu penilaian semua panelis') ?>
                        <?= aksi_form($cid, $id, 'ditolak', $back, 'Tolak', 'bad') ?>
                    <?php else: ?>
                        <span class="muted small">Final</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
