# Part 10 profile and Release 1 audit

P29 adds profile editing for name, nickname and bio, with language, text size, online-status and request preferences. The profile menu links to bookings, membership, payment history, notifications, blocked-member management and configured support contacts. Private chat policy enforcement, creating blocks from chat, tickets, managed FAQ and check-in QR remain assigned to their later phases.

P30 requires a fresh independent Release 1 walkthrough. The owner deferred feature and device testing. The entries below are a run list and source-review observations, with no verification claimed.

| Scope | Evidence to capture | Open work |
|---|---|---|
| P01–P09 | Fresh dev build, startup in Bangla and English, HTTP errors, staff roles and launch flags | Recheck configuration and both suites after adding group and profile features. |
| P10–P14 | Login, consent, age limits, session recovery, logout/revoke, export/delete, staff action logs | CLIENT production SMS is pending. The current auth controller permits mobile OTP only when configured. FULL defaults to email OTP, which needs an implemented login path before FULL can pass. |
| P15–P19 | Draft visibility, hosted checkout, duplicate callback, refund and member access | Live merchant verification and outstanding Part 06 admin work remain tracked in PROGRESS.md. |
| P20–P24 | Simultaneous seat claims, both entitlement types, cancellation, targeting, phone permission states and push deep links | Firebase project settings and device verification are pending. |
| P25–P28 | Join and moderation permissions, concurrent approvals, websocket authorization, offline replay, ban/mute behavior and nickname-only roster | Reverb device configuration and walkthrough are pending. |
| P29 | Profile edit, language, text size, blocked list, help and restricted-account access | Verify on Android at 360 dp and 1.3 text scale. |

Run both CLIENT and FULL with permitted flag overrides. For each visible screen, exercise loading, empty, offline, validation and populated states, all navigation and actions, and staff allow/deny paths. Record screenshots in both languages, API request IDs, the exact code revision and regression results. Keep P30 open until that evidence exists.
