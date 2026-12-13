# Progressive Web App (PWA) Mobile Guide

PlumbingPro ERP runs as a unified, responsive Web ERP on desktop/tablet and an installable **Progressive Web App (PWA)** on Android, iOS, and Chrome/Edge desktop devices.

## 1. Mobile PWA Architecture
- **Manifest**: Served dynamically at `/manifest.webmanifest` (`display: standalone`, `#17365D` theme color, `#F5F7FA` background, `192×192`, `512×512`, `maskable`, and App Shortcuts for Fast POS, Stock, and Parties).
- **Service Worker**: `web/public/sw.js` caches core UI CSS/JS/icons and `offline.html` using scope-relative URLs (compatible with both `/plumbing/` on XAMPP and `/` on Hostinger).
- **Mobile 5-Tab Bottom Navigation**: On screens `< 992px`, a sticky `64px` Stitch bottom app bar switches directly between **Home**, **Sales (POS)**, **Stock**, **Parties (Khata)**, and **More**.
- **Offline POS Queue**: When offline, POS invoices submitted from `#posForm` are stored with a unique `client_uuid` in IndexedDB (`PlumbingProPwaDb`) and synced automatically when online via `POST /pwa/sync-batch` using `SyncService` (preserving server-authoritative stock checks and conflict detection).
- **Camera Barcode Scanning**: On POS, tapping the camera icon launches the browser's `BarcodeDetector` + rear camera scanner.

## 2. Installing the PWA on Mobile Over Wi-Fi (Local XAMPP)
Browsers restrict Service Workers and Camera APIs to HTTPS (`https://...`) or `http://localhost` by default.
1. **Option A — Quick Mobile Browser Testing (HTTP over LAN Wi-Fi)**:
   - Open `http://192.168.29.197/plumbing/` in Chrome on your phone (same Wi-Fi, Port `80` allowed in Windows Firewall).
   - You can tap **⋮ → Add to Home screen** immediately for the standalone app shortcut + 5-tab mobile UI.
2. **Option B — Full Service Worker, Install Prompt & Camera Barcode on Android Chrome over LAN HTTP**:
   - In Android Chrome, open `chrome://flags/#unsafely-treat-insecure-origin-as-secure`.
   - Set it to **Enabled** and add your PC URL (e.g., `http://192.168.29.197`).
   - Relaunch Chrome, open `http://192.168.29.197/plumbing/`, and tap **Install App** when the banner appears.
3. **Production (Hostinger HTTPS)**:
   - Over HTTPS (`https://erp.yourdomain.com/`), Chrome/Edge/Safari automatically enable the Service Worker, one-tap **Install App**, offline fallback, and camera barcode scanning with zero extra configuration.
