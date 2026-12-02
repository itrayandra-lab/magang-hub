// Pengiriman email per potongan (batch). Browser memanggil api.php berulang: tiap panggilan
// mengirim 50 penerima, sampai semua selesai. Berhenti jika jendela ditutup, lanjut lewat "Lanjutkan kirim".
(() => {
    const dlg = document.getElementById('modal-laporan');
    const form = document.getElementById('form-email');
    if (!dlg || !form) return;

    const el = (id) => document.getElementById(id);
    const company = form.querySelector('input[name=company]').value;
    const state = { batch: null, total: 0, berjalan: false, berubah: false };

    const kirim = async (fields) => {
        const fd = new FormData();
        fd.append('ajax', '1');
        for (const [k, v] of Object.entries(fields)) fd.append(k, v);
        return (await fetch('api.php', { method: 'POST', body: fd })).json();
    };

    const render = (d) => {
        const selesai = d.terkirim + d.gagal;
        el('lap-bar').style.width = state.total ? `${(selesai / state.total) * 100}%` : '0';
        el('lap-total').textContent = state.total;
        el('lap-ok').textContent = d.terkirim;
        el('lap-gagal').textContent = d.gagal;
        el('lap-antre').textContent = d.antre;

        let status;
        if (state.berjalan) status = 'Sedang mengirim… jangan tutup jendela ini.';
        else if (d.antre > 0) status = 'Belum selesai. Klik "Lanjutkan kirim" untuk menyelesaikan sisanya.';
        else if (d.gagal > 0) status = `Selesai dengan ${d.gagal} email gagal. Periksa daftar di bawah, lalu kirim ulang.`;
        else status = 'Semua email terkirim.';
        el('lap-status').textContent = status;

        el('lap-ulang').hidden = state.berjalan || d.gagal === 0 || d.antre > 0;
        el('lap-ulang').textContent = `Kirim ulang yang gagal (${d.gagal})`;
        el('lap-lanjut').hidden = state.berjalan || d.antre === 0;
        dlg.querySelectorAll('[data-close]').forEach((b) => (b.disabled = state.berjalan));
    };

    const tampilDaftar = (gagal) => {
        const box = el('lap-daftar');
        box.replaceChildren();
        if (!gagal.length) return;
        const judul = document.createElement('h4');
        judul.textContent = 'Email yang gagal';
        box.append(judul);
        for (const g of gagal) {
            const item = document.createElement('div');
            item.className = 'lap-item';
            const who = document.createElement('div');
            const b = document.createElement('b');
            b.textContent = g.nama;
            const mail = document.createElement('span');
            mail.className = 'muted small';
            mail.textContent = ` · ${g.email}`;
            who.append(b, mail);
            const err = document.createElement('div');
            err.className = 'lap-err small';
            err.textContent = g.error || 'Alasan tidak diketahui';
            item.append(who, err);
            box.append(item);
        }
    };

    const muatLaporan = async () => {
        const d = await kirim({ action: 'email_laporan', company, batch: state.batch });
        if (!d.ok) return alert(d.message);
        state.total = d.total;
        el('lap-subjek').textContent = `${d.subjek} · dibuat ${d.dibuat}`;
        tampilDaftar(d.gagal_list);
        render(d);
    };

    const jalankan = async () => {
        state.berjalan = true;
        state.berubah = true;
        let d;
        do {
            d = await kirim({ action: 'email_proses', company, batch: state.batch });
            if (!d.ok) {
                el('lap-status').textContent = d.message;
                break;
            }
            render(d);
        } while (d.antre > 0);
        state.berjalan = false;
        await muatLaporan();
    };

    const bukaLaporan = async (bid, mulai) => {
        state.batch = bid;
        el('lap-daftar').replaceChildren();
        dlg.showModal();
        await muatLaporan();
        if (mulai) await jalankan();
    };

    // Kirim dari modal Pengaturan email: buat pengiriman, lalu jalankan per potongan
    form.addEventListener('submit', async (ev) => {
        if (ev.submitter?.value !== 'email_buat') return;
        ev.preventDefault();
        const fields = Object.fromEntries(new FormData(form));
        fields.action = 'email_buat';
        const d = await kirim(fields);
        if (!d.ok) return alert(d.message);
        form.closest('dialog').close();
        await bukaLaporan(d.batch, true);
    });

    // Tombol Laporan di riwayat
    document.addEventListener('click', async (ev) => {
        const btn = ev.target.closest('[data-laporan]');
        if (btn) await bukaLaporan(btn.dataset.laporan, false);
    });

    el('lap-lanjut').addEventListener('click', jalankan);
    el('lap-ulang').addEventListener('click', async () => {
        const d = await kirim({ action: 'email_ulang', company, batch: state.batch });
        if (!d.ok) return alert(d.message);
        await jalankan();
    });

    // Setelah selesai, halaman dimuat ulang saat laporan ditutup supaya riwayat ikut terbarui
    dlg.addEventListener('close', () => {
        if (state.berubah) location.reload();
    });
    // Cegah keluar saat masih mengirim
    window.addEventListener('beforeunload', (ev) => {
        if (state.berjalan) {
            ev.preventDefault();
            ev.returnValue = '';
        }
    });
})();
