# Feature tracker

Each phase ID points to its detailed build and acceptance requirements in the listed Part. Use its stable phase ID as the prefix for individual feature cards (see P01.md). Before implementation, enumerate the feature's screens and states, API and admin surfaces, launch profiles or flags, and the evidence required to close the card. PROGRESS.md is the phase status and evidence record.

## 20 major execution phases

| Major phase | Legacy scope | Prompt |
|---|---|---|
| A01 | P01-P03: repo, foundation, design system, localization | [PART-01.md](../prompts/PART-01.md) |
| A02 | P04-P06: app shell, networking, backend | [PART-02.md](../prompts/PART-02.md) |
| A03 | P07-P09: admin base, settings/flags, demo framework | [PART-03.md](../prompts/PART-03.md) |
| A04 | P10-P13: SMS OTP, login, sessions and privacy | [PART-04.md](../prompts/PART-04.md) |
| A05 | P14: member administration | [PART-05.md](../prompts/PART-05.md) |
| A06 | P15-P19: packages, payment, membership and refunds | [PART-06.md](../prompts/PART-06.md) |
| A07 | P20-P22: adda, home and announcements | [PART-07.md](../prompts/PART-07.md) |
| A08 | P23-P24: notification infrastructure and core notifications | [PART-08.md](../prompts/PART-08.md) |
| A09 | P25-P28: groups and admin group management | [PART-09.md](../prompts/PART-09.md) |
| A10 | P29-P30: profile and Release 1 audit | [PART-10.md](../prompts/PART-10.md) |
| A11 | P31-P35: private chat and moderation | [PART-11.md](../prompts/PART-11.md) |
| A12 | P36-P39: books and secure PDF reader | [PART-12.md](../prompts/PART-12.md) |
| A13 | P40-P41: support, policies and Release 2 audit | [PART-13.md](../prompts/PART-13.md) |
| A14 | P42-P44: music admin and player | [PART-14.md](../prompts/PART-14.md) |
| A15 | P45-P46: QR check-in and adda mode | [PART-15.md](../prompts/PART-15.md) |
| A16 | P47-P49: analytics, operations and updates | [PART-16.md](../prompts/PART-16.md) |
| A17 | P50: Release 3 audit | [PART-17.md](../prompts/PART-17.md) |
| A18 | P51-P59: FULL profile extras and feature flags | [PART-18.md](../prompts/PART-18.md) |
| A19 | P60: Release 4 audit | [PART-19.md](../prompts/PART-19.md) |
| A20 | P61-P65: quality, security, accessibility, regression and release | [PART-20.md](../prompts/PART-20.md) |

| ID | Scope (SPEC-4 §A) | Acceptance source |
|---|---|---|
| P01 | repo, Flutter flavors, Laravel, PostgreSQL, Redis, Reverb, Filament, Mailpit/MinIO, scan script, CI skeleton, DEPLOY.md stub | [PART-01.md](../prompts/PART-01.md) |
| P02 | design system and widget gallery (client palette) | [P02.md](P02.md) |
| P03 | localization: Bangla-first ARB, formatters (Bangla digits, month names, money), error-code mapping, missing-key check | [PART-01.md](../prompts/PART-01.md), [P03.md](P03.md) |
| P04 | app shell: splash, language pick, onboarding, six-tab nav (nav_style flag), routing and guards, offline banner, skeleton/empty/error components | [PART-02.md](../prompts/PART-02.md), [P04.md](P04.md) |
| P05 | networking, token refresh, cache layer, remote config fetch | [PART-02.md](../prompts/PART-02.md) |
| P06 | backend base: /api/v1, envelope, rate limits, logging, queues, scheduler, health | [PART-02.md](../prompts/PART-02.md) |
| P07 | admin base: Filament theme bn/en, staff login with 2FA, roles and permission policies, audit log | [PART-03.md](../prompts/PART-03.md) |
| P08 | settings, launch_profile and all feature flags, company info | [PART-03.md](../prompts/PART-03.md) |
| P09 | demo-data framework (is_demo, seed command, one-click removal, production off) | [PART-03.md](../prompts/PART-03.md) |
| P10 | SmsProviderInterface and OTP backend (caps, expiry, attempts, fake provider for local) | [PART-04.md](../prompts/PART-04.md) |
| P11 | phone login UI, OTP UI, first-login profile (nickname availability, DOB, age gate, consent) | [PART-04.md](../prompts/PART-04.md) |
| P12 | sessions, single_device, logout, banned, suspended and under-age screens | [PART-04.md](../prompts/PART-04.md) |
| P13 | account deletion and data export | [PART-04.md](../prompts/PART-04.md) |
| P14 | admin users: list, filters, search, detail, add member, extend, suspend, ban, force logout, CSV, masked phone | [PART-05.md](../prompts/PART-05.md) |
| P15 | packages: admin editor, seed (draft prices), packages and detail screens | [PART-06.md](../prompts/PART-06.md) |
| P16 | GatewayInterface, UddoktaPay, orders, server price, verify, webhook signature, idempotency, dev fake gateway | [PART-06.md](../prompts/PART-06.md) |
| P17 | checkout UI, payment status states, receipts, payment history | [PART-06.md](../prompts/PART-06.md) |
| P18 | membership engine: gate, expiry, reminders, renewal, membership card | [PART-06.md](../prompts/PART-06.md) |
| P19 | admin payments: list, manual verify, auto re-verify, refunds (Super Admin), reports, stuck-payment fixer | [PART-06.md](../prompts/PART-06.md) |
| P20 | adda: admin create and manage, member list and detail, booking and cancel, seats concurrency | [PART-07.md](../prompts/PART-07.md) |
| P21 | home screen cards, live-show card, today's question, good-work news, admin CMS for them | [PART-07.md](../prompts/PART-07.md) |
| P22 | announcements (Body Message): admin compose, pin, schedule, target; member bell, list, detail | [PART-07.md](../prompts/PART-07.md) |
| P23 | notifications infrastructure: FCM, tokens, channels, permission explainer, center, settings, deep links | [PART-08.md](../prompts/PART-08.md) |
| P24 | core notifications set 1 (membership, payment, adda, announcements, login) | [PART-08.md](../prompts/PART-08.md) |
| P25 | groups backend and Reverb, join requests | [PART-09.md](../prompts/PART-09.md) |
| P26 | group chat UI, optimistic send, offline queue, drafts | [PART-09.md](../prompts/PART-09.md) |
| P27 | group features: reply, @mention, pin, mute, report, slow mode, moderator mute | [PART-09.md](../prompts/PART-09.md) |
| P28 | admin groups and join-request approval | [PART-09.md](../prompts/PART-09.md) |
| P29 | profile and settings screens, privacy, notification settings, language, help entry | [PART-10.md](../prompts/PART-10.md) |
| P30 | RELEASE 1 independent audit of P01-P29 (fresh chat, CLIENT and FULL, applicable flags ON/OFF) | [PART-10.md](../prompts/PART-10.md) |
| P31 | chat requests and accept or decline | [PART-11.md](../prompts/PART-11.md) |
| P32 | private chat backend and UI | [PART-11.md](../prompts/PART-11.md) |
| P33 | chat extras: search, typing, seen ticks, drafts, retention job | [PART-11.md](../prompts/PART-11.md) |
| P34 | block and report in both chats | [PART-11.md](../prompts/PART-11.md) |
| P35 | moderation: admin queue, banned words, link filter, auto rules, moderator tools, canned replies | [PART-11.md](../prompts/PART-11.md) |
| P36 | books admin: multi-PDF versions, mandatory license field, publish and schedule, takedown | [PART-12.md](../prompts/PART-12.md) |
| P37 | library UI, categories, search, detail | [PART-12.md](../prompts/PART-12.md) |
| P38 | PDF reader: lazy pages, night and sepia, progress, bookmarks, notes, watermark, FLAG_SECURE | [PART-12.md](../prompts/PART-12.md) |
| P39 | offline download licenses, My reading, Addar Guidebook pinned book | [PART-12.md](../prompts/PART-12.md) |
| P40 | support: FAQ, tickets, feedback, nine policies with versioned consent, copyright takedown | [PART-13.md](../prompts/PART-13.md) |
| P41 | RELEASE 2 independent audit of P31-P40 (CLIENT and FULL, applicable flags ON/OFF) | [PART-13.md](../prompts/PART-13.md) |
| P42 | music admin: upload, categories, playlists, license field | [PART-14.md](../prompts/PART-14.md) |
| P43 | music player, playlists, favorites, mini and full player | [PART-14.md](../prompts/PART-14.md) |
| P44 | queue, shuffle, repeat, sleep timer, background and lock screen | [PART-14.md](../prompts/PART-14.md) |
| P45 | QR member card and admin check-in page, attendance | [PART-15.md](../prompts/PART-15.md) |
| P46 | adda mode screen and scheduler, live-show integration | [PART-15.md](../prompts/PART-15.md) |
| P47 | privacy-safe analytics and member retention reports | [PART-16.md](../prompts/PART-16.md) |
| P48 | automation suite, backups with restore test, weekly and monthly reports | [PART-16.md](../prompts/PART-16.md) |
| P49 | app update system (direct and play modes, staged rollout, rollback) | [PART-16.md](../prompts/PART-16.md) |
| P50 | RELEASE 3 independent audit of P42-P49 (relevant profiles and applicable flags ON/OFF) | [PART-17.md](../prompts/PART-17.md) |
| P51 | email_otp driver, min_age 13 rules, avatar upload | [PART-18.md](../prompts/PART-18.md) |
| P52 | shop backend and admin (five emoji boxes) | [PART-18.md](../prompts/PART-18.md) |
| P53 | shop UI, emoji panel in composer, entitlements, restore | [PART-18.md](../prompts/PART-18.md) |
| P54 | coupons, offers, bundles, gifts, user refund requests | [PART-18.md](../prompts/PART-18.md) |
| P55 | paid books store, free sample, wishlist, reviews | [PART-18.md](../prompts/PART-18.md) |
| P56 | gamification: daily reward, badges, referral, reactions | [PART-18.md](../prompts/PART-18.md) |
| P57 | FULL notification set and promo controls | [PART-18.md](../prompts/PART-18.md) |
| P58 | dark theme, five-tab alternative, member-created groups | [PART-18.md](../prompts/PART-18.md) |
| P59 | extras: quote of the day push, birthday notice | [PART-18.md](../prompts/PART-18.md) |
| P60 | RELEASE 4 independent audit of P51-P59 (CLIENT and FULL; every applicable flag ON/OFF) | [PART-19.md](../prompts/PART-19.md) |
| P61 | performance and APK-size pass against the budget | [PART-20.md](../prompts/PART-20.md) |
| P62 | security pass (OWASP Mobile/API, penetration-style tests) | [PART-20.md](../prompts/PART-20.md) |
| P63 | accessibility and Bangla typography pass for ages 20 to 60 | [PART-20.md](../prompts/PART-20.md) |
| P64 | full regression plus fresh independent audit of P01-P63 under CLIENT and FULL, with every applicable flag ON/OFF | [PART-20.md](../prompts/PART-20.md) |
| P65 | release preparation: signing, direct and play builds, DEPLOY.md, runbook, store checklists, owner task list | [PART-20.md](../prompts/PART-20.md) |


## Specification coverage by module

The phase cards expand these references into individual screen, state and contract checks as each phase begins.

| Spec section | Phases |
|---|---|
| SPEC-1 §§3–4, profiles and hard product rules | P03, P08, P10–P20, P25–P40, P46, P48, P51–P60, P64 |
| SPEC-1 §§5–9, stack, workflow, performance | P01, P05–P09, P48–P50, P61–P65 |
| SPEC-1 §§10–11, design and role policies | P02–P04, P07, P14, P28, P35, P58, P62–P64 |
| SPEC-2 M1–M4, identity, money, booking and Home | P10–P24, P45–P46, P51, P54 |
| SPEC-2 M5–M6, group and private chat | P25–P28, P31–P35, P51, P53, P56, P58 |
| SPEC-2 M7–M8, book and music modules | P36–P39, P42–P44, P55 |
| SPEC-2 M9–M11, profile, FULL features and support | P13, P23, P29, P34, P40, P45, P51–P60 |
| SPEC-3 A1–A15, admin | P07–P09, P14–P16, P19–P23, P28, P35–P36, P40, P42, P45–P49, P52, P54–P60 |
| SPEC-3 B–E, API, database, security and errors | P01, P05–P08, relevant feature phases, P62, P64 |
| SPEC-3 F, notifications | P10, P12–P13, P20–P24, P27–P28, P31–P35, P40, P46, P57, P59 |
| SPEC-3 G, updates | P05, P08, P49, P65 |
| SPEC-4 B–G, phase gates, audits, release and owner decisions | P01–P65; release audits P30, P41, P50, P60 and P64 |

Decide the single-adda pass path by P20, the teen friendship rule by P31, and existing-account continuity when changing authentication mode by P51. Keep the resulting rules and test cases with their phase.

## Client PDF coverage (developer specification v1.0, 12 pages)

| Pages | Existing parts and explicit additions |
|---|---|
| 1–2 | A01–A05, A07–A14 and A20. Android first, web administration, four roles, Bengali first, text-only community, no public feed or calls. Separate optional iOS estimate under P65. |
| 3 | A01 P02–P03 and A02 P04. Exact palette, large controls, bundled Bengali font and phone comparison of compact six tabs versus five with Profile at the top. A07 P21 and A10 P29 cover the listed Home and Profile links. |
| 4, 6 | A04 P10–P13 and A06 P15–P19. OTP, nickname privacy, device controls, the five draft catalog items, bKash/Nagad and card capability, receipts, renewal, six/twelve bookings and at most one per Dhaka calendar month. A07 P20 enforces quota atomically and A15 P45 covers gate check-in. |
| 4–5 | A07 P20–P22, A08 P23–P24, A09 P25–P28 and A11 P31–P35. Booked/available states, YouTube countdown, announcements and Home CMS, 20–200 group capacity, unread badges, reply/mention/pin/mute, join and chat requests, no attachments/paste/share ingress, reports and optional typing/read-receipt controls. |
| 4, 6 | A12 P36–P39 and A14 P42–P44. Licensed library and audio, cover/author/pages/progress, pinned watermarked guidebook, font/zoom/night/bookmarks/last page, expiry-protected offline books, playlists, mini/full player and background controls. EPUB and offline audio remain later items within their own parts. |
| 5–7 | A02 P04, A10 P29, A11 P34, A15 P45–P46 and A20 P63–P64. All wireframe flows, large controls and plain Bangla errors, two-tap report/block, device/offline states, authorized QR or timed Adda mode, silence and restore controls, and organizer contact. |
| 8–9 | A03 P07, A05 P14, A06 P19, A07 P22, A08 P24, A09 P28, A11 P35, A12 P36, A14 P42 and A16 P47. Desktop/tablet admin, dashboard counters/chart, member package and expiry once billing lands, bulk announcements, moderation toggle for links/abusive words/phone patterns, publication licenses and immutable audit trail. |
| 10 | A01 P03, A08 P23, A11 P31–P35, A16 P48 and A20 P61–P64. Android 8+, weak networks, 500–5,000 members, realtime, push, HTTPS, privacy/data deletion, daily backup with tested restore, Bengali number/date and optional calendar, and privacy review before collecting any health-related information. |
| 11–12 | A20 P65. Release gates P30, P41 and P50 match the three proposed delivery stages. Retain full/staged quotation and separate iOS estimate, recurring and change costs, proposed 20/20/30/30 milestone split, ownership, data protection, store accounts, warranty and response times as owner review items. Owner assets include logo, prices, legal text, guidebook/licensed content and announcements. These quotation terms are not application features. |

See the [P65 commercial handover matrix](PART-20-RELEASE.md#commercial-handover-from-the-client-pdf-pages-1112) for the PDF quotation and approval items.
