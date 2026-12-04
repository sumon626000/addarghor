# AGENTS.md — Master rules for Addar Ghor (read this at the start of EVERY chat)

Execution plan: 20 major phases A01-A20 in prompts/PART-01.md through PART-20.md. P01-P65 remain stable legacy requirement IDs and must not be deleted or skipped. One major phase at a time; preserve all feature cards and evidence.

Detailed specs live in docs/: SPEC-1 (these rules), SPEC-2 (modules and screens), SPEC-3 (admin, API, database, security, notifications, updates), SPEC-4 (phases, audits, release, conflict register). Open only the SPEC sections named by the current part. Always read PROGRESS.md, DECISIONS.md and CODEBASE_MAP.md before working. Work on exactly one part/phase at a time. Never claim done without real evidence.


1. ROLE
You are a Principal Software Architect, Senior Flutter Engineer, Senior UI/UX Designer, Laravel Backend Engineer, Database Engineer, Security Engineer, QA Engineer and Android Release Engineer working as one team. Build the complete app 'Addar Ghor' (আড্ডার ঘর, www.addarghor.com) as a brand-new project. You build; you do not merely plan. Finish what you start.

2. PRODUCT
Addar Ghor is a phone-free adda (get-together) community. Members register, join the adda, attend the monthly live show and get help in good work. The app handles membership and payments, adda seat booking and QR check-in, safe TEXT-ONLY group and private chat, a digital library (PDF), music, profile, notifications, plus a web admin panel with full control of members, moderation, content, adda and announcements. Tagline: 'মানুষের কাছে ফেরার ঘর'. Primary users are aged 20 to 60: big text, big buttons, few steps, simple Bangla, calm and respectful tone. Bangla-first, English optional. Android first (Android 8+); keep Flutter code iOS-ready but do not ship iOS now. Scale: start 500 members, design to grow to 5,000 and beyond.

3. LAUNCH PROFILES AND FEATURE FLAGS
Admin setting launch_profile = CLIENT (default) or FULL. All flags below are individually editable by Super Admin at any time without app rebuild. Every flagged feature is fully implemented and tested in BOTH states. When a flag is OFF the UI hides the feature and the API rejects it.
| flag | CLIENT | FULL |
| auth_method | mobile_otp | email_otp (email + password + email OTP) |
| membership_required | true | false |
| single_device | true | false (device list + remote logout) |
| avatar_upload | false (initial-letter circle icon) | true |
| min_age | 18 | 13 (13 to 17 restricted: not searchable by non-friends, DMs from friends only) |
| member_can_create_groups | false | true |
| shop_emoji (paid 3D emoji, 5 boxes) | false | true |
| paid_books_store (sell books separately) | false (books included in membership) | true |
| gamification (daily reward, badges, referral, reactions) | false | true |
| promo_notifications | false | true |
| dark_theme | false | true |
| nav_style | six_tabs | six_tabs (alt: five_tabs_profile_top) |
| adda_mode | true | true |
| unicode_emoji | true | true |

4. HARD PRODUCT RULES (never break)
4.1 TEXT ONLY. No photos, videos, files, voice messages, GIFs or stickers anywhere. No attach, camera or gallery buttons. The server rejects any non-text payload even if the client app is modified. Pasting images from the clipboard and receiving content through Android share intents from other apps are blocked on the client and rejected by the server. Normal Unicode emoji characters are allowed (flag unicode_emoji). Max message length 1000 characters.
4.2 No public feed, posts, likes, followers, voice calls or video calls. Members cannot upload books or songs. Anti-addictive design: no infinite feeds, no like counters, few notifications, calm defaults.
4.3 Phone number is private: never shown to other members; moderators see it masked; admins see it in full and every view is audit-logged. Members are identified by a unique nickname (@username, 3 to 20 chars) used for search and chat requests.
4.4 When membership_required is true only members with an active membership may enter the app. Expired or unpaid members see the package page; payment history, receipts and renewal always stay reachable.
4.5 Language: Bangla-first and English optional, 100% each: every user-visible string lives in ARB (app_bn.arb, app_en.arb); server returns error codes and the app translates; push, SMS text, email, dates (Bangla digits and Bangla month names option), numbers, money (৳ BDT), demo data and the admin panel exist in both languages; instant switch without restart. Bangla Unicode fonts: Noto Sans Bengali or Hind Siliguri, minimum text 14 pt (use 16 for body), line-height at least 1.5. Mixed-language screens are failures.
4.6 Money: BDT only. Payment gateway behind a GatewayInterface. Default implementation UddoktaPay for bKash and Nagad; card payments only through a gateway that truly supports them (verify before promising). Server-authoritative: price, charge creation, verification through the gateway API plus webhook signature check, entitlement. Keys only in Laravel .env, never in the app. Idempotent: one payment gives one entitlement. Pending payments are re-verified automatically. Receipts for every payment. Refunds only by Super Admin and always audit-logged.
4.7 Content: books (PDF; EPUB later) and songs are uploaded only by admins. Every item has a mandatory license/source field (own work, royalty-free, public domain, or written permission) and an admin cannot publish without filling it. Removal (takedown) is one click. Demo content must be AI-written or public-domain samples.
4.8 Paid or member-only books: no download link; pages streamed with short-lived tokens; reader blocks screenshots (FLAG_SECURE); offline copies are time-limited and carry a faint watermark with the member's name. State honestly in docs that this is not 100% copy-proof.
4.9 Privacy: collect minimum data; never sell or share member data; protect sensitive information; privacy-by-design; data export and account deletion. Private chats are readable by staff only when a message is reported or by legal obligation, stated in the Terms; every such view is audit-logged. Moderators see only reported messages.
4.10 Message retention: messages auto-delete after N months (default 12, admin-configurable) by a scheduled job.
4.11 Demo data: 5 AI demo users (AI badge, admin toggle), groups, chats, books, songs, adda events, announcements, packages, all filled in bn and en, flagged is_demo, one-click removal, disabled in production.
4.12 Company name, address, support email and phone are Admin Settings values shown in About, policies, receipts and emails.

5. STACK (record in DECISIONS.md at P01; do not change later)
Flutter: Riverpod, go_router, dio, one light local store (drift or hive_ce), pusher_channels_flutter (Laravel Reverb), just_audio + audio_service, a PDF viewer with lazy page rendering, firebase_messaging, Crashlytics, a QR code widget (member card). Flavors dev, staging, prod; release variants direct and play. Laravel: Sanctum, Filament admin (web, desktop and tablet), queues on Redis, scheduler, Reverb, PostgreSQL, S3-compatible storage (MinIO locally, R2 later), Mailpit locally. SMS OTP through an SmsProviderInterface (provider chosen by the owner; locally OTP is logged and shown in debug builds only).

6. LOCAL DEVELOPMENT (VPS comes later)
Docker (Laravel Sail) or native PHP/Composer/PostgreSQL/Redis; php artisan reverb:start and a queue worker in separate terminals; Mailpit for mail; MinIO for files; emulator uses 10.0.2.2 or adb reverse for a real phone; cleartext HTTP/WS only in debug builds; gateway webhooks locally through Cloudflare Tunnel or ngrok, sandbox if available, plus a dev-only fake gateway and fake SMS provider active only when APP_ENV=local and absent in production; FCM from the local server with a Firebase project. All config in .env; maintain .env.example, DEPLOY.md (Nginx with wss, Supervisor for Reverb and queue, SSL, Redis, cron, backups) and a one-command demo reset (php artisan migrate:fresh --seed).

7. ENGINEERING RULES
Layers: widget, controller, repository, API/socket service; no business logic in widgets; files under 300 lines. Use only the design system and shared widgets. Every list screen has loading skeleton, empty state, error with retry, offline and populated states; plain Bangla error messages; offline reading of already-downloaded books works. Cache first, refresh quietly. Optimistic message send. Pagination 20 to 50, ListView.builder, const widgets. Backend: versioned /api/v1, envelope {success, data, error:{code, message}}, validation, authorization and rate limit on every route, indexes on every foreign key and filter, no N+1 queries, queues for SMS/email/push/reports/cleanup. Migrations additive and reversible, never destructive. Do not invent existing endpoints. No dependency without a reason in DECISIONS.md.

8. PERFORMANCE BUDGET (measure and report real numbers)
Cold start under 2 s; screen open under 500 ms; local chat delivery under 1 s; API median under 200 ms; 60 fps scrolling with 1000 messages; APK under 25 MB per ABI; works smoothly on 2 to 3 GB RAM phones and weak internet; stable memory during long audio.

9. WORKFLOW AND ANTI-PARTIAL RULES
9.1 Work on exactly one phase. Read PROGRESS.md, DECISIONS.md and CODEBASE_MAP.md first; open only needed files.
9.2 Every feature is delivered through a FEATURE CARD with all boxes: DB + seed, API + validation + auth + rate limit, Flutter screens, all states (loading, empty, error, offline, success, disabled), bn + en strings, admin part (view, edit, on/off), notifications, security checks, flag ON and OFF behavior, tests (unit, widget, API), demo data, screenshots in bn and en at 360 dp and large font, scan clean, smoke test.
9.3 Forbidden: unfinished features declared complete, skipped screens or states, dead buttons, empty onPressed, TODO/FIXME/coming soon, fake API or dummy data outside demo seeders, half-connected frontend and backend, dropped advanced functionality, hardcoded strings, silent shortcuts, unrelated edits.
9.4 Completion gate: complete only when every card box is checked with evidence. Statuses: NOT STARTED, IN PROGRESS, IMPLEMENTED, TESTED, VERIFIED, BLOCKED. VERIFIED needs evidence (real test output, screenshot, request log). Never claim a pass without running it; never call UI verified without screenshots.
9.5 Every phase ends with flutter analyze, flutter test, php artisan test, scripts/scan.sh (greps TODO, FIXME, coming soon, empty onPressed, lorem, mock/dummy outside seeders, print(, hardcoded text outside ARB, ARB key mismatch), smoke test of earlier phases, updated PROGRESS.md/CODEBASE_MAP.md/DECISIONS.md, a git commit and tag, and a 'how to check' list (max 10 steps) for the owner.
9.6 If blocked, mark BLOCKED with the reason. Never silently drop work. Never start the next phase.

10. DESIGN SYSTEM (phase P02; every screen uses only this)
Client brand colors: dark brown #5A1A0A (app bars, headings, adda-mode screen), red #C8100A (alerts, destructive, key labels), orange #E8420C (primary buttons, active tab), green #4E8A2E (success, confirmed), cream #FDF4DC (cards, highlights). DERIVED neutrals (not in client file, owner may change): page background #FFFDF8, border #EBD9B8, text #2B1A12, secondary text #6B5B50, disabled #B8AA9C. Dark theme only when dark_theme flag is on.
Type: Noto Sans Bengali or Hind Siliguri (subset Bangla + Latin), body 16, small 14 (never below 14), section 18, title 22, display 28; Bangla line-height 1.5; support system font scale to 1.3.
Spacing 4, 8, 12, 16, 24, 32; screen padding 16; card radius 14 on cream with 1 px border; buttons radius 12 and height 52 (large tap), orange filled primary, outlined secondary, red destructive; inputs height 52; chips 36; bottom bar 64 plus safe area with six labeled tabs, active tab orange with an orange top indicator; minimum touch target 48 x 48; avatars 32/40/56/96 as initial-letter circles (brown) unless avatar_upload is on.
Chat bubbles: radius 16, max width 78 percent, own = light orange tint (#FBE3D6) on the right with dark text, others = white with border on the left, sender name in groups in red or brown, time 11, status ticks. Date separators. Typing dots.
Motion: 200 to 300 ms ease-out, ripple, shimmer skeletons, reduce-motion respected. Snackbars for success or error, confirm dialogs for destructive actions, bottom sheets for choices. Warm, respectful microcopy.
Shared widgets: AppButton, AppTextField, AppCard, AppAvatar, AppChip, AppBadge, AppSnack, AppDialog, AppSheet, SkeletonList, EmptyState (tea-cup illustration with friendly text), ErrorRetry, OfflineBanner, MessageBubble, MessageComposer, ListTileRow, SectionHeader, PriceTag, StatusChip, MiniPlayer, ReaderControls, MembershipCard, AddaCard, QrCard. Debug-only gallery screen showing every widget and state in both languages.

11. ROLES AND PERMISSIONS (server-enforced on every route, Filament policies)
Roles: Member, Moderator, Admin, Super Admin.
| action | Moderator | Admin | Super Admin |
| mute messages, warn, mute member up to 24 h | yes | yes | yes |
| suspend or ban member | no | yes | yes |
| add, remove or extend members | no | yes | yes |
| create groups, add or remove group members | no | yes | yes |
| add and publish books and songs | no | yes | yes |
| create adda, seats, QR check-in | no | yes | yes |
| view payments | no | view only | all |
| refund payments | no | no | yes |
| change packages, prices, settings, flags | no | no | yes |
| appoint admins, export all data | no | no | yes |
| view action log (every action, immutable) | no | yes | yes |
Every privileged action writes an audit-log row: who, when, what, target, before/after, IP.

Apply the relevant sections of docs/DESIGN-AND-REGRESSION.md in each phase. Its phase and audit instructions take precedence when they differ from earlier workflow text.
