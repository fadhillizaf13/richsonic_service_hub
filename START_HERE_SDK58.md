# Richsonic ServiceHub — Expo SDK 58 (Android)

This bundle upgrades the original uploaded SDK 54 app to **Expo SDK 58**. It retains the PHP/MySQL backend and original React Native screens. It is an upgrade package, **not** a tested production release.

## What changed
- `app/package.json`: Expo 58, React Native 0.88.1, React 19.3.0 and SDK 58-matching Expo dependencies; removed unused `@react-native-picker/picker`.
- `app/index.js` (new): registers `App` using Expo's `registerRootComponent`.
- `app/package.json` entry is now `index.js` rather than `node_modules/expo/AppEntry.js`.
- `app/app.json`: removed the invalid `REPLACE_AFTER_EAS_INIT` project ID. Preserve app name, Android package and permission plugins.
- Added `.gitignore` files to avoid committing dependencies or backend secrets.
- Backend files, business UI, and `app/config.js` are unchanged; **you must configure the PC IP** yourself.

## Prerequisites
- Windows laptop running **Node 22.13+**. Check: `node -v` and `npm -v`.
- XAMPP Apache and MySQL running; a populated database from `api/schema.sql` and valid `api/config.php`.
- Android phone with **SDK 58-capable Expo Go** on the same Wi-Fi as your laptop.

## Step A — Set up API on XAMPP
1. Copy `api` to `C:\xampp\htdocs\richsonic_api`.
2. Copy `config.example.php` to `config.php` in the copied API folder. Set MySQL connection info. The empty password example only works if your local MySQL root has no password.
3. Import `api/schema.sql` via phpMyAdmin once you can log in. It includes database creation; update it if you use a managed host.
4. Open: `http://localhost/richsonic_api/index.php?action=health` on your laptop. Expected: `{ "ok": true, "service": "Richsonic PHP API" }`.
5. In PowerShell, run `ipconfig` and copy the Wi-Fi adapter's IPv4 address (example `192.168.1.105`).
6. Update `app/config.js`: `export const API_URL = 'http://192.168.1.105/richsonic_api/index.php';` using **your real IPv4**. If Apache uses another port, include it.
7. On your Android phone's browser, test `http://YOUR_IP/richsonic_api/index.php?action=health`. If it fails, verify Wi-Fi/router isolation and Windows Firewall permissions for Apache on private networks.

## Step B — Install dependencies / start on Windows
Open PowerShell in the **app** folder (not the parent folder):

```powershell
node -v
npm -v
npm install
npx expo install --fix
npx expo-doctor
npx expo start --clear
```

`npm install` needs internet. `expo install --fix` aligns the dependencies to the exact installed SDK 58 patch; `expo-doctor` reports remaining issues. If a React Native version is changed by `--fix`, keep the recommended version.

Open SDK 58 Expo Go on Android, scan the QR code and test sign-in / registration. If Metro port 8081 is already occupied, stop the older Expo process; do not scan a QR from the wrong project.

**Important:** The Expo/Metro tunnel flag (`npx expo start --tunnel`) only tunnels the JavaScript bundle. It does **not** tunnel your local PHP API. Your phone still needs to reach the laptop's backend IP.

## Step C — APK for testing
Local XAMPP IPs are unsuitable for real customers. Set `app/config.js` to a production **HTTPS** API address first if you want to distribute the app beyond your Wi-Fi network.

```powershell
npm install -g eas-cli
eas login
eas init
eas build -p android --profile preview
```

`eas init` will create a real Expo EAS project ID; do not add a placeholder manually. The preview profile produces an installable Android APK. The production profile (`eas build -p android --profile production`) produces an AAB for Play Store submission.

## Troubleshooting
- Red screen: collect the exact red-screen text **and** Metro terminal error. Clear Metro with `npx expo start --clear` after dependency changes.
- `node -v` <22.13: install a compatible Node.js release and reopen your terminal.
- `Network request failed`: the mobile browser must first reach the API health endpoint via Wi-Fi IPv4.
- `Database unavailable`: `config.php`, MySQL, or schema setup is failing; this is not an Expo SDK problem.
- `Project incompatible with Expo Go`: confirm both project (`npx expo config --type public`) and Expo Go use SDK 58.
- `npm ERR!`: run `npx expo install --fix` and `npx expo-doctor` and inspect output before manually forcing versions.

## References
- Expo SDK 58: https://expo.dev/changelog/sdk-58
- Upgrade guide: https://docs.expo.dev/workflow/upgrading-expo-sdk-walkthrough/
- Expo SDK version matrix: https://docs.expo.dev/versions/v58.0.0/
- Custom entry point: https://docs.expo.dev/troubleshooting/application-has-not-been-registered/
