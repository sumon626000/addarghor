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
| 2026-12-03 | Use `flutter_secure_storage` for a single serialized access/refresh-token record; refresh through `POST /api/v1/auth/refresh` and rotate both tokens | Keeps bearer credentials in platform-secured storage and prevents refresh-token reuse. The server route is implemented with the authentication phase. | P05 |
| 2026-12-03 | Standardize versioned API success/error envelopes, attach UUID request IDs, and rate-limit API requests by authenticated user or IP | Gives the client predictable errors and operators a correlation ID without logging request payloads or credentials. | P06 |
| 2026-12-03 | Defer queued jobs until database commits and run Laravel's scheduler as a dedicated Compose service | Prevents workers from observing uncommitted records and enables scheduled features without coupling them to web requests. | P06 |
| 2026-12-03 | Use Filament's built-in required TOTP MFA with encrypted secrets/recovery codes; keep staff role permissions in first-party RBAC tables | Avoids custom authentication cryptography and external role packages while supporting the specified staff permission matrix and database-enforced audit immutability. | P07 |
| 2026-12-03 | Disable Kotlin incremental compilation for Android builds | Windows builds fail when Flutter plugins in the pub cache and the project sit on different drive roots. Both ARM64 debug previews rebuilt successfully. | P01 |
| 2026-12-03 | Document the implemented health endpoint in OpenAPI | Match the live response envelope and request ID. Add config and refresh to the contract when their server routes land. | P06 |

| 2026-12-03 | Store the app settings as one versioned snapshot with profile defaults and explicit overrides | The public endpoint returns consistent flags and ETag cache validation. Demo creation and removal use the same database row to serialize local operations. | P08/P09 |

| 2026-12-03 | Use a local delivery fixture until the SMS provider and sender ID are selected | The debug OTP route is local-only and bound to a challenge and device. Production delivery fails closed. | P10 |

| 2026-12-03 | Validate member access with Sanctum against the session table | Access expiry, refresh rotation and per-device revocation share one transactional session record. | P12 |

| 2026-12-03 | Represent manual member access by an expiry timestamp | Staff can adjust audited access before package billing is available. The account response enforces expiry independently of the launch-profile flag. | P14 |

| 2026-12-04 | Keep PDF prices as unpublished catalog drafts | Page 6 shows BDT 500 for the optional meal. First registration BDT 500 is inferred from the single-pass totals. The owner controls publication. | P15 |

| 2026-12-04 | Reserve one unresolved checkout per member and confirm payment from the provider API | Network uncertainty retains one recoverable order. The webhook shared-key header authenticates requests, and order/invoice/transaction uniqueness prevents duplicate settlement. | P16 |
| 2026-12-04 | Use webview_flutter for hosted checkout and Android PrintManager for receipt PDFs | The server verifies the invoice before displaying success. The Android print service lets the member save a locally rendered receipt. | P17 |
| 2026-12-04 | Record full refunds completed in the merchant system with a reference and audit trail | The application coordinates access revocation with its ledger update. Live refund policy and provider verification still require merchant setup. | P19 |
| 2026-12-04 | Lock event and member rows during seat changes | The event lock serializes capacity changes and the member lock serializes entitlement usage across events. | P20 |
| 2026-12-04 | Use Firebase Core and Messaging with Google Auth for HTTP v1 delivery | The authenticated in-app inbox persists independently of credentials or device permission. url_launcher opens public HTTPS live-show links externally. | P21/P23 |
| 2026-12-04 | Keep chat message content on the authorized HTTP API and broadcast empty Reverb change events | Private socket authorization limits subscriptions and HTTP authorization remains authoritative after revocation. The Flutter socket transport uses web_socket_channel. | P25 |
| 2026-12-04 | Use account-scoped encrypted storage and UUID replay keys for group drafts and outbox | Local sends survive an Android process restart and the server deduplicates retries within the group and author. | P26 |
| 2026-12-04 | Render PDF pages server-side with Poppler and authorize each request using a session-bound ticket | Original PDF files stay private. The Android-only offline reader encrypts pages with AES-GCM through cryptography. | P36–P39 |
| 2026-12-04 | Keep released policy versions immutable and store consent by member and version | A revised policy can explicitly require fresh consent. The nine titles start as unpublished drafts awaiting approved text. | P40 |
| 2026-12-04 | Use just_audio and audio_service with a session-linked MP3 stream | Byte ranges support seeking and Android media controls. Every new stream request checks the member session and track rights. | P42–P44 |
| 2026-12-04 | Bind the QR to a member session and serialize gate writes with the Adda event lock | A check-in remains unique per booking and an expired or revoked entitlement cannot open the gate. qr_flutter renders the token locally. | P45 |
| 2026-12-04 | Verify backups only against a freshly created scratch database and separate native installer code by flavor | The Operations panel never overwrites the live database. Play builds never compile the direct APK installer. | P48–P49 |
| 2026-12-04 | Link verified email from an authenticated existing member session and keep the member ID | A logged-out phone account with an unverified address cannot be taken over through email password recovery. | P51 |
| 2026-12-04 | Use the verified payment ledger for shop ownership and revocation | Bundles and gifts snapshot their beneficiary on the order. Play purchases stay disabled pending billing integration. | P52–P55 |
| 2026-12-04 | Require environment-supplied Android release signing and verify distribution outputs before handover | Direct uses its established update certificate. Play uses the owner upload certificate. | P65 |
