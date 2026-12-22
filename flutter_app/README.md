# ProjectHub – Flutter app (Android + iOS)

One Flutter codebase that builds the native **Android** and **iOS** apps. It talks to the ProjectHub Laravel backend through the JSON API (`/api/v1`, see the main README).

## What the app does

Sign in (token based) · Dashboard · My Work (open / done / created by me, tick tasks off) · Projects with task lists and filters · Task detail (status, assignees, priority, due date, subtasks, comments, time logs) · Create / edit / delete tasks · Start / stop timer with a live banner and manual time logging · CRM: pipeline by stage, move deals between stages, leads (search, filter, create), activities (calls, meetings, tasks, notes) · Notifications. Role aware: clients see a read-only subset and no CRM / time tracking.

## Requirements

- Flutter **3.33+** (stable) – <https://docs.flutter.dev/get-started/install>
- Android: Android Studio + SDK. iOS: a Mac with Xcode (Apple's rule, nothing we can change).

## Run it

```bash
cd flutter_app
flutter pub get
flutter run                          # pick your emulator/device
```

The server address defaults to the demo (`https://projecthub-demo.onrender.com`). You can change it on the login screen ("Server settings") or bake in your own:

```bash
flutter run --dart-define=API_BASE=https://your-server.example.com
```

Using a laptop dev server: `php artisan serve --host=0.0.0.0 --port=8000`, then on the **Android emulator** use `http://10.0.2.2:8000`, on the **iOS simulator** `http://127.0.0.1:8000` (plain http is allowed in debug builds only; production must be https).

Demo logins (password `password`): `admin@example.com`, `priya@example.com` (manager), `sam@example.com`, `client@example.com`.

## Build releases

```bash
flutter build appbundle --dart-define=API_BASE=https://your-server.example.com   # Android → Google Play (.aab)
flutter build apk       --dart-define=API_BASE=https://your-server.example.com   # Android → installable .apk
flutter build ipa       --dart-define=API_BASE=https://your-server.example.com   # iOS → App Store (Mac only)
```

Before publishing change the application id (`com.projecthub.projecthub` – Android `applicationId` in `android/app/build.gradle*`, iOS *Bundle Identifier* in Xcode), and set up signing (<https://docs.flutter.dev/deployment/android>, <https://docs.flutter.dev/deployment/ios>).

## Project layout

```
lib/main.dart            app + theme + login gate
lib/api.dart             API client (bearer token, error handling)
lib/state.dart           signed-in user, server address, running timer (secure storage)
lib/screens/             login, home (tabs + timer banner), my_work, projects, task_detail, crm, notifications
lib/widgets.dart         shared widgets (loading/error/refresh view, task tile, avatar, pill)
test/                    unit + widget tests (flutter test)
```

Launcher icons come from `assets/icon.png` (`dart run flutter_launcher_icons`).
