// Golden Grove Front Desk — service worker
// Satu tugas: menerima gambar bukti transfer dari menu "Bagikan" (Android) lalu membuka halaman Bukti transfer.
// Tidak menyimpan halaman aplikasi di cache, jadi versi baru selalu langsung terpakai.
const SHARE_CACHE = 'gg-share';
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', e => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'POST' || !u.pathname.endsWith('/share-target')) return;
  e.respondWith((async () => {
    try {
      const fd = await e.request.formData();
      const f = fd.getAll('proof').find(x => x && x.size) || null;
      const c = await caches.open(SHARE_CACHE);
      const key = new URL('shared-proof', self.registration.scope).href;
      if (f) await c.put(key, new Response(f, { headers: { 'content-type': f.type || 'image/jpeg' } }));
    } catch (err) { /* tetap buka halaman, staf bisa pilih gambar manual */ }
    return Response.redirect(new URL('./#/bukti', self.registration.scope).href, 303);
  })());
});
