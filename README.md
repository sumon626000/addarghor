# Adda Er Ghor

- `app/` contains the Flutter Android app and Gradle wrapper. The package ID is `com.uddarghor.net`.
- `admin/backend/` contains Laravel, Filament and MySQL migrations.
- `admin/firebase/` contains the checked-in Firebase rules.

## Hostinger

Follow the [Hostinger setup guide](admin/deployment/ADMIN_HOSTING_BN.md). Clone the repository into a private directory. The setup command publishes only the web entry point and assets into the staging site root:

```bash
cd admin
cp backend/.env.example backend/.env
# Edit backend/.env with the actual HTTPS site URL and an empty staging database.
bash deployment/ADMIN_STAGE_SETUP.sh /absolute/path/to/staging-web-root
```

Use `https://your-domain/admin/login` to sign in. Set the database username and password in the server's `backend/.env`. The new database uses the included MySQL migrations.

## Flutter APK

Run from `app/` with Flutter 3.44 or later and Dart 3.12 or later:

```sh
flutter pub get
flutter analyze
flutter test
flutter build apk --debug --dart-define=ADDA_API_BASE=https://your-domain
```

For local USB testing, forward the PC API port with `adb reverse`. A debug build accepts `http://127.0.0.1:PORT`. Hosted builds use HTTPS. Guest browsing works without OTP. Live OTP needs Firebase project configuration.
