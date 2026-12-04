# Deployment and operations

Use a staging environment with isolated database, storage and credentials ahead of production. The [Part 20 handover](docs/PART-20-RELEASE.md) tracks verification and owner sign-off.

## Deploy the API

1. Put the Laravel API and admin on a trusted HTTPS origin with Nginx rooted at `api/public`. Configure upstream request scheme and trusted proxies for Laravel, forward secure WebSocket traffic to Reverb, and keep PostgreSQL, Redis, PHP-FPM and Reverb upstream private. Exclude query strings, headers and payloads from access logging. Confirm the public health endpoint returns 200 and the direct download route recognizes HTTPS.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, the production URL and persistent application key. Inject database, queue, Redis, SMTP, Firebase, Reverb, approved payments and backup settings from the deployment secret store. Provision private persistent storage for PDFs, audio and release binaries. Install Poppler, PHP GD and sodium, plus PostgreSQL client tools compatible with the running server. Live SMS is a release dependency if CLIENT uses mobile OTP. Confirm the production provider rather than turning on any local bypass.
3. Back up the current release state and database. Install the locked production Composer dependencies. Run `php artisan migrate --force` after staging the migrations on a restored copy. Refresh Laravel configuration and views. Restart queue and Reverb processes with a supervisor. Run `php artisan schedule:run` every minute under the app service account, and confirm `php artisan schedule:list`, worker health and scheduler job history.
4. Verify the least-privilege staff roles, production feature flags, disabled demo tooling, SMS/email delivery, Firebase push, merchant verification, media authorization, private network boundaries and localized maintenance recovery. Start rollout with a limited cohort only after the release gates pass.

## Build Android distribution files

Run `scripts/release.ps1 -Flavor Direct` and the Play equivalent for signing preflight. Provide the appropriate owner-managed signing config for each channel. With credentials available, use `-Build -ApiOrigin <https-origin> -VersionName <version> -VersionCode <code>`. Keep the private symbol directory, hash manifest and keys under owner access control. Verify the existing Direct signing certificate and update compatibility, and verify the Play upload certificate in the owner store account. Test the signed Direct APK on its intended ABI and Play through the internal track on a low-end phone. Keep the previous approved version and avoid requiring an update until the new version is installable. If needed pause rollout, undo a mandatory gate, or ship a higher-code fixed build. [Flutter Android deployment](https://docs.flutter.dev/deployment/android)

## Recover services

| Incident | Triage and recovery |
|---|---|
| API unavailable | Check TLS, Nginx/PHP-FPM upstream, DB/Redis and queue health. Use the sanitized request ID. Enable the bilingual maintenance notice if the service supports it. Roll back the code where schema compatible or deploy a tested forward fix. Confirm API, realtime and worker recovery. |
| Payment pending | Find the internal order and merchant event in approved dashboards. Check callback/queue health and run `php artisan payment:recheck` through the approved deployment. Reconcile against the vendor result before entitlement changes, and record the resolution. |
| SMS delayed or missing | Check configured provider, quota, queue, credentials, rate limits and delivery receipts. Use a staging test identity for live verification. Confirm OTP recovery without weakening throttles. |
| Database volume full | Check filesystem, WAL, backups and retention. Expand capacity or offload eligible old archives after confirming backup coverage. Validate writes, queue throughput and monitoring after recovery. |
| Backup/restore | Set the encrypted backup and isolated restore configuration in [Part 16](docs/PART-16-IMPLEMENTATION.md). Use `php artisan ops:run backup` and `php artisan ops:run verify`, off-host protected copies, separate media/object backups and a scratch restore. Check representative row counts, relationships and media access. Keep the backup key separate and record restore time and recovery point. |
