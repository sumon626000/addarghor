# PROGRESS.md
Statuses: NOT STARTED / IN PROGRESS / IMPLEMENTED / TESTED / VERIFIED / BLOCKED. VERIFIED needs evidence.

Complete ordered checklist: [PHASE-ROADMAP.md](docs/PHASE-ROADMAP.md).

| Phase | Part | Status | Evidence (test output / screenshots / commit) | Notes |
|---|---|---|---|---|
| A01 | 1 | VERIFIED | [P01](docs/P01.md), [P02](docs/P02.md), [P03](docs/P03.md): fresh Android dev builds, bilingual 360 dp/1.3 device captures, live API, 31 Flutter tests, 21 Laravel tests (83 assertions), and scan pass. | 2026-12-03 |
| A02 | 2 | VERIFIED | [P04](docs/P04.md), [P05](docs/P05.md), [P06](docs/P06.md) verified. Flutter rotated a rejected access token and retried its account read against the live local API. | 2026-12-03 |
| A03 | 3 | VERIFIED | [P07](docs/P07.md) bilingual admin and TOTP, [P08](docs/P08.md) settings and live config, [P09](docs/P09.md) demo framework. | Browser walkthrough, 25 Laravel tests, 31 Flutter tests and scan passed. |
| A04 | 4 | IN PROGRESS | [P10](docs/P10.md), [P11](docs/P11.md), [P12](docs/P12.md), [P13](docs/P13.md): local OTP, profile, sessions, export and deletion tested. Live PostgreSQL and bilingual Flutter widget checks passed. | Production SMS provider/sender ID and full bilingual phone walkthrough remain. |
| A05 | 5 | VERIFIED | [P14](docs/P14.md): member list and detail, management actions, masked phone, role-gated CSV and audit verified. | 31 Laravel tests (226 assertions), 33 Flutter tests, bilingual Chrome evidence. |
| A06 | 6 | IN PROGRESS | Android fake-gateway checkout, bilingual receipts, PDF preview and history verified. Membership, reminder queueing and admin payment operations tested. | Live merchant and mail delivery, refund policy, remaining membership settings and payment reporting. |
| A07 | 7 | IMPLEMENTED | [Part 07 implementation](docs/PART-07-IMPLEMENTATION.md) | Device, reservation concurrency and staff feature verification deferred. |
| A08 | 8 | IMPLEMENTED | [Part 08 implementation](docs/PART-08-IMPLEMENTATION.md) | Firebase credentials and delivery verification pending. |
| A09 | 9 | IMPLEMENTED | [Part 09 implementation](docs/PART-09-IMPLEMENTATION.md) | Reverb, offline replay, moderation and device verification deferred. |
| A10 | 10 | IN PROGRESS | [Part 10 profile and audit](docs/PART-10-AUDIT.md) | P29 implemented. P30 independent CLIENT/FULL audit deferred. |
| A11 | 11 | IN PROGRESS | [Part 11 implementation](docs/PART-11-IMPLEMENTATION.md) | Core private chat and moderation coded. Canned responses, automatic action controls and feature verification remain. |
| A12 | 12 | IN PROGRESS | [Part 12 implementation](docs/PART-12-IMPLEMENTATION.md) | Core PDF library and offline reader coded. Approved Guidebook source, catalog cover work and device verification remain. |
| A13 | 13 | IN PROGRESS | [Part 13 support and audit](docs/PART-13-AUDIT.md) | Policy approval and independent P41 verification are open. |
| A14 | 14 | IMPLEMENTED | [Part 14 music](docs/PART-14-IMPLEMENTATION.md) | Approved track catalog and Android playback, network and memory verification are pending. |
| A15 | 15 | IMPLEMENTED | [Part 15 QR and Adda mode](docs/PART-15-IMPLEMENTATION.md) | Staff camera, gate eligibility, audio and mode exit need device verification. |
| A16 | 16 | IN PROGRESS | [Part 16 operations and updates](docs/PART-16-IMPLEMENTATION.md) | Backup/restore deployment, mail, signed build and update verification pending. |
| A17 | 17 | IN PROGRESS | [Release 3 audit run list](docs/PART-17-AUDIT.md) | Fresh CLIENT/FULL device and operational verification deferred. |
| A18 | 18 | IN PROGRESS | [FULL profile implementation](docs/PART-18-IMPLEMENTATION.md) | Live integrations, approved catalog artwork, remaining extras and flag verification pending. |
| A19 | 9 | IN PROGRESS | 2026-12-04 | P60 profile and role matrix prepared. Independent audit open. |
| A20 | 10 | IN PROGRESS | 2026-12-04 | P61-P65 local checks and release tooling. Signed release and device gates open. |

## Detailed phase status (P01-P65)

The full scope and order for these IDs are in [PHASE-ROADMAP.md](docs/PHASE-ROADMAP.md). `TESTED` means test evidence exists; it does not mean the phase is complete or VERIFIED. P01–P03 are VERIFIED. P07–P09 are VERIFIED. P10–P13 are implemented and undergoing full device and production verification.

| Phase | Status | Remaining work / evidence |
|---|---|---|
| [P01](docs/P01.md) | VERIFIED | Fresh phone APK reached the live API in Bangla and English at 360 dp and 1.3 text scale. |
| [P02](docs/P02.md) | VERIFIED | Fresh gallery APK captured in Bangla and English on the phone at 360 dp and 1.3 text scale. |
| [P03](docs/P03.md) | VERIFIED | Instant language switching confirmed on device. Formatters, localized errors, and ARB parity passed. |
| [P04](docs/P04.md) | VERIFIED | Fresh phone build, all six tabs, Bangla/English captures and API retry recovery at 360 dp and 1.3 text scale. |
| [P05](docs/P05.md) | VERIFIED | Live public config and Flutter automatic token rotation/retry passed. |
| [P06](docs/P06.md) | VERIFIED | OpenAPI lint, live API/request IDs, Compose/scheduler and Laravel regression passed. |
| [P07](docs/P07.md) | VERIFIED | Bangla/English Chrome evidence and TOTP browser login. |
| [P08](docs/P08.md) | VERIFIED | Settings and flag ON/OFF verified through browser and HTTP. |
| [P09](docs/P09.md) | VERIFIED | Local demo creation/removal and production guard verified. |
| [P10](docs/P10.md) | TESTED | Live local OTP, cooldown and lockout passed. Production SMS provider and sender ID remain. |
| [P11](docs/P11.md) | TESTED | Profile and age gate API checks and bilingual 360 dp / 1.3 widget flow passed. APK installed. Phone walkthrough and captures remain. |
| [P12](docs/P12.md) | TESTED | Device revocation, isolation, restricted-account routing and live rotation passed. Sanctum bearer checks passed. Phone evidence remains. |
| [P13](docs/P13.md) | TESTED | Live self-export and confirmed account deletion passed. App dialog/device evidence remains. |
| [P14](docs/P14.md) | VERIFIED | Chrome list in both languages and English detail. Role, filter, access, revocation and CSV tests passed. |
| [P15](docs/P15.md) | VERIFIED | Five unpublished draft items, admin edit/publication and bilingual Android walkthrough with the isolated catalog. |
| [P16](docs/P16.md) | TESTED | Server-priced orders, local fake settlement on PostgreSQL, and UddoktaPay contract tests passed. Merchant configuration and end-to-end gateway verification remain. |
| [P17](docs/P17.md) | TESTED | Local Android pending/paid, history, bilingual receipts and PDF preview. Live hosted payment pending. |
| [P18](docs/P18.md) | IN PROGRESS | Access, expiry, renewal, card and scheduled email reminder queueing implemented. Admin settings, live mail delivery and physical card verification remain. |
| [P19](docs/P19.md) | IN PROGRESS | Admin reconciliation, CSV, receipt notices and completed-refund ledger tested. Merchant refund policy and remaining reporting checks open. |
| P20 | IMPLEMENTED | Adda editor, details, bookings, cancellation, calendar handoff and atomic seat and entitlement checks. |
| P21 | IMPLEMENTED | Home sections and order, event and membership summary, live countdown, and bilingual CMS. |
| P22 | IMPLEMENTED | Scheduled pinned announcements, targeting, list, detail and read state. |
| P23 | IMPLEMENTED | Notification center, Android FCM integration, encrypted session tokens, channels, preferences and deep links. |
| P24 | IMPLEMENTED | Booking, membership, payment, announcement and sign-in notice producers. |
| P25 | IMPLEMENTED | Group membership, request approval, capacity checks and private Reverb subscription. |
| P26 | IMPLEMENTED | Text chat, cursor history, optimistic posting and encrypted drafts and outbox. |
| P27 | IMPLEMENTED | Reply, mentions, pins, mute, reports and slow-mode controls. |
| P28 | IMPLEMENTED | Staff-managed groups, approval, membership changes and audited moderation. |
| P29 | IMPLEMENTED | Editable profile, privacy, text size, language, notifications and help entry. |
| P30 | IN PROGRESS | Audit run list and source findings. Independent CLIENT/FULL run deferred. FULL email OTP remains open. |
| P31 | IMPLEMENTED | Exact nickname lookup, requests, acceptance and decline. |
| P32 | IMPLEMENTED | Participant-only private threads and text chat with idempotent sends. |
| P33 | IMPLEMENTED | Search, independent typing and receipt controls, drafts, retry and retention. |
| P34 | IMPLEMENTED | Blocks and reporting in group and private chat. |
| P35 | IN PROGRESS | Independent filters, queues and audited staff review. Canned responses and configurable automatic actions remain. |
| P36 | IMPLEMENTED | License-required PDF editions, scheduling and takedown. |
| P37 | IN PROGRESS | Catalog/search/categories and book detail. Catalog cover work remains. |
| P38 | IMPLEMENTED | Session-scoped page tickets, reader, themes, progress, annotations, watermark and Android secure window. |
| P39 | IN PROGRESS | Encrypted offline reading and My Reading. Approved Guidebook source and device verification pending. |
| P40 | IMPLEMENTED | Support, FAQ, nine policy drafts, versioned consent, staff replies and copyright takedown. Legal content approval pending. |
| P41 | IN PROGRESS | Independent Release 2 audit run list recorded. CLIENT and FULL verification deferred. |
| P42 | IMPLEMENTED | Licensed MP3 administration, categories and curated playlists. |
| P43 | IMPLEMENTED | Music library, search, favorites, member playlists, mini and full player. |
| P44 | IMPLEMENTED | Queue, shuffle, repeat, sleep timer and Android media service configuration. Device verification pending. |
| P45 | IMPLEMENTED | Expiring membership QR, staff check-in, deduplicated attendance and CSV. |
| P46 | IMPLEMENTED | Scheduled and QR-triggered Adda mode, staff override, organizer contact and app/push silence. |
| P47 | IMPLEMENTED | Aggregate activity, returning-member report and version counts with small-cell suppression. |
| P48 | IN PROGRESS | Job panel, encrypted database backup, scratch restore command, cleanup and reports. Restore execution pending. |
| P49 | IMPLEMENTED | Release administration, rollout, withdrawal and Play/Direct update paths. Signed builds and installation pending. |
| P50 | IN PROGRESS | Source review and audit run list complete. Device, backup and update evidence pending. |
| P51 | IN PROGRESS | Email OTP, password recovery, session-bound linking and profile avatar coded. Live email, logged-out legacy migration and teen onboarding policy remain. |
| P52 | IN PROGRESS | Five boxes and licensed catalog editor available. Approved artwork is pending. |
| P53 | IMPLEMENTED | Catalog, checkout, token composer and purchase restore coded. Play billing and device verification pending. |
| P54 | IMPLEMENTED | Timed offers, limited coupons, bundles, gifts and audited refund requests. Provider verification pending. |
| P55 | IMPLEMENTED | Paid books, sample limits, wishlist and moderated reviews. Read-access and checkout verification pending. |
| P56 | IMPLEMENTED | Daily rewards, badges, referrals and group/private reactions with owned emoji. Feature verification pending. |
| P57 | IN PROGRESS | Opt-in capped promotions and gift/referral notices. Remaining event variants and live push verification are open. |
| P58 | IMPLEMENTED | System dark theme flag, existing alternative navigation and FULL group creation. Contrast and flag verification pending. |
| P59 | IMPLEMENTED | Quote and birthday notifications behind the FULL promo flag and user opt-in. Delivery verification pending. |
| P60 | IN PROGRESS | [Audit matrix](docs/PART-19-AUDIT.md) |
| P61 | IN PROGRESS | Local health measured. Signed APK and phone budgets open. |
| P62 | IN PROGRESS | Source and dependency review with email recovery fix. Staging review open. |
| P63 | IN PROGRESS | Contrast and status announcement changes. TalkBack and phone checks open. |
| P64 | IN PROGRESS | Automated checks and regression matrix. Independent walkthrough open. |
| P65 | BLOCKED | Signing inputs missing. [Release and handover](docs/PART-20-RELEASE.md) |

## Feature card template (copy per feature inside the phase)
Feature: ____   Phase: ____
[ ] DB migration + seed   [ ] API + validation + auth + rate limit   [ ] Flutter screens
[ ] All states: loading / empty / error / offline / success / disabled
[ ] bn + en strings   [ ] Admin part (view / edit / on-off)   [ ] Notifications
[ ] Security checks   [ ] Flag ON and OFF behavior   [ ] Unit + widget + API tests   [ ] Demo data
[ ] Screenshots bn+en at 360 dp and large font   [ ] Scan clean   [ ] Smoke test passes
