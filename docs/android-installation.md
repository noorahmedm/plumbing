# Native Android Owner App — Build, Signing & Installation Guide

## 1. Architecture Summary
- **Project Path**: `android/` (standalone Android Studio project, Kotlin + Jetpack Compose + Material 3, MVVM + Repository, Room, DataStore, WorkManager, Retrofit + OkHttp, CameraX + MLKit Barcode, Bluetooth/USB/Wi-Fi ESC/POS & Android Print Framework).
- **Access Restriction**: Owner-only (`is_owner = 1`). Staff accounts are rejected with HTTP 403.

## 2. Google AI Studio & Automated APK Builds via GitHub Actions
- **Important Note on Google AI Studio**: Google AI Studio (`aistudio.google.com`, Build mode → Android) allows interactive browser development, live preview on its HD Emulator, direct **Install on Device** (via Chrome/Edge WebUSB), Google Play Internal Testing upload, and **GitHub repository sync** — however, it **does not provide a direct raw `.apk` download button** and cannot be triggered headlessly from an offline/local agent without a signed-in Google browser session.
- **Combining Google AI Studio with Automated `.apk` Generation**:
  Connect your GitHub repository inside Google AI Studio (or push changes to `android/` on GitHub) so GitHub Actions compiles the `.apk` files automatically without needing Android Studio or a local JDK on Windows:

1. **Debug APK (on every push to `main`/`master` touching `android/` or manual run)**:
   - Workflow: `.github/workflows/android-debug.yml`
   - Go to **GitHub → Actions → Android Debug APK Build & Tests → Artifacts** and download `plumbing-erp-owner-debug-apk`.
2. **Signed Release APK (on tagged release e.g. `v1.0.0`)**:
   - Generate a release keystore locally (do NOT commit it):
     ```bash
     keytool -genkey -v -keystore plumbing-release.jks -keyalg RSA -keysize 2048 -validity 10000 -alias plumbing_owner
     ```
   - Base64-encode the keystore and add these **GitHub Repository Secrets**:
     - `ANDROID_KEYSTORE_BASE64`
     - `ANDROID_KEYSTORE_PASSWORD`
     - `ANDROID_KEY_ALIAS`
     - `ANDROID_KEY_PASSWORD`
   - Push a tag: `git tag v1.0.0 && git push origin v1.0.0`
   - Workflow `.github/workflows/android-release.yml` signs `app-release.apk` and attaches it to the GitHub Release.

## 3. Connecting Android to Local XAMPP vs. Production
- **Android Emulator**: Use `http://10.0.2.2/plumbing/api/v1/` (already set as `DEFAULT_BASE_URL` in `debug` buildType).
- **Physical Android Phone on Wi-Fi**:
  1. Run `ipconfig` on Windows PC (e.g., `192.168.1.25`).
  2. Allow inbound TCP Port `80` in Windows Defender Firewall for Private networks.
  3. On the Android Login screen, set **Server API URL** to `http://192.168.1.25/plumbing/api/v1/`.
  4. Note: `network_security_config.xml` restricts cleartext HTTP to `10.0.2.2` / `localhost` / `127.0.0.1` by default; for LAN HTTP testing in debug, add your LAN IP to `network_security_config.xml` or use HTTPS in production (`https://erp.yourdomain.com/api/v1/`).
