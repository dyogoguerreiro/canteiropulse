// Service worker do CanteiroPulse (etapa 7): o diário de obra abre sem internet.
// - Arquivos do build (/build/...): cache primeiro (têm hash no nome).
// - Página do formulário do diário: rede primeiro; sem rede, a última cópia guardada.
// - O resto passa direto (nada de dados da empresa guardado no aparelho além do formulário).
const VERSION = 'cp-v1';
const ASSETS = `${VERSION}-assets`;
const PAGES = `${VERSION}-pages`;
const RDO_FORM = /^\/projects\/\d+\/daily-logs\/create$/;

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k))))
        .then(() => self.clients.claim()));
});

self.addEventListener('message', (event) => {
    // Ao sair do sistema, apaga as páginas guardadas
    if (event.data === 'logout') event.waitUntil(caches.delete(PAGES));
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/fonts/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(caches.open(ASSETS).then(async (cache) => {
            const hit = await cache.match(request);
            if (hit) return hit;
            const response = await fetch(request);
            if (response.ok) cache.put(request, response.clone());
            return response;
        }));
        return;
    }

    if (request.mode === 'navigate' && RDO_FORM.test(url.pathname)) {
        event.respondWith(fetch(request).then((response) => {
            if (response.ok) caches.open(PAGES).then((cache) => cache.put(url.pathname, response.clone()));
            return response;
        }).catch(async () => (await caches.open(PAGES)).match(url.pathname) || Response.error()));
    }
});
