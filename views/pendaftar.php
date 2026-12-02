<?php
/** @var array $D @var int $cid @var array $company @var string $back */
$f = $_GET['tahap'] ?? 'semua';
if ($f !== 'semua' && !isset(TAHAP_LABEL[$f])) {
    $f = 'semua';
}
$posF = (int)($_GET['posisi'] ?? 0);
$rows = kandidat_pendaftar($cid, $f, $posF);

$penerima = [];
$sampleNama = null;
foreach ($rows as $c) {
    if (filter_var($c['email'], FILTER_VALIDATE_EMAIL)) {
        $penerima[$c['email']] = true;
        $sampleNama ??= $c['nama'];
    }
}
$penerima = array_keys($penerima);
$nomorWa = [];
foreach ($rows as $c) {
    if ($chat = wa_chat_id((string)$c['telp'])) {
        $nomorWa[$chat] = true;
    }
}
$sampleNama ??= 'Nama Pendaftar';
$smtp = $GLOBALS['cfg']['smtp'][$company['nama']] ?? null;
$pengirim = $smtp ? $smtp['from'] : '(belum diatur di config.php)';
$tpl = email_template($company);
$badanTetap = badan_tetap($smtp ?? []);
$previewHtml = $badanTetap ? template_preview($smtp, $tpl['subjek']) : '';
$riwayat = q("SELECT b.id, b.subjek, b.total, b.created_at,
        SUM(p.status = 'terkirim') AS terkirim, SUM(p.status = 'gagal') AS gagal, SUM(p.status = 'antre') AS antre
    FROM email_batch b LEFT JOIN email_penerima p ON p.batch_id = b.id
    WHERE b.company_id = ? GROUP BY b.id ORDER BY b.id DESC LIMIT 10", [$cid]);
$tahapLabel = $f === 'semua' ? 'Semua status' : TAHAP_LABEL[$f];
$posLabel = 'Semua posisi';
foreach ($D['posisi'] as $p) {
    if ((int)$p['id'] === $posF) {
        $posLabel = $p['nama'];
    }
}
?>
<?php if ($riwayat): ?>
<div class="section">
    <h3 style="margin-top:0">Riwayat pengiriman email</h3>
    <div class="tbl"><table>
        <thead><tr>
            <th>Dibuat</th><th>Subjek</th><th>Total</th><th>Terkirim</th><th>Gagal</th><th>Antre</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($riwayat as $r): ?>
            <tr>
                <td class="small nowrap"><?= e($r['created_at']) ?></td>
                <td class="small"><?= e($r['subjek']) ?></td>
                <td><?= (int)$r['total'] ?></td>
                <td><span class="badge ok"><?= (int)$r['terkirim'] ?></span></td>
                <td><?= (int)$r['gagal'] > 0 ? '<span class="badge bad">' . (int)$r['gagal'] . '</span>' : '0' ?></td>
                <td><?= (int)$r['antre'] ?></td>
                <td><button type="button" class="btn" data-laporan="<?= (int)$r['id'] ?>">Laporan</button></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php endif; ?>

<div class="section">
    <div class="row" style="justify-content:space-between;margin-bottom:12px">
        <p class="muted small" style="margin:0">
            Data pendaftar lengkap dengan kontak, alamat, dan pendidikan. Email dikirim ke semua pendaftar yang tampil di tabel (sesuai filter).
        </p>
        <div class="row">
            <button type="button" data-open="modal-wa">Kirim WhatsApp</button>
            <button type="button" class="primary" data-open="modal-email">Pengaturan email</button>
        </div>
    </div>
    <form method="get" class="filters">
        <input type="hidden" name="c" value="<?= $cid ?>">
        <input type="hidden" name="tab" value="pendaftar">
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
        <a class="btn" href="company.php?c=<?= $cid ?>&tab=pendaftar">Reset</a>
    </form>
    <p class="muted small"><?= count($rows) ?> pendaftar</p>

    <div class="tbl"><table>
        <thead><tr>
            <th>#</th><th>Nama</th><th>Kontak</th><th>Alamat</th><th>Pendidikan</th><th>Posisi</th><th>Tahap</th>
        </tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="7" class="muted">Tidak ada pendaftar.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $i => $c): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><b><?= e($c['nama']) ?></b></td>
                <td class="small">
                    <?= e($c['email']) ?><br>
                    <?= e($c['telp']) ?>
                </td>
                <td class="small"><?= e($c['alamat']) ?></td>
                <td class="small">
                    <b>IPK <?= e($c['ipk']) ?></b> · <?= e($c['jenjang']) ?><br>
                    <?= e($c['prodi']) ?>, <?= e($c['univ']) ?>
                </td>
                <td><?= e($c['posisi_nama']) ?></td>
                <td><?= e(TAHAP_LABEL[$c['tahap']] ?? $c['tahap']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<dialog id="modal-email" class="modal">
    <form method="post" action="api.php" class="modal-form" id="form-email">
        <input type="hidden" name="company" value="<?= $cid ?>">
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <input type="hidden" name="tahap" value="<?= e($f) ?>">
        <input type="hidden" name="posisi" value="<?= $posF ?>">

        <header class="modal-head">
            <div>
                <h3>Pengaturan email</h3>
                <p class="muted small">Atur isi email, lalu kirim ke pendaftar yang sedang ditampilkan.</p>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Tutup">&times;</button>
        </header>

        <div class="modal-body">
            <div class="info-grid">
                <div>
                    <span class="lbl">Pengirim</span>
                    <span class="val"><?= e($pengirim) ?></span>
                </div>
                <div>
                    <span class="lbl">Penerima</span>
                    <span class="val"><b><?= count($penerima) ?></b> pendaftar · <?= e($tahapLabel) ?> · <?= e($posLabel) ?></span>
                    <?php if ($penerima): ?>
                        <details class="daftar-email">
                            <summary>Lihat daftar email</summary>
                            <div class="small"><?= e(implode(', ', $penerima)) ?></div>
                        </details>
                    <?php endif; ?>
                </div>
            </div>

            <div class="field">
                <label for="email-subjek">Subjek</label>
                <input id="email-subjek" type="text" name="subjek" maxlength="255" required
                       value="<?= e($tpl['subjek']) ?>">
            </div>

            <?php if ($badanTetap): ?>
                <div class="field">
                    <div class="field-head">
                        <label>Badan email</label>
                        <span class="muted small">Desain HTML tetap, tidak diedit di sini</span>
                    </div>
                    <iframe class="html-preview" title="Pratinjau email" srcdoc="<?= e($previewHtml) ?>"></iframe>
                </div>
            <?php else: ?>
                <div class="field">
                    <div class="field-head">
                        <label for="email-isi">Isi email</label>
                        <button type="button" class="chip-btn" data-insert="{nama}" data-target="email-isi">+ {nama}</button>
                    </div>
                    <textarea id="email-isi" name="isi" rows="10" required><?= e($tpl['isi']) ?></textarea>
                    <span class="muted small">{nama} otomatis diganti nama pendaftar saat dikirim.</span>
                </div>

                <details class="pratinjau" open>
                    <summary>Pratinjau untuk <b data-sample-nama><?= e($sampleNama) ?></b></summary>
                    <div class="pratinjau-box" data-sample="<?= e($sampleNama) ?>">
                        <div class="pratinjau-subjek" data-preview="email-subjek"></div>
                        <div class="pratinjau-isi" data-preview="email-isi"></div>
                    </div>
                </details>
            <?php endif; ?>

            <div class="tes-box">
                <div>
                    <b>Coba dulu</b>
                    <span class="muted small">Kirim satu email tes ke alamat Anda. Subjek diberi awalan [TES] dan {nama} diganti "Penguji".</span>
                </div>
                <div class="tes-row">
                    <input type="email" name="tes_ke" placeholder="alamat@contoh.com" aria-label="Alamat email tes">
                    <button name="action" value="email_tes">Kirim email tes</button>
                </div>
            </div>
        </div>

        <footer class="modal-foot">
            <button name="action" value="email_simpan" title="Jadi isian awal setiap kali modal ini dibuka">Simpan sebagai template</button>
            <span class="spacer"></span>
            <button type="button" data-close>Batal</button>
            <button name="action" value="email_buat" class="primary" <?= $penerima ? '' : 'disabled' ?>
                    onclick="return confirm('Kirim email ke <?= count($penerima) ?> pendaftar?')">Kirim email</button>
        </footer>
    </form>
</dialog>

<dialog id="modal-wa" class="modal">
    <form method="post" action="api.php" class="modal-form" id="form-wa">
        <input type="hidden" name="company" value="<?= $cid ?>">
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <input type="hidden" name="tahap" value="<?= e($f) ?>">
        <input type="hidden" name="posisi" value="<?= $posF ?>">

        <header class="modal-head">
            <div>
                <h3>Kirim WhatsApp</h3>
                <p class="muted small">Pesan dikirim ke nomor pendaftar yang sedang ditampilkan. [LINK REGISTRASI PLATFORM] di isi pesan diganti dengan link di bawah.</p>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Tutup">&times;</button>
        </header>

        <div class="modal-body">
            <div class="info-grid">
                <div>
                    <span class="lbl">Penerima</span>
                    <span class="val"><b><?= count($nomorWa) ?></b> nomor WhatsApp · <?= e($tahapLabel) ?> · <?= e($posLabel) ?></span>
                </div>
            </div>

            <div class="field">
                <label for="wa-link">Link registrasi</label>
                <input id="wa-link" type="text" name="link" maxlength="500" required placeholder="https://...">
            </div>

            <div class="field">
                <label for="wa-isi">Isi pesan</label>
                <textarea id="wa-isi" name="isi" rows="14" required><?= e(wa_template($company)) ?></textarea>
            </div>

            <p class="muted small" id="wa-status">Kirim per sesi 20 nomor, dengan jeda 30 detik antar sesi agar tidak diblokir WhatsApp. Jangan tutup jendela saat pengiriman berjalan.</p>
            <div id="wa-laporan"></div>

            <div class="tes-box">
                <div>
                    <b>Coba dulu</b>
                    <span class="muted small">Kirim satu pesan tes ke nomor Anda. Data pendaftar tidak berubah.</span>
                </div>
                <div class="tes-row">
                    <input type="text" name="tes_wa" placeholder="08xxxxxxxxxx" aria-label="Nomor WhatsApp tes">
                    <button name="action" value="wa_tes">Kirim pesan tes</button>
                </div>
            </div>
        </div>

        <footer class="modal-foot">
            <span class="spacer"></span>
            <button type="button" data-close>Batal</button>
            <button name="action" value="wa_kirim" class="primary" <?= $nomorWa ? '' : 'disabled' ?>
                    onclick="return confirm('Kirim WhatsApp ke <?= count($nomorWa) ?> nomor?')">Kirim WhatsApp</button>
        </footer>
    </form>
</dialog>

<dialog id="modal-laporan" class="modal">
    <div class="modal-form">
        <header class="modal-head">
            <div>
                <h3>Laporan pengiriman</h3>
                <p class="muted small" id="lap-subjek">Memuat…</p>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Tutup">&times;</button>
        </header>

        <div class="modal-body">
            <div class="progress"><div class="progress-bar" id="lap-bar"></div></div>
            <div class="lap-stats">
                <div><span class="lbl">Total</span><b id="lap-total">0</b></div>
                <div><span class="lbl">Terkirim</span><b id="lap-ok">0</b></div>
                <div><span class="lbl">Gagal</span><b id="lap-gagal">0</b></div>
                <div><span class="lbl">Antre</span><b id="lap-antre">0</b></div>
            </div>
            <p class="muted small" id="lap-status"></p>
            <div id="lap-daftar"></div>
        </div>

        <footer class="modal-foot">
            <button type="button" id="lap-ulang" hidden>Kirim ulang yang gagal</button>
            <button type="button" id="lap-lanjut" class="primary" hidden>Lanjutkan kirim</button>
            <span class="spacer"></span>
            <button type="button" data-close>Tutup</button>
        </footer>
    </div>
</dialog>
<script src="assets/kirim-email.js?v=001"></script>
<script src="assets/kirim-wa.js?v=001"></script>
