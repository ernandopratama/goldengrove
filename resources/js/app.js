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
    // Saklar tema: aktif = mode terang.
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', String(!dark));
    });
}

// Dialog bawaan browser: Esc dan fokus ditangani <dialog>.
document.addEventListener('click', (event) => {
    // Toast diproses lebih dulu agar tombol yang juga menutup dialog tetap memunculkan pesan.
    const toastTrigger = event.target.closest('[data-toast]');
    if (toastTrigger) {
        toast(toastTrigger.dataset.toast, toastTrigger.dataset.toastTone);
    }

    const reveal = event.target.closest('input[data-password-toggle]');
    if (reveal) {
        const field = document.getElementById(reveal.dataset.passwordToggle);
        if (field) {
            field.type = reveal.checked ? 'text' : 'password';
        }
        return;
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
 * validasi tipe dari isi file, ukuran, dan jumlah tetap di server (SR-31). Tombol ajukan aktif hanya bila ada bukti (BR-96)
 * dan isian wajib [data-proof-require] terisi; teks status menyebut apa yang masih kurang.
 */
document.querySelectorAll('[data-proof-form]').forEach((form) => {
    const input = form.querySelector('[data-proof-input]');
    if (!input) return;
    const $ = (sel) => form.querySelector(sel);
    const submit = $('[data-proof-submit]');
    const status = $('[data-proof-status]');
    const required = form.querySelectorAll('[data-proof-require]');
    let hasProof = false;
    const error = $('[data-proof-error]');
    const thumb = $('[data-proof-thumb]');
    let objectUrl = null;

    const sizeLabel = (bytes) => {
        const mb = bytes >= 1024 * 1024;
        return new Intl.NumberFormat(document.documentElement.lang, {
            style: 'unit', unit: mb ? 'megabyte' : 'kilobyte', maximumFractionDigits: mb ? 1 : 0,
        }).format(mb ? bytes / 1024 / 1024 : Math.max(1, bytes / 1024));
    };

    // Status ditulis dari kondisi nyata, bukan satu pesan tetap: belum ada bukti, belum ada layanan, atau keduanya.
    const refresh = () => {
        const missingField = [...required].some((el) => !el.value);
        const ready = hasProof && !missingField;
        if (submit) submit.disabled = !ready;
        if (!status) return;
        status.textContent = ready ? status.dataset.ready
            : (missingField && !hasProof ? status.dataset.needBoth : (missingField ? status.dataset.needField : status.dataset.needProof));
    };
    required.forEach((el) => el.addEventListener('change', refresh));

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
        hasProof = Boolean(ok);
        refresh();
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

// Tab sederhana (pola WAI-ARIA Tabs): klik atau panah kiri/kanan, Home/End. Tanpa animasi (aksi sering, D-046).
document.querySelectorAll('[data-tabs]').forEach((root) => {
    const tabs = [...root.querySelectorAll('[role="tab"]')];
    const select = (tab, focus = false) => {
        tabs.forEach((t) => {
            const on = t === tab;
            t.setAttribute('aria-selected', String(on));
            t.tabIndex = on ? 0 : -1;
            document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
        });
        if (focus) tab.focus();
    };
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => select(tab));
        tab.addEventListener('keydown', (event) => {
            const next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            select(tabs[(next + tabs.length) % tabs.length], true);
        });
    });
});

// Pindah bulan di kalender "Jadwal court" tanpa muat ulang halaman: ambil halaman bulan itu, ganti isi panel kalender saja.
// Gagal (jaringan, 404) atau tautan dibuka dengan Ctrl/Cmd/Shift/Alt: pindah halaman biasa.
document.addEventListener('click', (event) => {
    const nav = event.target.closest('[data-cal-nav]');
    if (!nav || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    const host = nav.closest('[data-cal-panels]');
    if (host.getAttribute('aria-busy') === 'true') return;
    host.setAttribute('aria-busy', 'true');

    fetch(nav.href, { headers: { Accept: 'text/html' } })
        .then((response) => {
            if (!response.ok) throw new Error(String(response.status));
            return response.text();
        })
        .then((html) => {
            const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-cal-panels]');
            if (!fresh) throw new Error('panel');
            host.replaceChildren(...fresh.childNodes);
            history.replaceState(null, '', nav.href);
            const panel = host.querySelector('[role="tabpanel"]:not([hidden])');
            panel?.classList.add('gg-swap-in');
            panel?.querySelector(`[data-cal-nav="${nav.dataset.calNav}"]`)?.focus({ preventScroll: true });
        })
        .catch(() => { window.location.href = nav.href; })
        .finally(() => host.removeAttribute('aria-busy'));
});

// Detail hari di kalender "Jadwal court": klik hari membuka modal, isinya diambil dari endpoint potongan HTML.
// Tanpa JS, atau dengan Ctrl/Cmd/Shift/Alt-klik, tautan tetap membuka layar Jadwal.
const dayDialog = document.getElementById('court-day-dialog');
if (dayDialog) {
    const dayBody = dayDialog.querySelector('[data-court-day-body]');
    const dayTitle = dayDialog.querySelector('h2');
    const dayTitleDefault = dayTitle.textContent;
    const daySkeleton = dayDialog.querySelector('[data-court-day-skeleton]');
    let dayRequest = 0;

    document.addEventListener('click', (event) => {
        // Filter daftar sesi (Semua | Selesai): menyembunyikan baris, tanpa permintaan baru.
        const filter = event.target.closest('[data-day-filter]');
        if (filter) {
            const only = filter.dataset.dayFilter;
            filter.parentElement.querySelectorAll('[data-day-filter]').forEach((b) => b.setAttribute('aria-pressed', String(b === filter)));
            dayBody.querySelectorAll('[data-day-item]').forEach((li) => {
                li.hidden = only !== 'all' && li.dataset.status !== only;
            });
            return;
        }

        // Klik hari di kalender membuka modal; klik court di dalam modal hanya mengganti isinya.
        const link = event.target.closest('[data-cal-day], [data-day-court], [data-hour-detail]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        const mine = ++dayRequest;
        const scroller = dayBody.parentElement;
        const keepScroll = link.hasAttribute('data-day-court') ? scroller.scrollTop : 0;
        dayBody.replaceChildren(daySkeleton.content.cloneNode(true));
        scroller.scrollTop = keepScroll;
        dayTitle.textContent = link.dataset.dialogTitle || dayTitleDefault;
        if (!dayDialog.open) dayDialog.showModal();

        fetch(link.dataset.detailUrl, { headers: { Accept: 'text/html' } })
            .then((response) => {
                if (!response.ok) throw new Error(String(response.status));
                return response.text();
            })
            .then((html) => {
                if (mine === dayRequest) dayBody.innerHTML = html;
            })
            .catch(() => {
                if (mine === dayRequest) dayBody.textContent = dayDialog.dataset.error;
            });
    });
}

// Saklar tampilan "Sesi berjalan per jam": memutar isi kartu antara grafik (depan) dan rincian (belakang).
// Sisi yang tidak tampil di-inert supaya tidak bisa difokus atau diklik.
document.addEventListener('change', (event) => {
    const toggle = event.target.closest('[data-view-toggle]');
    if (!toggle) return;

    const box = toggle.closest('[data-view-switch]');
    const flipped = toggle.checked;
    box.querySelector('[data-flip-inner]').dataset.flipped = String(flipped);
    [['chart', flipped], ['table', !flipped]].forEach(([view, hide]) => {
        const face = box.querySelector(`[data-view="${view}"]`);
        face.inert = hide;
        face.setAttribute('aria-hidden', String(hide));
    });
    box.querySelectorAll('[data-view-label]').forEach((label) => {
        label.dataset.active = String((label.dataset.viewLabel === 'table') === flipped);
    });
});

// Halaman rincian sesi ("Sesi berjalan per jam"): 4 kartu per halaman bila areanya lebar (2 kolom), 2 kartu bila sempit.
// Tombol angka dibuat di sini sesuai jumlah halaman; ukuran halaman mengikuti lebar area (ResizeObserver).
document.querySelectorAll('[data-pager]').forEach((pager) => {
    const items = [...pager.querySelectorAll('[data-pager-item]')];
    const numbers = pager.querySelector('[data-pager-numbers]');
    const prev = pager.querySelector('[data-pager-go="prev"]');
    const next = pager.querySelector('[data-pager-go="next"]');
    const numberClass = 'gg-press tabular inline-flex size-10 cursor-pointer items-center justify-center rounded-full text-sm font-semibold aria-[current=true]:bg-primary aria-[current=true]:text-on-primary aria-[current=false]:text-text aria-[current=false]:hover:bg-surface-2';
    const label = pager.dataset.pagerPageLabel || 'Page';
    let size = 0;
    let page = 0;

    const render = (to) => {
        const pages = Math.ceil(items.length / size);
        page = Math.min(Math.max(to, 0), pages - 1);
        items.forEach((li, i) => { li.hidden = Math.floor(i / size) !== page; });
        if (pages > 5) {
            // Terlalu banyak angka untuk layar sempit: cukup penanda "halaman / jumlah".
            const text = document.createElement('span');
            text.className = 'tabular min-w-20 text-center text-sm font-semibold text-strong';
            text.setAttribute('aria-live', 'polite');
            text.textContent = `${page + 1} / ${pages}`;
            numbers.replaceChildren(text);
        } else numbers.replaceChildren(...Array.from({ length: pages }, (_, i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.dataset.pagerGo = String(i);
            b.className = numberClass;
            b.textContent = String(i + 1);
            b.setAttribute('aria-label', `${label} ${i + 1}`);
            b.setAttribute('aria-current', String(i === page));
            return b;
        }));
        prev.disabled = page === 0;
        next.disabled = page === pages - 1;
    };

    new ResizeObserver(([entry]) => {
        const width = entry.contentRect.width;
        if (width === 0) return;
        const wanted = width >= 576 ? 4 : 2;
        if (wanted === size) return;
        const firstShown = size ? page * size : Math.max(0, items.findIndex((li) => li.hasAttribute('data-pager-now')));
        size = wanted;
        render(Math.floor(firstShown / size));
    }).observe(pager);

    pager.addEventListener('click', (event) => {
        const go = event.target.closest('[data-pager-go]');
        if (!go || go.disabled) return;
        const to = { prev: page - 1, next: page + 1 }[go.dataset.pagerGo] ?? Number(go.dataset.pagerGo);
        if (to !== page) render(to);
    });
});

// Tombol "Ke atas": muncul setelah halaman digulir 240 px, kembali ke puncak (instan bila gerak dikurangi).
document.querySelectorAll('[data-to-top]').forEach((button) => {
    const sync = () => {
        const show = window.scrollY > 240;
        button.dataset.visible = String(show);
        button.hidden = false;
        button.tabIndex = show ? 0 : -1;
        button.setAttribute('aria-hidden', String(!show));
    };
    sync();
    window.addEventListener('scroll', sync, { passive: true });
    button.addEventListener('click', () => {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    });
});

// Dropdown (menu profil): klik pemicu membuka atau menutup; klik di luar atau Esc menutup dan mengembalikan fokus ke pemicu.
document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-menu]').forEach((menu) => {
        const button = menu.querySelector('[data-menu-toggle]');
        const panel = menu.querySelector('[data-menu-panel]');
        if (button.contains(event.target)) {
            panel.hidden = !panel.hidden;
            button.setAttribute('aria-expanded', String(!panel.hidden));
        } else if (!panel.hidden && !panel.contains(event.target)) {
            panel.hidden = true;
            button.setAttribute('aria-expanded', 'false');
        }
    });
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[data-menu]').forEach((menu) => {
        const panel = menu.querySelector('[data-menu-panel]');
        if (panel.hidden) return;
        panel.hidden = true;
        const button = menu.querySelector('[data-menu-toggle]');
        button.setAttribute('aria-expanded', 'false');
        button.focus();
    });
});

// Pita yang menutup sendiri (mis. "Prototipe ..."): tampil sesuai data-auto-dismiss (ms), lalu menciut dan dihapus.
document.querySelectorAll('[data-auto-dismiss]').forEach((banner) => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.setTimeout(() => {
        banner.dataset.gone = 'true';
        window.setTimeout(() => banner.remove(), reduce ? 0 : 400);
    }, Number(banner.dataset.autoDismiss) || 3000);
});

syncThemeLabels();
