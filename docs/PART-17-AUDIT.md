# Part 17 Release 3 audit

P50 requires an independent P42–P49 regression in CLIENT and FULL. The owner deferred APK and phone testing, so this run list and source review leave the audit open.

| Scope | Evidence still needed |
|---|---|
| P42–P44 music | Licensed track upload, unpublished and expired rights, Android background/lock-screen controls, interruptions, queue, sleep timer, weak networks and memory. |
| P45 QR | Authorized browser camera and manual fallback, duplicate attempts, 60-second expiry, revoked session and single-pass or membership eligibility. |
| P46 Adda mode | QR and scheduled activation, flag on and off, moderator override, controls and audio restoration, missed and deferred pushes, urgent organizer call. |
| P47 analytics | Aggregate counts against seeded attendance and privacy suppression for groups of fewer than five. |
| P48 operations | Run all configured jobs in an isolated environment, including encrypted backup, full scratch restore and report mail. Confirm separate storage recovery for media. |
| P49 updates | Signed direct APK and Play build from their intended channels, staged 10/50/100 rollout, minimum version, withdrawal, bad digest and signer, interrupted downloads and unavailable store. |

The source review confirms separate Play and Direct installer sources and a restore command that targets a new scratch database. The release editor now fills the existing private APK path when an operator changes rollout settings. PostgreSQL backup tooling, licensed media, Firebase and distribution signing remain open deployment dependencies. This checklist is not a pass report.
