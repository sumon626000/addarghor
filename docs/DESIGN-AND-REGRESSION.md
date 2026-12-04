# Design polish and regression checks

Polish the current Flutter app and Filament panel within the approved feature scope. Do not add a waitlist, dashboard modules, or new staff retry controls. Preserve the planned actions, routes, data, permissions and flags.

## P01 — Traceability and Windows demo
- In the feature tracker give each SPEC requirement an ID, major phase, legacy P01-P65 scope, screen/API/admin surface, CLIENT/FULL behavior if relevant, acceptance check, and evidence. Include all 20 major phases and carry incomplete items forward visibly.
- Provide a Windows PowerShell entry point for the local demo. Document prerequisites and keep destructive demo resets explicit. Add emulator OTP and fake payment steps in their respective phases.
- Finish and verify one phase at a time. Early audits test implemented profile behavior and record the phase of any later requirement. The final audit tests both complete profiles.

## P02–P04 — UI foundations
- Use the SPEC-1 palette and shared components. Apply consistent spacing, type sizes, radii and semantic colors. Give each screen a clear main action where appropriate. Keep copy short and illustrations purposeful.
- Home: emphasize membership and the next adda in the configured section order. Chat: readable bubbles and a composer visible above the keyboard. Booking and payment: clear status labels with text as well as color. Filament: preserve navigation and permissions while making filters, lists and actions readable.
- Check both languages with bundled Bangla fonts, long names, Bangla conjuncts, currency, 360 dp width, font scale 1.3, keyboard, safe areas, TalkBack and SPEC-1 touch targets. Include dark theme when P58 lands.

## P06 onward — Contract and regression
- Maintain an OpenAPI contract for implemented endpoints, with permissions, error codes and response states. Test core Flutter/Laravel flows against it.
- Before changing an existing screen, record routes, actions, permissions, feature flags and visible states. Afterwards smoke-test the same paths and compare screenshots in Bangla and English. Keep screenshots of relevant loading, empty, error, offline and success states. Record intentional visual differences and functional test results.
- P16–P20: test payment status recovery after app restart, duplicate callbacks producing one entitlement, and concurrent booking respecting capacity. Show pending status until the server confirms. Define the one-adda pass path through the membership gate before implementing it.
- P25–P33: show queued, sending, sent and retry states for existing chat delivery. Test offline recovery without duplicate messages and preserve drafts. Define the friend relationship for teen privacy before implementing it.
- P45: polish existing QR scan and manual search on the same check-in screen. Show clear eligible, already checked in and ineligible results. Test both active membership and eligible one-adda passes.
- At release audits reconcile the feature tracker with the specs and test evidence. Report each unresolved check and its phase.