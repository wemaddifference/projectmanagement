# ProjectHub mobile app (iOS + Android)

A thin native shell (Capacitor) around the hosted ProjectHub web app. The app loads your deployed site, so web updates reach the phones instantly; the shell adds a real app icon, splash screen and store distribution.

## 0. Before you start

1. Deploy ProjectHub on **HTTPS** (e.g. the Render demo, or your own server).
2. Edit `capacitor.config.json`:
   - `server.url` and `server.allowNavigation` → your site's URL.
   - `appId` → your own reverse-domain id (e.g. `com.yourcompany.projecthub`).

## 1. Android (works on Windows, macOS, Linux)

Needs Node 20+, Android Studio (with an SDK) and JDK 17+.

```bash
cd mobile
npm install
npx cap add android
npx capacitor-assets generate --android     # icons + splash from resources/icon.png
npx cap sync android
npx cap open android                         # opens Android Studio → Run ▶ on a device/emulator
```

Release: Android Studio → **Build → Generate Signed Bundle / APK** → upload the `.aab` to the Google Play Console (one-time $25 developer fee).

## 2. iOS (needs a Mac with Xcode)

```bash
cd mobile
npm install
npx cap add ios
npx capacitor-assets generate --ios
npx cap sync ios
npx cap open ios                             # Xcode → choose your Team → Run ▶
```

Release: Xcode → **Product → Archive → Distribute App** → App Store Connect (Apple Developer Program, $99/year). Apple expects an app to be more than a website: keep the native splash/icon, and consider adding push notifications before submitting.

## No store needed: install as a PWA

Open your site in Safari (iOS: Share → **Add to Home Screen**) or Chrome (Android: menu → **Install app**). It runs full-screen with its own icon.

## Notes

- This shell was not compiled in the build environment (no Android SDK/Xcode there). The web app it loads is tested.
- Push notifications, biometrics, camera upload etc. can be added later with Capacitor plugins.
