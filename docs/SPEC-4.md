# SPEC-4 — Phases, audits, release, reports, conflict register

A. PHASES (20 major phases; never start a phase until the previous one is VERIFIED). P01-P65 remain as stable legacy requirement IDs and are grouped into 20 prompts/PART-01.md to PART-20.md.

RELEASE 1 (client phase 1: login, home, membership and payment, booking, profile, group chat, admin core)
P01 repo, Flutter flavors, Laravel, PostgreSQL, Redis, Reverb, Filament, Mailpit/MinIO, scan script, CI skeleton, DEPLOY.md stub
P02 design system and widget gallery (client palette)
P03 localization: Bangla-first ARB, formatters (Bangla digits, month names, money), error-code mapping, missing-key check
P04 app shell: splash, language pick, onboarding, six-tab nav (nav_style flag), routing and guards, offline banner, skeleton/empty/error components
P05 networking, token refresh, cache layer, remote config fetch
P06 backend base: /api/v1, envelope, rate limits, logging, queues, scheduler, health
P07 admin base: Filament theme bn/en, staff login with 2FA, roles and permission policies, audit log
P08 settings, launch_profile and all feature flags, company info
P09 demo-data framework (is_demo, seed command, one-click removal, production off)
P10 SmsProviderInterface and OTP backend (caps, expiry, attempts, fake provider for local)
P11 phone login UI, OTP UI, first-login profile (nickname availability, DOB, age gate, consent)
P12 sessions, single_device, logout, banned, suspended and under-age screens
P13 account deletion and data export
P14 admin users: list, filters, search, detail, add member, extend, suspend, ban, force logout, CSV, masked phone
P15 packages: admin editor, seed (draft prices), packages and detail screens
P16 GatewayInterface, UddoktaPay, orders, server price, verify, webhook signature, idempotency, dev fake gateway
P17 checkout UI, payment status states, receipts, payment history
P18 membership engine: gate, expiry, reminders, renewal, membership card
P19 admin payments: list, manual verify, auto re-verify, refunds (Super Admin), reports, stuck-payment fixer
P20 adda: admin create and manage, member list and detail, booking and cancel, seats concurrency
P21 home screen cards, live-show card, today's question, good-work news, admin CMS for them
P22 announcements (Body Message): admin compose, pin, schedule, target; member bell, list, detail
P23 notifications infrastructure: FCM, tokens, channels, permission explainer, center, settings, deep links
P24 core notifications set 1 (membership, payment, adda, announcements, login)
P25 groups backend and Reverb, join requests
P26 group chat UI, optimistic send, offline queue, drafts
P27 group features: reply, @mention, pin, mute, report, slow mode, moderator mute
P28 admin groups and join-request approval
P29 profile and settings screens, privacy, notification settings, language, help entry
P30 RELEASE 1 audit session (fresh chat, both launch profiles)

RELEASE 2 (client phase 2: private chat, books and reader, full moderation)
P31 chat requests and accept or decline
P32 private chat backend and UI
P33 chat extras: search, typing, seen ticks, drafts, retention job
P34 block and report in both chats
P35 moderation: admin queue, banned words, link filter, auto rules, moderator tools, canned replies
P36 books admin: multi-PDF versions, mandatory license field, publish and schedule, takedown
P37 library UI, categories, search, detail
P38 PDF reader: lazy pages, night and sepia, progress, bookmarks, notes, watermark, FLAG_SECURE
P39 offline download licenses, My reading, Addar Guidebook pinned book
P40 support: FAQ, tickets, feedback, nine policies with versioned consent, copyright takedown
P41 RELEASE 2 audit session

RELEASE 3 (client phase 3: music, adda mode, QR check-in, analytics)
P42 music admin: upload, categories, playlists, license field
P43 music player, playlists, favorites, mini and full player
P44 queue, shuffle, repeat, sleep timer, background and lock screen
P45 QR member card and admin check-in page, attendance
P46 adda mode screen and scheduler, live-show integration
P47 privacy-safe analytics and member retention reports
P48 automation suite, backups with restore test, weekly and monthly reports
P49 app update system (direct and play modes, staged rollout, rollback)
P50 RELEASE 3 audit session

RELEASE 4 (FULL profile extras, every one behind its flag)
P51 email_otp driver, min_age 13 rules, avatar upload
P52 shop backend and admin (five emoji boxes)
P53 shop UI, emoji panel in composer, entitlements, restore
P54 coupons, offers, bundles, gifts, user refund requests
P55 paid books store, free sample, wishlist, reviews
P56 gamification: daily reward, badges, referral, reactions
P57 FULL notification set and promo controls
P58 dark theme, five-tab alternative, member-created groups
P59 extras: quote of the day push, birthday notice
P60 RELEASE 4 audit session (both flag states)

FINAL
P61 performance and APK-size pass against the budget
P62 security pass (OWASP Mobile/API, penetration-style tests)
P63 accessibility and Bangla typography pass for ages 20 to 60
P64 full regression plus fresh independent audits under CLIENT and FULL
P65 release preparation: signing, direct and play builds, DEPLOY.md, runbook, store checklists, owner task list

B. PHASE PROMPT (use at the start of each phase if you work phase by phase)
Read AGENTS.md (master rules), PROGRESS.md, DECISIONS.md and CODEBASE_MAP.md. Do ONLY phase <ID> from the phase list: <paste its row>.
1. Confirm the previous phase is VERIFIED in PROGRESS.md; if not, stop and say so.
2. Write the feature card for this phase listing screens, states, endpoints, tables, admin parts, strings, notifications, flags and tests; then implement all of it.
3. Use only the design system and shared widgets. Add bn and en strings for everything. Test flagged features with the flag ON and OFF.
4. Run flutter analyze, flutter test, php artisan test, scripts/scan.sh and the smoke test; paste real output.
5. Screenshot every new or changed screen in bn and en at 360 dp and large font; fix overflow and clipped Bangla; re-check.
6. Update PROGRESS.md, CODEBASE_MAP.md, DECISIONS.md; commit '<ID>: ...' and tag.
7. End with: done and not-done list from the card, evidence, up to 10 steps for me to check on the emulator and phone, anything BLOCKED. Do not start the next phase.

C. AUDIT PROMPT (new chat after each release block and at P64)
You are an independent auditor who did not write this code; assume hidden gaps. Scope: phases <FROM> to <TO>.
1. List every promised screen, button, dialog, endpoint, admin action, notification, flag and string from PROGRESS.md and the feature cards.
2. Run scripts/scan.sh, flutter analyze and all tests; report real output.
3. Run the app. For EVERY screen and state open it, screenshot in bn and en at 360 dp and large font, press EVERY button and follow EVERY route. Repeat under launch_profile CLIENT and FULL, and for each flag ON and OFF.
4. Find dead buttons, fake data, missing states, missing or mixed-language text, overflow, clipped Bangla, small tap targets, inconsistent design, missing admin control, missing notifications, slow screens.
5. Security tests: read another member's data (IDOR), non-admin calling admin routes, moderator calling admin-only actions, sending images or files or voice through the chat API, pasting an image or sharing into the app, replaying a payment webhook, paying twice, overbooking an adda with concurrent requests, exceeding OTP and rate limits, using an expired membership, using a revoked token, reading a paid PDF without a token.
6. Regression: run the smoke test across earlier phases.
7. Fix everything found, re-test, re-screenshot.
8. Output a table item | VERIFIED with evidence / FAILED / BLOCKED | fix commit. Any FAILED or unverified item means the phases are not complete.

D. TEST PLAN (every phase)
Unit (OTP, age, expiry math, price calculation, seat counting, validators), widget (screens and states, bn and en), integration (login to payment to booking to chat to reading), API (contracts, error codes, roles), DB (constraints, migrations, concurrency), security (SPEC-3 section D), regression, performance (scrolling, cold start, memory, APK size). Expected results are written in the feature card before coding.

E. RELEASE READINESS (AI part, final phase P65)
flutter analyze clean; tests run; debug code and logs removed; R8 and ABI split; permissions reviewed (no camera, gallery, location, contacts; notifications, internet, audio, foreground service only); production API and keys through secure config; demo data switch off; release signing configured; direct APK and play AAB actually built and launched on a real low-end phone; deployment guide, backup and restore tested on a copy; runbook for: server down, payment stuck, SMS not arriving, database full; store listing text in bn and en; Data Safety answers. Never call the app release-ready without a verified release build.
OWNER TASKS (the AI only reminds you): keystore creation and multiple safe backups; VPS, domain, SSL, Cloudflare; SMS provider account and sender ID; UddoktaPay live merchant, webhook URL and a small real-money test; card gateway decision; Firebase project; email DNS (SPF, DKIM, DMARC); company details in settings; lawyer review of Terms and Privacy under Bangladesh law; written licenses for every book and song; Play Console account and its payment-policy check for digital goods; store accounts in the company's name; closed test with 5 to 10 real members; first admin accounts with 2FA; moderators ready; launch-day watch for 24 to 72 hours; rollback plan.

F. FINAL REPORT (required at the end of every release block)
1 feature summary, 2 functionality implemented, 3 advanced functionality, 4 screens, 5 components, 6 files changed, 7 API changes, 8 database changes, 9 security implementation, 10 test results (real), 11 visual audit, 12 functional audit, 13 regression, 14 known issues, 15 blocked items, 16 build status, 17 production readiness. Separate verified, unverified, blocked and incomplete work.

G. CONFLICT REGISTER (client PDF versus owner conversation)
| # | Topic | Client PDF | Owner conversation | Default used | Change by |
| 1 | Login | Mobile number + SMS OTP, no password | Email + password + email OTP, username | mobile_otp, nickname kept for search | flag auth_method |
| 2 | Business model | Paid membership gate | Free app plus shop | membership_required true | flag |
| 3 | Paid emoji | Stickers and GIFs banned | Paid 3D emoji (5 boxes) | shop_emoji false, fully built | flag |
| 4 | Selling books | Books inside membership | Buy books separately, Read button | paid_books_store false, built | flag |
| 5 | Profile photo | No upload, initial-letter icon | Avatar upload | avatar_upload false | flag |
| 6 | Age | Users 20 to 60 | DOB rules, 13 and over | min_age 18 | setting |
| 7 | Devices | One account, one device | Device list, remote logout | single_device true | flag |
| 8 | Engagement | No likes or endless scroll, few notifications | Daily reward, badges, referral, reactions, promos | gamification and promos false, built | flags |
| 9 | Colors | Brown, red, orange, green, cream palette | Orange and cream tones | Client palette | design tokens |
| 10 | Group creation | Admin creates groups | Members could create groups | admin only | flag |
| 11 | Payment methods | bKash, Nagad, card | UddoktaPay (bKash, Nagad) | Card only if gateway proves support | gateway |
| 12 | Book format | PDF or EPUB | PDF | PDF now, EPUB later | roadmap |
| 13 | Navigation | Six tabs, five-tab alternative to test | Six tabs plus Body Message | six_tabs, flag for five | nav_style |
| 14 | Dark theme | Not mentioned | Requested earlier | off until FULL | flag |

ASSUMPTIONS (change if wrong): PDF page 6 package prices are seeded as DRAFT: six months ৳3,000, annual ৳5,000, single adda ৳500 (৳1,000 with first registration), optional night meal ৳500. The old ৳200 meal estimate is superseded only as a draft; the owner approves all published prices. QR scanning at the gate is done in the admin web panel with a browser camera. Adda cancellation cut-off is admin-set. Grace period after expiry is 0 days. Message retention is 12 months. Standard Unicode emoji stay allowed. Age gate default is 18 in the CLIENT profile.

NEEDS OWNER ANSWER: SMS provider and sender ID (P10); card payments and which gateway supports them (P16); refund and cancellation rules (P19, P20); PDF-only at launch accepted by the client (P36); who scans QR at the gate and with what device (P45); final package names and prices (P15); whether FULL extras are wanted or only kept ready (Release 4); company legal details for policies (P40); dark theme wanted or not (P58).
