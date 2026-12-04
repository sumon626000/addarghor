# Part 20 release evidence and handover

| Phase | Status and evidence |
|---|---|
| P61 | Local loopback health on 2026-12-04, 25 sequential requests after one warmup, measured median 378.44 ms and p95 4619.43 ms under concurrent local checks. A repeat measured median 276.52 ms and p95 423.69 ms. Both medians missed 200 ms. The historical Part 06 debug APK was 148,157,436 bytes. Signed release size remains unmeasured. Repeat in a quiet production-like environment and measure signed per-ABI APK sizes against 25,000,000 bytes, cold launch, critical screens, scroll frame times and peak RSS on a low-end phone. Record device/OS, build code, network, profile and sample counts. |
| P62 | Reviewed request log redaction, Direct/Play installer separation and member email enrollment recovery. Dependency audit and repository scan ran locally. Independent permission, OTP/session, payment callback, file token, backup restore, production vendor and secret-handling checks remain open. |
| P63 | Updated navigation contrast, update dialog surface and payment status announcements. Check TalkBack focus/order, large text, touch targets, Bangla font rendering, dates/numbers, light/dark themes, one-handed flows and screenshot fit. Bengali Gregorian dates already exist. Optional Bangla calendar conversion remains open. |
| P64 | See the independent regression matrix below. Local automated suites do not replace end-to-end walkthroughs. |
| P65 | Release tooling and deployment guide prepared. Signing, APK/AAB generation, device installation, rollout and scratch restore evidence remain open. |

Security audit references for P62 include mobile storage, authentication and network controls, and API object authorization, resource consumption and provider integrations. Record the request or screen, role/profile, expected denial, observed result and sanitized request ID in staging. [OWASP MASVS](https://mas.owasp.org/MASVS/03-Using_the_MASVS/) · [OWASP API Security](https://owasp.org/API-Security/editions/2023/en/0x11-t10/)

## Local verification

Flutter analysis and 36 Flutter tests passed. Laravel passed its existing 39 tests (335 assertions), and the two email recovery regression tests passed separately (12 assertions). The repository scan, OpenAPI lint and locked Composer advisory check passed. Direct and Play signing preflight both reported missing signing inputs.

## Independent P64 regression

| Scope | Evidence still required |
|---|---|
| P01–P30 | Clean install, configuration, localization, offline and maintenance, account/device lifecycle, membership/payment/booking, Home and group chat, moderation and degraded-network states |
| P31–P41 | Invitation/approval and block behavior, private chat roles and reports, private document access, reader state, push, valid/expired sessions and downlevel app behavior |
| P42–P50 | Licensed playback and playlist controls, Adda check-in/restore, Direct/Play updates, statistics privacy, queue/report/backup and support actions |
| P51–P60 | [Release 4 profile and flag matrix](PART-19-AUDIT.md) |
| P61–P63 | Performance budgets, production security, TalkBack and bilingual readability |

For each group use CLIENT and FULL, then each individual applicable flag in both settings. Record acceptance, denial and failure recovery on both channels at 360 dp and large text. Preserve earlier P30, P41 and P50 audit gates. Require an independent sign-off on the evidence.

## Commercial handover from the client PDF, pages 11–12

| Owner decision | Handover record |
|---|---|
| Delivery and quotations | Request full Android and three-stage quotes and a separate iOS estimate, with time and per-module cost for UI/UX, account/OTP, membership/payment/booking, both chat modes, reader, music, profile/push, admin, QR/Adda mode, testing and publication. Earlier delivery gates are P30, P41 and P50. Quote, timeline and iOS scope await approval. |
| Ownership | Proposed full Addar Ghor ownership of source, editable design and data, with owner-controlled store accounts. Inventory repositories, exports, vendor accounts, signing custody and third-party licenses before transfer. |
| Milestones | PDF proposal is 20% at start, 20% after design approval, 30% at beta and 30% after launch. Approval and signed terms pending. |
| Recurring and change costs | Itemize hosting, storage/CDN, SMS, email, push, chat infrastructure, domain and gateway fees, then record change-request pricing. |
| Warranty and maintenance | Agree free bug-fix duration in months, paid monthly maintenance, response times, privacy/data protection, test and backup obligations. |
| Owner materials | Logo and color assets, guidebook PDF, licensed book/music/emoji catalog, approved prices/packages, legal/policy copy, announcements and support contact. |
| Quote comparison | The PDF weights portfolio/chat experience 25, price transparency 20, schedule and stages 15, security/privacy 20, Bangla/design 10, and post-launch support/ownership 10. |

## Store draft

**বাংলা** — আড্ডার ঘরে সদস্যপদ ও আড্ডার বুকিং দেখুন, গ্রুপে আলাপ করুন এবং অনুমোদিত বই ও গান উপভোগ করুন। কিছু সুবিধা সদস্যপদ ও চালু ফিচারের ওপর নির্ভর করে।

**English** — Manage your Addar Ghor membership and event bookings, join group conversations, and enjoy available books and music. Access varies by membership and enabled features.

For the Play Data Safety declaration, reconcile the release build with actual deployed providers and retention. Review phone/email and profile fields, date of birth, optional avatar, messages and reports, payment and booking records, device/session and push tokens, Direct update installation identifiers, and any media/activity records. Confirm what is collected, shared, optional, deletable or retained for contractual accounting, and where TLS applies. Verify the published privacy and deletion links and the exact Play build before submission. [Google Play Data Safety guidance](https://support.google.com/googleplay/android-developer/answer/10787469)

2026-12-04 retest passed 43 Laravel tests (526 assertions) and 36 Flutter tests. An isolated encrypted PostgreSQL 16 backup and scratch restore passed. Loopback health on a third sample measured 267.47 ms median and 450.68 ms p95 across 25 requests. Production restore, phone checks and signed release remain open.
