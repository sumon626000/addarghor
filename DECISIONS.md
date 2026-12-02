# Decisions

| Date | Decision | Reason | Phase |
|---|---|---|---|
| 2026-12-02 | Flutter 3.44.5, Android API 26 minimum, Android application ID com.addarghor.addar_ghor | Matches the available SDK and Android 8 scope. Dev and staging have separate IDs. Treat the production ID as provisional until owner confirms publishing identity. | P01 |
| 2026-12-02 | Laravel 13, PHP 8.5, Composer lockfile | The resolved dependencies run on the available PHP 8.5 and CI uses the same runtime. | P01 |
| 2026-12-02 | Filament 5, Reverb 1, Predis 3 and Flysystem S3 adapter | Admin scaffold, realtime server, Redis without a host extension, and S3-compatible storage. | P01 |
| 2026-12-02 | Docker Compose with PostgreSQL 17, Redis 7, Mailpit and source-built MinIO | Reproducible local services. MinIO uses the upstream source release because published image pulls failed. | P01 |
| 2026-12-02 | Dio and Flutter localization generation | Real health requests with a timeout and a bilingual smoke screen using ARB. | P01 |
| 2026-12-02 | Riverpod, go_router and hive_ce are the planned client stack | State management, routing and a lightweight local data store. Install when first used. | P01 |
| 2026-12-02 | Defer Sanctum, socket client, audio, PDF, FCM, Crashlytics and QR packages to their integration phases | Keep the foundation dependencies limited to what it exercises. Record package choices when added. | P01 |
