// Simpan nilai (penilaian panelis, nilai psikotes) otomatis tanpa reload.
document.addEventListener('change', async (ev) => {
    const el = ev.target;
    if (!el.matches('[data-save]')) return;

    const fd = new FormData();
    fd.append('ajax', '1');
    fd.append('action', el.dataset.action);
    fd.append('company', el.dataset.company);
    fd.append('candidate_id', el.dataset.cand);
    if (el.dataset.kind) fd.append('kind', el.dataset.kind);
    if (el.dataset.panelis) fd.append('panelis_id', el.dataset.panelis);
    fd.append('nilai', el.value);

    el.disabled = true;
    try {
        const res = await fetch('api.php', { method: 'POST', body: fd });
        const j = await res.json();
        if (!j.ok) {
            alert(j.message);
            el.value = el.defaultValue;
            return;
        }
        el.defaultValue = el.value;
        // Perbarui semua sel terkait kandidat ini (rata-rata, rekomendasi, tahap, dst.)
        for (const [key, html] of Object.entries(j.cells || {})) {
            document.querySelectorAll(`[data-calc="${key}"]`).forEach((cell) => (cell.innerHTML = html));
        }
    } catch (err) {
        alert('Gagal menyimpan: ' + err.message);
        el.value = el.defaultValue;
    } finally {
        el.disabled = false;
    }
});

// Kotak pencarian di atas setiap tabel: menyembunyikan baris yang tidak cocok
function addTableSearch() {
    document.querySelectorAll('.tbl').forEach((wrap) => {
        const table = wrap.querySelector('table');
        if (!table || wrap.dataset.searchReady) return;
        wrap.dataset.searchReady = '1';

        const bar = document.createElement('div');
        bar.className = 'tbl-search';
        bar.innerHTML = '<input type="search" placeholder="Cari di tabel ini…">';

        // Jika ada form filter di atas tabel (dalam section yang sama), taruh pencarian di kanannya
        const filt = wrap.parentNode.querySelector('form.filters');
        if (filt && (filt.compareDocumentPosition(wrap) & Node.DOCUMENT_POSITION_FOLLOWING)) {
            bar.classList.add('inline');
            filt.appendChild(bar);
        } else {
            wrap.parentNode.insertBefore(bar, wrap);
        }

        const input = bar.querySelector('input');
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            table.querySelectorAll('tbody tr').forEach((tr) => {
                tr.hidden = q !== '' && !tr.textContent.toLowerCase().includes(q);
            });
        });
    });
}
addTableSearch();

// Modal: buka/tutup (klik di luar kotak juga menutup), dan sisipkan teks (mis. {nama}) di posisi kursor
document.addEventListener('click', (ev) => {
    const open = ev.target.closest('[data-open]');
    if (open) return document.getElementById(open.dataset.open).showModal();

    const dlg = ev.target.closest('dialog');
    if (dlg && (ev.target.closest('[data-close]') || ev.target === dlg)) return dlg.close();

    const ins = ev.target.closest('[data-insert]');
    if (ins) {
        const ta = document.getElementById(ins.dataset.target);
        ta.setRangeText(ins.dataset.insert, ta.selectionStart, ta.selectionEnd, 'end');
        ta.focus();
    }
});

// Pratinjau email: {nama} diganti nama contoh pendaftar, ikut berubah saat mengetik
function updatePratinjau(id) {
    const src = document.getElementById(id);
    if (!src) return;
    document.querySelectorAll(`[data-preview="${id}"]`).forEach((out) => {
        const nama = out.closest('[data-sample]').dataset.sample;
        out.textContent = src.value.split('{nama}').join(nama);
    });
}
document.addEventListener('input', (ev) => {
    if (ev.target.matches('#email-subjek, #email-isi')) updatePratinjau(ev.target.id);
});
document.addEventListener('click', (ev) => {
    if (ev.target.closest('[data-insert]')) setTimeout(() => updatePratinjau('email-isi'));
});
document.addEventListener('DOMContentLoaded', () => {
    updatePratinjau('email-subjek');
    updatePratinjau('email-isi');
});

// Salin link ke clipboard
document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-copy]');
    if (!btn) return;
    const text = btn.dataset.copy;
    const done = () => {
        const label = btn.textContent;
        btn.textContent = 'Tersalin';
        setTimeout(() => (btn.textContent = label), 1500);
    };
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(done, () => prompt('Salin link ini:', text));
    } else {
        prompt('Salin link ini:', text);
    }
});
