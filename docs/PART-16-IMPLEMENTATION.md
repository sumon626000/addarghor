# Part 16 analytics, operations and updates

- P47 adds anonymous day-level activity, returning-member aggregates, attendance, bookings, verified-payment totals and counts by installed build. The Super Admin view suppresses nonzero counts below five. There is no message content, phone number or member-level activity listing.
- P48 adds the operations panel, job controls, scheduled cleanup, weekly and monthly aggregate mail reports, encrypted PostgreSQL dumps and verification by restoring the latest dump into a newly created scratch database. The app records results and can mail a backup or verification failure. Background jobs run through the Laravel scheduler.
- P49 adds separate Android direct and play flavors, release administration, bilingual changelogs, 10/50/100 percent stable rollout, minimum-version prompts and withdrawal. Play opens the Play Store. Direct downloads from the app API over HTTPS, verifies SHA-256, checks application ID, exact APK version and signer, then hands the verified package to Android's installer. Installer code and permission are in the direct source set. Withdrawal stops new offers. Recovery for an already installed build needs a corrected, higher build number.

## Operations setup

Provide version-compatible PostgreSQL command-line tools and PHP sodium on the scheduler host. Set a separately stored 32-byte base64 key via `ADDAR_BACKUP_KEY`. Use a private persistent path for `ADDAR_BACKUP_DIRECTORY` and use a separate restore host and account through the `ADDAR_RESTORE_*` settings. Configure the reports recipient and mail transport before enabling reports. The backup includes PostgreSQL data. Uploaded books, music and APK objects need separate storage backups. Run and verify a scratch restore before relying on the backup procedure.

Direct release APK uploads need host PHP and Livewire upload limits large enough for the artifact, a trusted HTTPS API and the same signing key as the installed direct flavor. The Play flavor needs the published matching store listing. Signed builds, camera and install flows, backup/restore execution and production email are pending verification. Earlier automation scopes such as offers and configurable spam auto-mute remain with their feature phases.

2026-12-04 local recovery check passed. The backup service encrypted an isolated PostgreSQL 16 fixture, restored it into a newly created scratch database and removed that scratch database. The source retained all three rows. Live VPS and separate media storage restore are still open.
