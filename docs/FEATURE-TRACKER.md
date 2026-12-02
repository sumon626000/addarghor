# Feature tracker

Each phase ID points to its detailed build and acceptance requirements in the listed Part. Use its stable phase ID as the prefix for individual feature cards (see P01.md). Before implementation, enumerate the feature's screens and states, API and admin surfaces, launch profiles or flags, and the evidence required to close the card. PROGRESS.md is the phase status and evidence record.

| ID | Scope (SPEC-4 §A) | Acceptance source |
|---|---|---|
| P01 | repo, Flutter flavors, Laravel, PostgreSQL, Redis, Reverb, Filament, Mailpit/MinIO, scan script, CI skeleton, DEPLOY.md stub | [PART-01.md](../prompts/PART-01.md) |
| P02 | design system and widget gallery (client palette) | [PART-01.md](../prompts/PART-01.md) |
| P03 | localization: Bangla-first ARB, formatters (Bangla digits, month names, money), error-code mapping, missing-key check | [PART-01.md](../prompts/PART-01.md) |
| P04 | app shell: splash, language pick, onboarding, six-tab nav (nav_style flag), routing and guards, offline banner, skeleton/empty/error components | [PART-01.md](../prompts/PART-01.md) |
| P05 | networking, token refresh, cache layer, remote config fetch | [PART-01.md](../prompts/PART-01.md) |
| P06 | backend base: /api/v1, envelope, rate limits, logging, queues, scheduler, health | [PART-01.md](../prompts/PART-01.md) |
| P07 | admin base: Filament theme bn/en, staff login with 2FA, roles and permission policies, audit log | [PART-01.md](../prompts/PART-01.md) |
| P08 | settings, launch_profile and all feature flags, company info | [PART-01.md](../prompts/PART-01.md) |
| P09 | demo-data framework (is_demo, seed command, one-click removal, production off) | [PART-01.md](../prompts/PART-01.md) |
| P10 | SmsProviderInterface and OTP backend (caps, expiry, attempts, fake provider for local) | [PART-02.md](../prompts/PART-02.md) |
| P11 | phone login UI, OTP UI, first-login profile (nickname availability, DOB, age gate, consent) | [PART-02.md](../prompts/PART-02.md) |
| P12 | sessions, single_device, logout, banned, suspended and under-age screens | [PART-02.md](../prompts/PART-02.md) |
| P13 | account deletion and data export | [PART-02.md](../prompts/PART-02.md) |
| P14 | admin users: list, filters, search, detail, add member, extend, suspend, ban, force logout, CSV, masked phone | [PART-02.md](../prompts/PART-02.md) |
| P15 | packages: admin editor, seed (draft prices), packages and detail screens | [PART-03.md](../prompts/PART-03.md) |
| P16 | GatewayInterface, UddoktaPay, orders, server price, verify, webhook signature, idempotency, dev fake gateway | [PART-03.md](../prompts/PART-03.md) |
| P17 | checkout UI, payment status states, receipts, payment history | [PART-03.md](../prompts/PART-03.md) |
| P18 | membership engine: gate, expiry, reminders, renewal, membership card | [PART-03.md](../prompts/PART-03.md) |
| P19 | admin payments: list, manual verify, auto re-verify, refunds (Super Admin), reports, stuck-payment fixer | [PART-03.md](../prompts/PART-03.md) |
| P20 | adda: admin create and manage, member list and detail, booking and cancel, seats concurrency | [PART-04.md](../prompts/PART-04.md) |
| P21 | home screen cards, live-show card, today's question, good-work news, admin CMS for them | [PART-04.md](../prompts/PART-04.md) |
| P22 | announcements (Body Message): admin compose, pin, schedule, target; member bell, list, detail | [PART-04.md](../prompts/PART-04.md) |
| P23 | notifications infrastructure: FCM, tokens, channels, permission explainer, center, settings, deep links | [PART-04.md](../prompts/PART-04.md) |
| P24 | core notifications set 1 (membership, payment, adda, announcements, login) | [PART-04.md](../prompts/PART-04.md) |
| P25 | groups backend and Reverb, join requests | [PART-05.md](../prompts/PART-05.md) |
| P26 | group chat UI, optimistic send, offline queue, drafts | [PART-05.md](../prompts/PART-05.md) |
| P27 | group features: reply, @mention, pin, mute, report, slow mode, moderator mute | [PART-05.md](../prompts/PART-05.md) |
| P28 | admin groups and join-request approval | [PART-05.md](../prompts/PART-05.md) |
| P29 | profile and settings screens, privacy, notification settings, language, help entry | [PART-05.md](../prompts/PART-05.md) |
| P30 | RELEASE 1 audit session (fresh chat, both launch profiles) | [PART-05.md](../prompts/PART-05.md) |
| P31 | chat requests and accept or decline | [PART-06.md](../prompts/PART-06.md) |
| P32 | private chat backend and UI | [PART-06.md](../prompts/PART-06.md) |
| P33 | chat extras: search, typing, seen ticks, drafts, retention job | [PART-06.md](../prompts/PART-06.md) |
| P34 | block and report in both chats | [PART-06.md](../prompts/PART-06.md) |
| P35 | moderation: admin queue, banned words, link filter, auto rules, moderator tools, canned replies | [PART-06.md](../prompts/PART-06.md) |
| P36 | books admin: multi-PDF versions, mandatory license field, publish and schedule, takedown | [PART-07.md](../prompts/PART-07.md) |
| P37 | library UI, categories, search, detail | [PART-07.md](../prompts/PART-07.md) |
| P38 | PDF reader: lazy pages, night and sepia, progress, bookmarks, notes, watermark, FLAG_SECURE | [PART-07.md](../prompts/PART-07.md) |
| P39 | offline download licenses, My reading, Addar Guidebook pinned book | [PART-07.md](../prompts/PART-07.md) |
| P40 | support: FAQ, tickets, feedback, nine policies with versioned consent, copyright takedown | [PART-07.md](../prompts/PART-07.md) |
| P41 | RELEASE 2 audit session | [PART-07.md](../prompts/PART-07.md) |
| P42 | music admin: upload, categories, playlists, license field | [PART-08.md](../prompts/PART-08.md) |
| P43 | music player, playlists, favorites, mini and full player | [PART-08.md](../prompts/PART-08.md) |
| P44 | queue, shuffle, repeat, sleep timer, background and lock screen | [PART-08.md](../prompts/PART-08.md) |
| P45 | QR member card and admin check-in page, attendance | [PART-08.md](../prompts/PART-08.md) |
| P46 | adda mode screen and scheduler, live-show integration | [PART-08.md](../prompts/PART-08.md) |
| P47 | privacy-safe analytics and member retention reports | [PART-08.md](../prompts/PART-08.md) |
| P48 | automation suite, backups with restore test, weekly and monthly reports | [PART-08.md](../prompts/PART-08.md) |
| P49 | app update system (direct and play modes, staged rollout, rollback) | [PART-08.md](../prompts/PART-08.md) |
| P50 | RELEASE 3 audit session | [PART-08.md](../prompts/PART-08.md) |
| P51 | email_otp driver, min_age 13 rules, avatar upload | [PART-09.md](../prompts/PART-09.md) |
| P52 | shop backend and admin (five emoji boxes) | [PART-09.md](../prompts/PART-09.md) |
| P53 | shop UI, emoji panel in composer, entitlements, restore | [PART-09.md](../prompts/PART-09.md) |
| P54 | coupons, offers, bundles, gifts, user refund requests | [PART-09.md](../prompts/PART-09.md) |
| P55 | paid books store, free sample, wishlist, reviews | [PART-09.md](../prompts/PART-09.md) |
| P56 | gamification: daily reward, badges, referral, reactions | [PART-09.md](../prompts/PART-09.md) |
| P57 | FULL notification set and promo controls | [PART-09.md](../prompts/PART-09.md) |
| P58 | dark theme, five-tab alternative, member-created groups | [PART-09.md](../prompts/PART-09.md) |
| P59 | extras: quote of the day push, birthday notice | [PART-09.md](../prompts/PART-09.md) |
| P60 | RELEASE 4 audit session (both flag states) | [PART-09.md](../prompts/PART-09.md) |
| P61 | performance and APK-size pass against the budget | [PART-10.md](../prompts/PART-10.md) |
| P62 | security pass (OWASP Mobile/API, penetration-style tests) | [PART-10.md](../prompts/PART-10.md) |
| P63 | accessibility and Bangla typography pass for ages 20 to 60 | [PART-10.md](../prompts/PART-10.md) |
| P64 | full regression plus fresh independent audits under CLIENT and FULL | [PART-10.md](../prompts/PART-10.md) |
| P65 | release preparation: signing, direct and play builds, DEPLOY.md, runbook, store checklists, owner task list | [PART-10.md](../prompts/PART-10.md) |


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
