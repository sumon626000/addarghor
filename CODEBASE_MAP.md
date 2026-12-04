# Codebase map

- app/ is the Flutter Android-first client with an iOS scaffold. `lib/main.dart` selects the app shell or P01 health preview; `lib/shell/` owns startup, onboarding, routes, access guards, tab navigation and connection states. `lib/network/` owns the Dio API client, secure rotating sessions, transient GET retries, Hive public cache and remote config. `lib/design/app_theme.dart` owns design tokens; `lib/design/gallery.dart` and its gallery components form the debug-only P02 widget gallery. android/app/build.gradle.kts defines dev, staging and prod.
- `app/test/shell_test.dart` covers P04 startup, onboarding, guards, tab variants, offline status and retry behavior. `network_test.dart` and `public_cache_test.dart` cover P05 API envelopes, token refresh, retries, origin isolation, remote config and cache fallback.
- api/ is Laravel. routes/api.php exposes the P06 versioned API foundation and dependency-aware health endpoint; ApiRequestContext adds request IDs and safe API request logs, and API exceptions share an error envelope. Staff RBAC and Filament TOTP MFA live in app/Models/User.php, app/Policies/, and app/Providers/Filament/AdminPanelProvider.php; ActionLogPage is a localized, read-only audit view backed by immutable database-enforced audit logs. tests/Feature/ covers health, API envelopes, admin roles, MFA, audit and locale behavior. config/reverb.php and config/broadcasting.php configure realtime.
- compose.yaml starts PHP, PostgreSQL, Redis, Reverb, a queue worker, scheduler, Mailpit and MinIO. docs/openapi.yaml describes the implemented health endpoint and its response envelopes.
- scripts/local.ps1 starts the Windows local environment. scripts/scan.sh wraps the cross-platform scripts/scan.php.
- docs/FEATURE-TRACKER.md maps phases to requirements; docs/PHASE-ROADMAP.md lists all A01-A20 and P01-P65 in order. PROGRESS.md records evidence and the next phase.
- Run flutter analyze and flutter test from app/. Run php artisan test from api/. Run php scripts/scan.php from the repository root.
- Android Gradle properties disable Kotlin incremental compilation for cross-drive Windows builds. Local P01-P03 device captures are linked from the feature cards.

- PublicConfiguration and AppSettings own the public config snapshot and Super Admin controls. DemoMembers and demo:seed handle local demo-member creation and removal. docs/openapi.yaml covers health and config.

- Part 04 member OTP, session rotation and account operations live in MemberAuthController, MemberAccountController, OtpCodes and MemberSessions. Flutter account screens and API calls live in app/lib/account/.

- MemberResource and MemberAdministration own bilingual member operations, phone masking and audited access changes. UserPolicy enforces read, reveal, mutation, and CSV boundaries.

- MembershipPackage, PackageResource, and MembershipPackageController provide the draft package catalog, Super Admin editor and published API. app/lib/membership/package_catalog.dart is the localized app list/detail.

- PaymentOrderController and app/Services/Payments own server-priced payment orders, provider verification and the deduplicated ledger. Runtime credentials and fake-gateway selection come from config/payments.php.
- PaymentReceiptController exposes member-owned receipts and membership summaries. MembershipEntitlements grants access at settlement. PaymentOperations and PaymentOrderResource own staff reconciliation, refund records, receipt notices and CSV export. Flutter checkout, history and receipt screens live in app/lib/membership/.
- CommunityController, AddaReservations, AddaResource and CommunityContentResource own events, booking and the bilingual home/announcement CMS. The Flutter community screens live in app/lib/community/.
- MemberNotices records notifications alongside feature changes. MemberNoticeController exposes inbox and preferences. ScheduleCommunityNotices creates timed notices. DeliverMemberPush and FirebasePush handle queued FCM HTTP v1 delivery.
- DiscussionGroupController, DiscussionMessageController, DiscussionAccess and DiscussionModeration own group membership, messaging and staff actions. DiscussionChanged emits private Reverb invalidations. The app screens and encrypted draft/outbox handling live in app/lib/groups/.
- MemberProfileController and app/lib/account/member_profile_settings.dart handle the self-service profile, privacy preferences, blocked list and help entry.
- PrivateThreadController, PrivateMessageController and PrivateChatAccess own private messaging. ChatTextPolicy shares the content filters between group and private chats. PrivateReportResource limits staff reviews to reported snapshots.
- LibraryController, LibraryBookResource and LibraryPdf own the licensed catalog and ticketed raster pages. app/lib/library/ contains the Android reader and encrypted offline page store.
- SupportController, HelpArticle and the support Filament resources handle FAQ, versioned policy consent and tickets. app/lib/support/ has the member flows.
- MusicController and the music Filament resources own licensing, private streams, playlists and favorites. app/lib/music/ contains the shared player and Android media-session handler.
- AddaGate and AddaMode are the attendance and mode rules, with the Filament CheckInPage and Flutter app/lib/gate/ integrations.
- OperationsAnalytics, OperationsBackup and RunOperations power the aggregate reports and database operations panel. AppReleaseController, AppReleaseResource, app/lib/updates/ and the Android direct source set handle updates.
- EmailMemberController and EmailChallenges handle FULL email sessions and account linkage. MemberAvatarController processes profile images. FullStore, FullStoreController and the FULL Filament resources handle catalog and paid ownership. app/lib/full/ contains the corresponding Flutter flows.

- scripts/release.ps1 handles Android signing preflight and distribution output verification. scripts/measure-release.ps1 records artifact size and HTTP health latency.
