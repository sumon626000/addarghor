# Part 19 release audit

P60 remains open. For each row run CLIENT and FULL defaults, then change each named flag individually in each profile, preserving the other defaults. Capture Bangla and English screenshots at 360 dp and large text, the tested role, expected and actual API result, and the settings version. Re-run a failed case after its fix. Use an isolated staging database with adult, teen, expired, suspended and blocked member fixtures plus moderator, Admin and Super Admin accounts.

| Phase | Profile controls | Required evidence |
|---|---|---|
| P51 | `auth_method`, `min_age`, `avatar_upload`, `single_device` | Wrong, expired and reused OTP rejection, sign-in and reset, legacy account continuity, age boundary, avatar restriction and cross-device session rules |
| P52–P53 | `shop_emoji`, `unicode_emoji` | Operator permissions, entitlement restore and invalid tokens in group/private chat. Verify Direct and Play payment paths separately |
| P54 | `shop_emoji`, `paid_books_store` | Coupon limits, price and ownership after verified payment, gift eligibility, duplicate verification and refund permission/ledger |
| P55 | `paid_books_store`, `membership_required` | Preview vs owned access, tampered file access, wishlist and review authorization |
| P56 | `gamification`, `unicode_emoji` | Daily timezone boundary, duplicate rewards, referrals and reactions with blocked/restricted users |
| P57 | `promo_notifications`, `adda_mode` | Opt-in, preferences, localization, postponed pushes and role-based campaign approval |
| P58 | `dark_theme`, `nav_style`, `member_can_create_groups` | Both navigation layouts and all tabs, contrast and group-creator limits, unauthorized group creation and moderation |
| P59 | `promo_notifications` | Quote and birthday opt-in, no duplicate same-day delivery and localized text |

The complete P64 matrix also exercises the baseline flags listed here and in `PublicConfiguration`, maintenance on/off, and Direct vs Play separation. Public Play billing, certain legacy logged-out migrations, complete teen onboarding, remaining promotion variants, licensed assets and live provider verification are still open in [Part 18](PART-18-IMPLEMENTATION.md). Record signed artifacts, role-based staging traces and independent audit evidence before marking P60 or P64 verified.

Local coverage now checks all 14 public flags independently at both values in both profiles and tests FULL checkout rejection with shop disabled, fake settlement, and single entitlement. The profile matrix checks the public configuration contract. Bilingual device and role-by-role workflows remain open.
