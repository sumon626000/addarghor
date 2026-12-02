# Addar Ghor Flutter client

Run from this directory after starting the local stack from the repository root.

```powershell
flutter pub get
flutter analyze
flutter test
flutter run --flavor dev -d emulator-5554
```

The dev debug build uses http://10.0.2.2:8080 on the Android emulator. Pass --dart-define=API_BASE_URL with an alternate URL when needed. For a connected Android phone, run scripts/local.ps1 -RunApp -PhysicalPhone -Device <adb-device-id> from the repository root, with adb on PATH or supplied via -Adb. It maps the API port with adb reverse. Set --dart-define=HEALTH_LOCALE=en to preview the English health screen in dev debug.

Staging and production require an HTTPS API_BASE_URL. Android release signing and direct/Play distribution are handled in the release phases.
