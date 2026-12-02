<?php
declare(strict_types=1);

/** Jumlah penerima per potongan pengiriman (satu sesi SMTP per potongan). */
const EMAIL_CHUNK = 50;

/**
 * Kirim email via SMTP langsung (tanpa library). Konfigurasi per perusahaan ada di
 * config.php → 'smtp' (kunci = nama perusahaan persis seperti di tabel companies).
 */
function smtp_config(string $namaPerusahaan): array
{
    $s = $GLOBALS['cfg']['smtp'][$namaPerusahaan] ?? null;
    if (!$s || $s['host'] === '' || $s['user'] === '' || $s['pass'] === '') {
        throw new RuntimeException('Konfigurasi SMTP untuk perusahaan ini belum diisi di config.php.');
    }
    return $s;
}

/** Template email perusahaan; jika belum pernah disimpan, pakai teks standar. */
function email_template(array $company): array
{
    $nama = $company['nama'];
    return [
        'subjek' => ($company['email_subjek'] ?? '') ?: 'Undangan Tes Seleksi Magang – ' . $nama,
        'isi' => ($company['email_isi'] ?? '') ?: "Yth. {nama},\n\n"
            . "Terima kasih telah mendaftar magang di $nama.\n"
            . "Anda dinyatakan dapat mengikuti tes seleksi berikutnya.\n\n"
            . "Jadwal tes: [isi tanggal dan waktu]\n"
            . "Tautan tes: [isi tautan]\n\n"
            . "Salam,\nHRD $nama",
    ];
}

/** Kirim satu perintah SMTP dan cek kode balasannya. Membaca semua baris balasan multi-baris. */
function smtp_cmd($f, string $cmd, array $ok): void
{
    if ($cmd !== '') {
        fwrite($f, $cmd . "\r\n");
    }
    do {
        $line = fgets($f, 1024);
        if ($line === false) {
            throw new RuntimeException('Koneksi SMTP terputus.');
        }
    } while (isset($line[3]) && $line[3] === '-');
    if (!in_array((int)substr($line, 0, 3), $ok, true)) {
        throw new RuntimeException('SMTP: ' . trim($line));
    }
}

/** Template HTML tanpa {{ISI}}: badan email tetap dari file, jadi isi dari form tidak wajib. */
function badan_tetap(array $s): bool
{
    if (empty($s['template'])) {
        return false;
    }
    $html = @file_get_contents(dirname(__DIR__) . '/' . $s['template']);
    return $html !== false && !str_contains($html, '{{ISI}}');
}

/** HTML template untuk pratinjau di modal (gambar diarahkan ke folder template, relatif dari halaman). */
function template_preview(array $s, string $subjek): string
{
    $html = file_get_contents(dirname(__DIR__) . '/' . $s['template']);
    $html = str_replace(['{{SUBJEK}}', '{{REGISTRATION_URL}}'],
        [htmlspecialchars($subjek, ENT_QUOTES, 'UTF-8'), htmlspecialchars($s['registration_url'] ?: '#', ENT_QUOTES, 'UTF-8')], $html);
    return preg_replace('/src="([^"\/:]+\.(?:png|jpe?g|gif))"/i', 'src="' . dirname($s['template']) . '/$1"', $html);
}

/**
 * Susun pesan. Tanpa 'template' di config: teks biasa. Dengan 'template': isi dimasukkan ke file HTML
 * (penanda {{SUBJEK}} dan {{ISI}}), dan gambar yang dirujuk src="file.png" dilampirkan inline sebagai cid:.
 */
function susun_pesan(array $s, string $email, string $subjek, string $subjekEnc, string $isi, string $nama): string
{
    $head = "From: {$s['nama']} <{$s['from']}>\r\n"
        . "To: <$email>\r\n"
        . "Subject: $subjekEnc\r\n"
        . "MIME-Version: 1.0\r\n";
    $teks = str_replace('{nama}', $nama, $isi);
    if (empty($s['template'])) {
        return $head . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($teks));
    }

    $root = dirname(__DIR__) . '/';
    $dir = $root . dirname($s['template']) . '/';
    $html = file_get_contents($root . $s['template'])
        ?: throw new RuntimeException('File template email tidak ditemukan.');
    // Template tanpa {{ISI}} dikirim apa adanya (isi sudah tertulis di HTML)
    $html = str_replace(['{{SUBJEK}}', '{{ISI}}', '{{REGISTRATION_URL}}'],
        [htmlspecialchars($subjek, ENT_QUOTES, 'UTF-8'), isi_html($teks),
         htmlspecialchars($s['registration_url'] ?: '#', ENT_QUOTES, 'UTF-8')], $html);

    $gambar = []; // nama file => cid
    $html = preg_replace_callback('/src="([^"\/:]+\.(?:png|jpe?g|gif))"/i', function (array $m) use ($dir, &$gambar): string {
        if (!is_file($dir . $m[1])) {
            return $m[0];
        }
        $gambar[$m[1]] ??= 'img' . (count($gambar) + 1) . '@lunaray';
        return 'src="cid:' . $gambar[$m[1]] . '"';
    }, $html);

    $b = bin2hex(random_bytes(12));
    $pesan = $head . "Content-Type: multipart/related; boundary=\"$b\"\r\n\r\n"
        . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html));
    foreach ($gambar as $file => $cid) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = match ($ext) { 'jpg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', default => 'image/png' };
        $pesan .= "--$b\r\nContent-Type: $mime\r\nContent-Transfer-Encoding: base64\r\n"
            . "Content-ID: <$cid>\r\nContent-Disposition: inline; filename=\"$file\"\r\n\r\n"
            . chunk_split(base64_encode(file_get_contents($dir . $file)));
    }
    return $pesan . "--$b--\r\n";
}

/** Teks isi jadi paragraf HTML: baris kosong = paragraf baru, baris baru = <br>. */
function isi_html(string $teks): string
{
    $out = '';
    foreach (preg_split('/\n\s*\n/', trim($teks)) as $p) {
        $out .= '<p style="margin:0 0 14px;">' . nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8')) . '</p>';
    }
    return $out;
}

/**
 * Kirim satu email per penerima dalam satu sesi SMTP.
 * $penerima = [email => nama]; {nama} di $isi diganti nama masing-masing penerima.
 * Mengembalikan ['ok' => [email terkirim], 'gagal' => [email => alasan]].
 */
function kirim_email_banyak(array $s, array $penerima, string $subjek, string $isi): array
{
    $proto = $s['secure'] === 'ssl' ? 'ssl' : 'tcp';
    $f = @stream_socket_client("$proto://{$s['host']}:{$s['port']}", $errno, $errstr, 20);
    if (!$f) {
        throw new RuntimeException("Tidak bisa terhubung ke server email: $errstr");
    }
    stream_set_timeout($f, 20);

    try {
        smtp_cmd($f, '', [220]);
        smtp_cmd($f, 'EHLO localhost', [250]);
        if ($s['secure'] === 'tls') {
            smtp_cmd($f, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($f, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Gagal mengaktifkan enkripsi TLS.');
            }
            smtp_cmd($f, 'EHLO localhost', [250]);
        }
        smtp_cmd($f, 'AUTH LOGIN', [334]);
        smtp_cmd($f, base64_encode($s['user']), [334]);
        smtp_cmd($f, base64_encode($s['pass']), [235]);

        $from = $s['from'];
        $subjekEnc = '=?UTF-8?B?' . base64_encode($subjek) . '?=';
        $ok = [];
        $gagal = [];
        foreach ($penerima as $email => $nama) {
            try {
                smtp_cmd($f, "MAIL FROM:<$from>", [250]);
                smtp_cmd($f, "RCPT TO:<$email>", [250, 251]);
                $pesan = susun_pesan($s, $email, $subjek, $subjekEnc, $isi, $nama);
                smtp_cmd($f, 'DATA', [354]);
                smtp_cmd($f, $pesan . '.', [250]);
                $ok[] = $email;
            } catch (RuntimeException $ex) {
                $gagal[$email] = $ex->getMessage();
                smtp_cmd($f, 'RSET', [250]);
            }
        }
        smtp_cmd($f, 'QUIT', [221]);
        return ['ok' => $ok, 'gagal' => $gagal];
    } finally {
        fclose($f);
    }
}
