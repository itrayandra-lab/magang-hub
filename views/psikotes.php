<?php
/** @var array $D @var int $cid @var string $back */
$rows = array_values(array_filter($D['cands'], fn($c) => $c['psikotes_token'] !== null));
?>
<div class="section">
    <p class="muted small" style="margin-top:0">
        Kandidat yang lolos administrasi mendapat link psikotes. Nilai psikotes masuk otomatis dari sistem psikotes
        dan langsung tampil di sini. Bisa juga diisi manual di kolom nilai.
        Lanjut ke wawancara dilakukan manual setelah nilai psikotes ada.
    </p>
    <div class="tbl"><table>
        <thead><tr>
            <th>Nama</th><th>Posisi</th><th>Link psikotes</th><th>Nilai psikotes (0–100)</th><th>Tahap</th><th>Keputusan</th>
        </tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="6" class="muted">Belum ada kandidat yang dikirim ke psikotes.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $c): $id = (int)$c['id']; $link = psikotes_link($c['psikotes_token']); ?>
            <tr>
                <td><b><?= e($c['nama']) ?></b><div class="muted small"><?= e($c['email']) ?></div></td>
                <td><?= e($c['posisi_nama']) ?></td>
                <td>
                    <div class="row" style="margin:0">
                        <input readonly size="30" value="<?= e($link) ?>" onclick="this.select()">
                        <button type="button" data-copy="<?= e($link) ?>">Salin</button>
                    </div>
                </td>
                <td>
                    <input class="score" type="number" min="0" max="100" step="0.01"
                           data-save data-action="psikotes" data-company="<?= $cid ?>" data-cand="<?= $id ?>"
                           value="<?= $c['psikotes_nilai'] !== null ? (float)$c['psikotes_nilai'] : '' ?>">
                </td>
                <td><span data-calc="tahap-<?= $id ?>"><?= cell_html($c, $D, 'tahap') ?></span></td>
                <td class="nowrap">
                    <?php if ($c['tahap'] === 'psikotes'): ?>
                        <?= aksi_form($cid, $id, 'wawancara', $back, 'Lanjut wawancara', 'ok',
                            $c['h']['psi'] === null, 'Nilai psikotes belum masuk') ?>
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
