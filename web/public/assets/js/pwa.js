(() => {
    const basePath = (window.__ERP_BASE__ || '').replace(/\/$/, '');
    const swUrl = basePath + '/sw.js';
    const scopeUrl = (basePath || '') + '/';

    // 1. Register Service Worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(swUrl, { scope: scopeUrl }).catch(() => {
                // Ignore on non-HTTPS LAN origins unless enabled in browser flags
            });
        });
    }

    // 2. PWA Install Prompt (Chrome / Android / Edge Desktop)
    let deferredInstallPrompt = null;
    const installBtns = () => document.querySelectorAll('.js-pwa-install-btn');

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredInstallPrompt = e;
        installBtns().forEach((btn) => btn.classList.remove('d-none'));
    });

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-pwa-install-btn');
        if (!btn || !deferredInstallPrompt) return;
        deferredInstallPrompt.prompt();
        await deferredInstallPrompt.userChoice;
        deferredInstallPrompt = null;
        installBtns().forEach((b) => b.classList.add('d-none'));
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        installBtns().forEach((b) => b.classList.add('d-none'));
    });

    // 3. IndexedDB Offline Queue for POS Bills
    const DB_NAME = 'PlumbingProPwaDb';
    const STORE = 'pending_ops';

    function openDb() {
        return new Promise((resolve, reject) => {
            if (!('indexedDB' in window)) {
                reject(new Error('IndexedDB unavailable'));
                return;
            }
            const req = indexedDB.open(DB_NAME, 1);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(STORE)) {
                    db.createObjectStore(STORE, { keyPath: 'client_uuid' });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function getPendingOps() {
        try {
            const db = await openDb();
            return await new Promise((resolve, reject) => {
                const tx = db.transaction(STORE, 'readonly');
                const req = tx.objectStore(STORE).getAll();
                req.onsuccess = () => resolve(req.result || []);
                req.onerror = () => reject(req.error);
            });
        } catch {
            return [];
        }
    }

    async function queueOfflineOp(op) {
        const db = await openDb();
        return await new Promise((resolve, reject) => {
            const tx = db.transaction(STORE, 'readwrite');
            tx.objectStore(STORE).put(op);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function removeOp(clientUuid) {
        const db = await openDb();
        return await new Promise((resolve, reject) => {
            const tx = db.transaction(STORE, 'readwrite');
            tx.objectStore(STORE).delete(clientUuid);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function updateStatusUi() {
        const badge = document.getElementById('pwaNetStatusPill');
        const pending = await getPendingOps();
        if (!badge) return;
        if (!navigator.onLine) {
            badge.className = 'stitch-pill stitch-pill-warning cursor-pointer';
            badge.textContent = pending.length > 0 ? `Offline (${pending.length} queued)` : 'Offline';
        } else if (pending.length > 0) {
            badge.className = 'stitch-pill stitch-pill-primary';
            badge.textContent = `Syncing ${pending.length}...`;
        } else {
            badge.className = 'stitch-pill stitch-pill-success';
            badge.textContent = 'Online';
        }
    }

    async function flushPendingOps() {
        if (!navigator.onLine) {
            await updateStatusUi();
            return;
        }
        const pending = await getPendingOps();
        if (pending.length === 0) {
            await updateStatusUi();
            return;
        }
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
        try {
            const res = await fetch(basePath + '/pwa/sync-batch', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrf
                },
                body: JSON.stringify({ operations: pending })
            });
            if (!res.ok) return;
            const json = await res.json();
            const results = (json.data && json.data.results) || [];
            for (const r of results) {
                if (r.status === 'synchronized' || r.status === 'conflict') {
                    await removeOp(r.client_uuid);
                }
            }
        } catch {
            // Will retry on next online event
        }
        await updateStatusUi();
    }

    // Intercept POS submit only when offline
    document.addEventListener('DOMContentLoaded', () => {
        updateStatusUi();
        flushPendingOps();

        const posForm = document.getElementById('posForm');
        if (posForm) {
            posForm.addEventListener('submit', async (e) => {
                if (navigator.onLine) return;
                e.preventDefault();

                const fd = new FormData(posForm);
                const items = [];
                const itemIndices = new Set();
                for (const [k] of fd.entries()) {
                    const m = k.match(/^items\[(\d+)\]\[variant_id\]$/);
                    if (m) itemIndices.add(m[1]);
                }
                itemIndices.forEach((idx) => {
                    items.push({
                        variant_id: Number(fd.get(`items[${idx}][variant_id]`)),
                        unit_id: Number(fd.get(`items[${idx}][unit_id]`)),
                        qty: String(fd.get(`items[${idx}][qty]`) || '1'),
                        unit_price: String(fd.get(`items[${idx}][unit_price]`) || '0')
                    });
                });
                if (items.length === 0) {
                    alert('Please add at least one product before saving offline.');
                    return;
                }

                const payments = [];
                ['0', '1'].forEach((pIdx) => {
                    const amt = parseFloat(fd.get(`payments[${pIdx}][amount]`) || '0');
                    if (amt > 0) {
                        payments.push({
                            payment_mode: String(fd.get(`payments[${pIdx}][payment_mode]`) || 'cash'),
                            amount: amt.toFixed(2)
                        });
                    }
                });

                const clientUuid = (crypto && crypto.randomUUID)
                    ? crypto.randomUUID()
                    : 'pwa-' + Date.now() + '-' + Math.random().toString(16).slice(2);

                await queueOfflineOp({
                    client_uuid: clientUuid,
                    operation_type: 'sale',
                    payload: {
                        customer_id: Number(fd.get('customer_id') || 1),
                        warehouse_id: Number(fd.get('warehouse_id') || 1),
                        invoice_date: String(fd.get('invoice_date') || ''),
                        price_tier: String(fd.get('price_tier') || 'retail'),
                        is_gst: fd.get('is_gst') ? 1 : 0,
                        bill_discount: String(fd.get('bill_discount') || '0'),
                        items,
                        payments
                    }
                });

                await updateStatusUi();
                alert('You are offline. Invoice queued locally (' + clientUuid.slice(0, 8) + ') and will sync automatically when reconnected.');
                posForm.reset();
            });
        }
    });

    window.addEventListener('online', () => { flushPendingOps(); });
    window.addEventListener('offline', () => { updateStatusUi(); });
})();
