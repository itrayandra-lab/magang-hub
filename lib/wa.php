<?php
declare(strict_types=1);

/** Anti-spam: tiap sesi berisi WA_SESI nomor; antar pesan dalam sesi berjeda WA_JEDA_PESAN_US (mikrodetik). Jeda 30 detik antar sesi diatur di browser (assets/kirim-wa.js). */
const WA_SESI = 20;
const WA_JEDA_PESAN_US = 2000000;

/** Teks undangan standar. [LINK REGISTRASI PLATFORM] diganti tautan registrasi yang diisi di form. */
function wa_template(array $company): string
{
    $nama = $company['nama'];
    return "*UNDANGAN TES SELEKSI MAGANG TAHAP 1*\n\n"
        . "Yth. Calon Peserta Magang,\n\n"
        . "Terima kasih atas partisipasi Anda dalam proses pendaftaran program magang di *$nama*.\n\n"
        . "Kami mengundang Anda untuk mengikuti *Tes Seleksi Magang Tahap 1* yang akan dilaksanakan secara online dengan jadwal berikut:\n\n"
        . "📅 *Hari/Tanggal:* Kamis, 3 Desember 2026\n"
        . "🕖 *Waktu:* 07.00–11.00 WIB\n"
        . "💻 *Pelaksanaan:* Online melalui platform seleksi\n\n"
        . "*PENTING — REGISTRASI AKUN*\n\n"
        . "Sebelum mengikuti tes, seluruh peserta diharapkan melakukan registrasi akun terlebih dahulu melalui tautan berikut:\n\n"
        . "🔗 *[LINK REGISTRASI PLATFORM]*\n\n"
        . "Kami sangat menyarankan agar registrasi diselesaikan *hari ini, Rabu, 2 Desember 2026*, agar akun sudah aktif dan siap digunakan saat pelaksanaan tes besok.\n\n"
        . "Pastikan Anda menggunakan data diri yang benar, dapat masuk (*login*) ke platform, serta menyiapkan perangkat dan koneksi internet yang stabil.\n\n"
        . "Kami berharap seluruh peserta dapat mengikuti proses seleksi dengan baik dan tepat waktu.\n\n"
        . "Terima kasih dan semoga sukses!\n\n"
        . "Hormat kami,\n*Tim Rekrutmen Magang*\n*$nama*";
}

/** Nomor telepon Indonesia (08…, 8…, 628…) → chatId WhatsApp "628…@c.us"; null jika tidak valid. */
function wa_chat_id(string $telp): ?string
{
    $d = preg_replace('/\D/', '', $telp);
    if (str_starts_with($d, '0')) {
        $d = '62' . substr($d, 1);
    } elseif (str_starts_with($d, '8')) {
        $d = '62' . $d;
    }
    return preg_match('/^62\d{8,12}$/', $d) ? $d . '@c.us' : null;
}

/** Kirim satu pesan teks lewat API WhatsApp. Melempar RuntimeException jika gagal. */
function kirim_wa(string $chatId, string $teks): void
{
    $w = $GLOBALS['cfg']['whatsapp'] ?? [];
    if (empty($w['api_key'])) {
        throw new RuntimeException('API WhatsApp belum diisi di config.php.');
    }
    $ch = curl_init($w['api_url']);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['X-Api-Key: ' . $w['api_key'], 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['chatId' => $chatId, 'text' => $teks, 'session' => $w['session']],
            JSON_UNESCAPED_UNICODE),
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    if ($body === false) {
        throw new RuntimeException("Gagal terhubung ke API WhatsApp: $err");
    }
    if ($code < 200 || $code >= 300) {
        throw new RuntimeException("API WhatsApp menolak (HTTP $code): " . mb_substr((string)$body, 0, 200));
    }
}

/** Isi pesan final: [LINK REGISTRASI PLATFORM] diganti tautan registrasi. */
function wa_pesan(string $isi, string $link): string
{
    return str_replace('[LINK REGISTRASI PLATFORM]', $link, $isi);
}
