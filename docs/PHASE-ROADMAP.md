# Addar Ghor — Complete phase roadmap

This is the ordered master checklist for all **20 major phases (A01–A20)** and all **65 detailed phases (P01–P65)**. Keep the IDs and order intact; release audits are phases too and must not be skipped.

- Use [FEATURE-TRACKER.md](FEATURE-TRACKER.md) for phase-to-spec and prompt references, including the client PDF page-by-page mapping.
- Use [PROGRESS.md](../PROGRESS.md) for the current status and evidence. This roadmap is the complete scope list, not a second status tracker.
- The full acceptance rules live in [SPEC-1](SPEC-1.md), [SPEC-2](SPEC-2.md), [SPEC-3](SPEC-3.md), [SPEC-4](SPEC-4.md), and each linked prompt in [prompts/](../prompts/); this checklist does not replace them.
- Work on one detailed P-phase at a time. Before starting, read `AGENTS.md`, `PROGRESS.md`, `DECISIONS.md`, `CODEBASE_MAP.md` and the relevant feature card/spec/prompt. The previous P-phase must be **VERIFIED**; if it is not, stop and finish its evidence first.
- Every phase must meet its feature-card requirements, including applicable database/API/admin/client work, all states, bn/en, flags ON/OFF, security, notifications, demo data, tests, screenshots and smoke checks. Record actual evidence and update `PROGRESS.md`, `CODEBASE_MAP.md` and `DECISIONS.md`; never mark a screen VERIFIED without screenshots.
- Current position: The owner deferred feature and phone testing. Part 17 has a Release 3 audit run list, and Part 18 FULL profile code is in progress. Independent audits, owner inputs and live integrations remain tracked in PROGRESS.md.

## A01 — Repository, foundation, design and localization

- [P01](P01.md) — Repository and platform foundations: Flutter flavors, Laravel, PostgreSQL, Redis, Reverb, Filament, local services, CI/scan skeleton and deployment stub.
- [P02](P02.md) — Client design system and debug widget gallery.
- [P03](P03.md) — Bangla-first and English localization, number/date/money formatters, API error mapping and localization parity checks.

## A02 — App shell, networking and API foundation

- [P04](P04.md) — App startup, language selection, onboarding, navigation, route guards, connection states and shared screen states.
- [P05](P05.md) — API networking, token refresh, origin protection, retries, public cache and remote configuration.
- [P06](P06.md) — Versioned API base, response envelopes, rate limits, request logging, queue, scheduler and health checks.

## A03 — Admin base, settings and demo data

- [P07](P07.md) — Filament Bangla/English theme, staff login with required 2FA, roles, permission policies and immutable audit log.
- P08 — Company settings, launch profile, feature flags and public configuration endpoint.
- P09 — Demo-data framework: demo markers, safe seeding, one-click removal and production guard.

## A04 — OTP authentication and account lifecycle

- P10 — SMS provider interface, OTP backend, local fake provider, caps, expiry and attempt limits.
- P11 — Phone login, OTP verification and first-login profile/age/consent flow.
- P12 — Sessions, single-device enforcement, logout, banned/suspended and under-age states.
- P13 — Account deletion and personal-data export.

## A05 — Member administration

- P14 — Admin member list/search/filters, member details and authorized member-management actions.

## A06 — Packages, payments and membership

- [P15](P15.md) — Five editable draft catalog items, bilingual package screens and active/draft publication controls.
- [P16](P16.md) — Payment gateway contract, UddoktaPay integration, orders, server-side verification, webhook security and idempotency.
- [P17](P17.md) — Checkout, payment status recovery, receipts and payment history.
- [P18](P18.md) — Membership eligibility, expiry, renewals, reminders, membership card, single-adda eligibility and six/twelve total bookings with one per calendar month.
- [P19](P19.md) — Admin payment operations, verification, refunds, reports and stuck-payment recovery.

## A07 — Adda, home and announcements

- P20 — Adda creation/management, bookings, cancellation, concurrency-safe seat limits, and atomic monthly/total booking quota enforcement.
- P21 — Home cards, live-show information, daily question/news and related admin content.
- P22 — Bilingual announcements, audience targeting, pinning, scheduling and member history.

## A08 — Notifications

- P23 — FCM/token infrastructure, notification center/settings, channels, deep links and delivery handling.
- P24 — Core notifications for membership, payments, adda, announcements and login/security.

## A09 — Groups and group moderation

- P25 — Groups backend, Reverb events, configurable capacity of 20–200 and join requests.
- P26 — Group chat UI, optimistic sending, offline queue and drafts.
- P27 — Replies, mentions, pin/mute/report, slow mode and moderator tools.
- P28 — Admin group management and join-request approval.

## A10 — Profile and Release 1 audit

- P29 — Member profile/settings, privacy, notification preferences, language and help entry.
- P30 — Release 1 audit: independently audit P01–P29 under CLIENT and FULL, including every screen, route, button, API, admin action, localization state and applicable flag ON/OFF.

## A11 — Private chat and moderation

- P31 — Private-chat requests with accept/decline.
- P32 — Private-chat backend and UI.
- P33 — Chat search, optional typing/read-receipt controls, drafts and retention job.
- P34 — Blocking and reporting in group and private chat.
- P35 — Moderation queue, banned words, separate link and phone-pattern controls, automated moderation and moderator tools.

## A12 — Books and digital library

- P36 — Admin book publishing, multiple PDF versions, licensing and takedown.
- P37 — Member library, categories, search and book details.
- P38 — Secure PDF reader, lazy pages, progress, bookmarks, notes, watermark and screenshot protection.
- P39 — Time-limited offline reading licenses and reading list/guidebook. Retain EPUB under this part as an owner-approved later format.

## A13 — Support and Release 2 audit

- P40 — FAQ, tickets, feedback, versioned policies/consent and copyright takedown.
- P41 — Release 2 audit: independently audit P31–P40 under CLIENT and FULL and applicable flag ON/OFF states.

## A14 — Music

- P42 — Admin music upload, categories, playlists and licensing.
- P43 — Member music player, playlists, favorites and mini/full player.
- P44 — Playback queue, shuffle/repeat, sleep timer, background playback and lock screen. Offline listening remains a later, rights-gated item in this part.

## A15 — QR check-in and adda mode

- P45 — Member QR card, admin QR/manual check-in and attendance.
- P46 — Adda mode controls, scheduled or authorized QR-triggered start, organizer contact and live-show integration.

## A16 — Analytics, automation and updates

- P47 — Privacy-safe analytics and member-retention reports.
- P48 — Scheduled automation, backups with restore test and reports.
- P49 — Direct/Play update modes, staged rollout and rollback.

## A17 — Release 3 audit

- P50 — Release 3 audit: independently audit P42–P49 under relevant launch profiles and applicable flag ON/OFF states.

## A18 — FULL-profile extras

- P51 — Email OTP, minimum-age rules and avatar uploads.
- P52 — Shop backend/admin for paid emoji.
- P53 — Shop UI, composer entitlements and restore flow.
- P54 — Coupons, offers, bundles, gifting and refund requests.
- P55 — Paid-books store, samples, wishlist and reviews.
- P56 — Rewards, badges, referrals, reactions and gamification.
- P57 — FULL-profile notifications and promotion controls.
- P58 — Dark theme, alternate navigation and member-created groups.
- P59 — Quote-of-the-day and birthday notifications.

## A19 — Release 4 audit

- P60 — Release 4 audit: independently audit P51–P59 under CLIENT and FULL; verify every applicable feature flag ON and OFF.

## A20 — Quality, security, accessibility and release

- P61 — Measure performance and APK size against project budgets.
- P62 — OWASP mobile/API security assessment and security regression.
- P63 — Accessibility, Bangla typography, optional Bengali calendar, large text and assistive-technology pass on Android and desktop/tablet admin.
- P64 — Full regression and fresh independent audit of P01–P63 under CLIENT and FULL; verify every applicable flag ON and OFF.
- P65 — Release preparation: signing, Direct/Play builds, deployment/runbook, store checklists, owner assets, full/staged quotation and contractual handover, including optional iOS estimate.

## Final no-skip gate

Before calling a phase complete, run the required phase checks from SPEC-4 and update its feature card and `PROGRESS.md` with real test output and remaining gaps. Release-audit phases (P30, P41, P50, P60, P64) are mandatory; a later phase does not replace an earlier audit. Preserve all open screenshots, integration work, owner decisions and blocked items in the progress record.

Release evidence is tracked in [Part 19](PART-19-AUDIT.md) and [Part 20](PART-20-RELEASE.md).
