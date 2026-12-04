# PART 06 — Packages and Payments (A06; P15-P19)

Build P15-P19 completely: package admin/editor and client screens, GatewayInterface, UddoktaPay/fake gateway, server-authoritative prices, verification, signed webhooks, idempotency, pending recheck, receipts, history, membership engine, expiry/renewal and Super Admin refunds.
Keep PDF page 6 prices in draft until approved. Model 6/12 total bookings with 1 per calendar month; P20 enforces them atomically. Keep single-adda eligibility separate from a full membership and enable card only with proven gateway support.

No frontend-only payment success. Test replay, duplicate payment and stuck-payment recovery.
