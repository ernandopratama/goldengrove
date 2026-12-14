/*
 * Perilaku kecil tanpa dependency: tema, dialog, toast.
 * Livewire/Alpine dimuat terpisah oleh halaman yang memakai komponen Livewire.
 */

// Tema terang/gelap (D-046). Preferensi disimpan di localStorage.
function setTheme(theme) {
    const root = document.documentElement;
    root.setAttribute('data-theme', theme);
    // Tema dikunci lewat ?theme= (prototipe) atau oleh halaman: ganti tampilan saja, jangan timpa preferensi pengguna.
    if (root.hasAttribute('data-theme-locked')) {
        syncThemeLabels();
        return;
    }
    try {
        localStorage.setItem('gg-theme', theme);
    } catch (e) {
        // Mode privat: preferensi tidak tersimpan, tema tetap berganti.
    }
    syncThemeLabels();
}

function syncThemeLabels() {
    const dark = document.documentElement.getAttribute('data-theme') === 'dark';
    const meta = document.querySelector('meta[name=theme-color]');
    if (meta) meta.content = dark ? meta.dataset.dark : meta.dataset.light;
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-label', dark ? button.dataset.labelLight : button.dataset.labelDark);
    });
}

// Dialog bawaan browser: Esc dan fokus ditangani <dialog>.
document.addEventListener('click', (event) => {
    // Toast diproses lebih dulu agar tombol yang juga menutup dialog tetap memunculkan pesan.
    const toastTrigger = event.target.closest('[data-toast]');
    if (toastTrigger) {
        toast(toastTrigger.dataset.toast, toastTrigger.dataset.toastTone);
    }

    if (event.target.closest('[data-print]')) {
        window.print();
        return;
    }

    const toggle = event.target.closest('[data-theme-toggle]');
    if (toggle) {
        const dark = document.documentElement.getAttribute('data-theme') === 'dark';
        setTheme(dark ? 'light' : 'dark');
        return;
    }

    const opener = event.target.closest('[data-dialog-open]');
    if (opener) {
        event.preventDefault(); // pembuka boleh berupa <a href="#..."> sebagai cadangan tanpa JS
        document.getElementById(opener.dataset.dialogOpen)?.showModal();
        return;
    }

    const closer = event.target.closest('[data-dialog-close]');
    if (closer) {
        closer.closest('dialog')?.close();
        return;
    }

    // Klik di backdrop menutup dialog.
    if (event.target instanceof HTMLDialogElement && event.target.open) {
        const box = event.target.getBoundingClientRect();
        const inside = event.clientX >= box.left && event.clientX <= box.right
            && event.clientY >= box.top && event.clientY <= box.bottom;
        if (!inside) event.target.close();
    }
});

/*
 * Toast (DESIGN_SYSTEM §3). Sukses/info hilang sendiri setelah 4 detik, timer berhenti saat tab
 * tersembunyi; galat (danger) tetap tampil sampai ditutup. Pesan selalu teks yang sudah diterjemahkan server.
 */
const TOAST_ICONS = {
    success: '<path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>',
    danger: '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
    info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
};

export function toast(message, tone = 'success') {
    const region = document.getElementById('gg-toasts');
    if (!region || !message) return;

    const item = document.createElement('div');
    item.className = 'gg-toast';
    item.dataset.tone = TOAST_ICONS[tone] ? tone : 'info';

    const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    icon.setAttribute('viewBox', '0 0 24 24');
    icon.setAttribute('fill', 'none');
    icon.setAttribute('stroke', 'currentColor');
    icon.setAttribute('stroke-width', '2');
    icon.setAttribute('stroke-linecap', 'round');
    icon.setAttribute('stroke-linejoin', 'round');
    icon.setAttribute('aria-hidden', 'true');
    icon.setAttribute('class', 'gg-toast-icon mt-0.5 size-5 shrink-0');
    icon.innerHTML = TOAST_ICONS[item.dataset.tone]; // ikon konstan, bukan data pengguna

    const text = document.createElement('p');
    text.className = 'min-w-0 flex-1 py-0.5';
    text.textContent = message; // teks, bukan HTML (SR-09)

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'gg-press -my-1 inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-md text-muted hover:bg-surface-2';
    close.setAttribute('aria-label', region.dataset.dismissLabel || 'Close');
    close.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-4" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

    item.append(icon, text, close);
    region.append(item);

    let remaining = item.dataset.tone === 'danger' ? Infinity : 4000;
    let timer = null;
    let startedAt = 0;

    const dismiss = () => {
        clearTimeout(timer);
        document.removeEventListener('visibilitychange', onVisibility);
        item.dataset.leaving = '';
        item.addEventListener('transitionend', () => item.remove(), { once: true });
        setTimeout(() => item.remove(), 400); // cadangan bila transisi tidak berjalan
    };
    const start = () => {
        if (remaining === Infinity) return;
        startedAt = Date.now();
        timer = setTimeout(dismiss, remaining);
    };
    const onVisibility = () => {
        if (document.hidden) {
            clearTimeout(timer);
            remaining -= Date.now() - startedAt;
        } else {
            start();
        }
    };

    close.addEventListener('click', dismiss);
    document.addEventListener('visibilitychange', onVisibility);
    start();
}

window.ggToast = toast;

// Saklar yang menampilkan/menyembunyikan bagian form: <input data-reveal="id-bagian">.
document.addEventListener('change', (event) => {
    const id = event.target.dataset?.reveal;
    if (id) document.getElementById(id)?.toggleAttribute('hidden', !event.target.checked);
});

/*
 * Ringkasan form booking: jumlah court × durasi. Hanya tampilan; harga selalu dihitung server (SR-11).
 */
function updateBookingSummary(form) {
    const start = Number(form.querySelector('#b-start')?.value || NaN);
    const end = Number(form.querySelector('#b-end')?.value || NaN);
    const courts = form.querySelectorAll('[data-court-chip]:checked').length;
    const target = form.querySelector('[data-summary]');
    if (!target) return;

    if (!courts || !(end > start)) {
        target.textContent = form.dataset.summaryEmpty;
        return;
    }
    const hours = new Intl.NumberFormat(document.documentElement.lang, { maximumFractionDigits: 1 }).format((end - start) / 60);
    target.textContent = form.dataset.summaryTpl.replace(':courts', courts).replace(':hours', hours);
}

document.querySelectorAll('[data-booking-form]').forEach((form) => {
    form.addEventListener('change', () => updateBookingSummary(form));
    updateBookingSummary(form);
});
/*
 * Unggah bukti bayar (FR-80): pratinjau lokal + cek tipe untuk umpan balik cepat. Tidak mengunggah apa pun;
 * validasi tipe dari isi file, ukuran, dan jumlah tetap di server (SR-31). Tombol ajukan aktif hanya bila ada bukti (BR-96).
 */
document.querySelectorAll('[data-proof-form]').forEach((form) => {
    const input = form.querySelector('[data-proof-input]');
    if (!input) return;
    const $ = (sel) => form.querySelector(sel);
    const submit = $('[data-proof-submit]');
    const status = $('[data-proof-status]');
    const initialStatus = status?.textContent;
    const error = $('[data-proof-error]');
    const thumb = $('[data-proof-thumb]');
    let objectUrl = null;

    const sizeLabel = (bytes) => {
        const mb = bytes >= 1024 * 1024;
        return new Intl.NumberFormat(document.documentElement.lang, {
            style: 'unit', unit: mb ? 'megabyte' : 'kilobyte', maximumFractionDigits: mb ? 1 : 0,
        }).format(mb ? bytes / 1024 / 1024 : Math.max(1, bytes / 1024));
    };

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;

        const isImage = file?.type.startsWith('image/');
        const ok = file && (isImage || file.type === 'application/pdf');
        if (file && !ok) input.value = '';

        error.hidden = !file || ok;
        error.textContent = file && !ok ? input.dataset.badType : '';
        input.toggleAttribute('aria-invalid', Boolean(file && !ok));
        $('[data-proof-empty]').hidden = Boolean(ok);
        $('[data-proof-preview]').hidden = !ok;
        if (submit) submit.disabled = !ok;
        if (status) status.textContent = ok ? status.dataset.ready : initialStatus;
        if (!ok) return;

        $('[data-proof-name]').textContent = file.name; // textContent: nama file tidak dirender sebagai HTML
        $('[data-proof-size]').textContent = sizeLabel(file.size);
        $('[data-proof-pdf]').hidden = isImage;
        thumb.hidden = !isImage;
        if (isImage) {
            objectUrl = URL.createObjectURL(file);
            thumb.src = objectUrl;
        }
    });
});

/*
 * Layar TV (FR-60): jam berdetak tiap detik dan rotasi daftar "Jadwal berikutnya" tiap 15 detik.
 * Tanpa animasi (DESIGN_SYSTEM §2.6). Jam dengan data-frozen (prototipe ?at=) tidak berdetak.
 */
const tvClock = document.querySelector('[data-tv-clock]:not([data-frozen])');
if (tvClock) {
    const pad = (n) => String(n).padStart(2, '0');
    setInterval(() => {
        const d = new Date();
        tvClock.textContent = `${pad(d.getHours())}.${pad(d.getMinutes())}`;
    }, 1000);
}

const tvPages = document.querySelectorAll('[data-tv-page]');
if (tvPages.length > 1) {
    const label = document.querySelector('[data-tv-page-label]');
    let current = 0;
    setInterval(() => {
        tvPages[current].hidden = true;
        current = (current + 1) % tvPages.length;
        tvPages[current].hidden = false;
        if (label) label.textContent = label.dataset.template.replace(':current', current + 1).replace(':total', tvPages.length);
    }, 15000);
}

syncThemeLabels();
