// Pengiriman WhatsApp per sesi (20 nomor), lalu jeda 30 detik sebelum sesi berikutnya.
// Browser memanggil api.php berulang dengan offset; jika jendela ditutup, pengiriman berhenti.
(() => {
    const form = document.getElementById('form-wa');
    if (!form) return;
    const status = document.getElementById('wa-status');
    const JEDA_MS = 30000;
    const state = { berjalan: false };

    const tunggu = (ms) => new Promise((r) => setTimeout(r, ms));

    // Daftar lengkap nomor yang berhasil dan yang tidak berhasil
    const tampilLaporan = (okList, gagalList) => {
        const box = document.getElementById('wa-laporan');
        box.replaceChildren();
        const blok = (judul, items, kelas) => {
            const h = document.createElement('h4');
            h.textContent = `${judul} (${items.length})`;
            box.append(h);
            const ul = document.createElement('ul');
            ul.className = `wa-daftar ${kelas}`;
            for (const t of items) {
                const li = document.createElement('li');
                li.textContent = t;
                ul.append(li);
            }
            box.append(ul);
        };
        blok('Berhasil', okList, 'wa-ok');
        if (gagalList.length) blok('Tidak berhasil', gagalList, 'wa-gagal');
    };

    form.addEventListener('submit', async (ev) => {
        if (ev.submitter?.value !== 'wa_kirim') return;
        ev.preventDefault();
        const btn = ev.submitter;
        state.berjalan = true;
        btn.disabled = true;

        let offset = 0;
        let total = 0;
        let ok = 0;
        const okList = [];
        const gagal = [];
        document.getElementById('wa-laporan').replaceChildren();
        try {
            for (;;) {
                const fd = new FormData(form);
                fd.set('action', 'wa_kirim');
                fd.set('ajax', '1');
                fd.set('offset', String(offset));
                const d = await (await fetch('api.php', { method: 'POST', body: fd })).json();
                if (!d.ok) throw new Error(d.message);

                total = d.total;
                ok += d.ok;
                okList.push(...d.ok_list);
                gagal.push(...d.gagal_list);
                offset = d.next;
                tampilLaporan(okList, gagal);

                if (offset >= total) {
                    status.textContent = `Selesai. Berhasil ${ok}, tidak berhasil ${gagal.length}, dari ${total} nomor.`;
                    break;
                }
                status.textContent = `Terkirim ${ok} dari ${total}. Jeda 30 detik sebelum sesi berikutnya…`;
                await tunggu(JEDA_MS);
            }
        } catch (err) {
            status.textContent = `Pengiriman berhenti di ${ok} dari ${total || '?'}: ${err.message}`;
        } finally {
            state.berjalan = false;
            btn.disabled = false;
        }
    });

    window.addEventListener('beforeunload', (ev) => {
        if (state.berjalan) {
            ev.preventDefault();
            ev.returnValue = '';
        }
    });
})();
