# Codebase map

- app/ is the Flutter Android-first client with an iOS scaffold. lib/main.dart is the P01 localized health screen. android/app/build.gradle.kts defines dev, staging and prod.
- api/ is Laravel. routes/api.php exposes the P01 health endpoint. app/Providers/Filament/ is the Filament panel. config/reverb.php and config/broadcasting.php configure realtime.
- compose.yaml starts PHP, PostgreSQL, Redis, Reverb, a queue worker, Mailpit and MinIO.
- scripts/local.ps1 starts the Windows local environment. scripts/scan.sh wraps the cross-platform scripts/scan.php.
- docs/FEATURE-TRACKER.md maps phases to requirements. PROGRESS.md records evidence and the next phase.
- Run flutter analyze and flutter test from app/. Run php artisan test from api/. Run php scripts/scan.php from the repository root.
