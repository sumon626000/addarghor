# SPEC-2 — Modules, behaviors and screens

UNIVERSAL SCREEN RULES: AppBar 56 dp with back and title; skeleton first; empty, error+retry, offline states; bn and en; works at 360 dp and large fonts; tap targets 48 dp or more; at most 2 or 3 taps to any main task; reports and block always one tap away inside chats.

M1 ACCOUNT AND LOGIN (flag auth_method)
mobile_otp (CLIENT): enter Bangladeshi mobile number (01XXXXXXXXX, normalized to +880) -> SMS OTP (6 digits, valid 5 min, 5 attempts, resend after 60 s, hourly cap, daily cap per number and per device) -> verify. No password. First login: choose nickname/@username (live availability check), display name, date of birth (age gate by min_age), consent checkbox for Terms and Privacy; optional email for receipts and notices. Returning login goes straight to Home or the package page if not an active member.
email_otp (FULL): email + password + email OTP, forgot and reset password, change password.
Common: single_device true means a login on a new device logs the old one out and tells the old device; false shows a device list with remote logout. Logout; account deletion (type-to-confirm; data removed per policy; membership not refunded unless Super Admin decides); data export; phone is never shown to members; lockout with timer after repeated failures; banned and suspended full-screen states with reason and appeal (Contact support) button.
Screens: Splash, Language pick (Bangla default), Welcome/onboarding (3 slides), Phone entry, OTP, Create profile, (FULL: Email login, Sign up, Forgot, Reset), Banned, Under-age, Maintenance, Update.

M2 MEMBERSHIP, PACKAGES, PAYMENTS
Packages are admin-managed (add, edit, price, duration, active). Seed with the client's draft values and mark them DRAFT to confirm: registration fee; one-adda pass 500 (first time with registration 1,000); 6-month membership 3,000; 1-year membership 5,000; optional night meal +500 from the PDF wireframe. The earlier +200 estimate was superseded as a draft reference. All prices need owner approval before publishing. Never hardcode prices. Six-month and annual memberships allow six or twelve bookings respectively, with at most one per Asia/Dhaka calendar month. P18 exposes those limits; P20 consumes and restores quota atomically with seat availability and cancellation rules. A single-adda pass grants one booking and is not a full membership.
Flow: Packages screen -> choose package and add-ons -> payment method (bKash, Nagad, card if gateway supports) -> gateway page in an in-app browser -> return -> server verification -> membership active immediately -> receipt. Renewal extends from the current end date if still active. Failed and pending states are explained in simple Bangla with Retry and Contact support. Pending payments auto re-checked; admin can verify manually.
Membership card: name, nickname, member ID, package, days remaining, status chip; renew button; reminders at 7, 3 and 1 day before expiry (configurable) and on expiry; optional grace days (admin, default 0).
QR member card (Should): rotating signed QR token (60 s) for adda gate check-in; shows name and status. Admin check-in page in the web panel scans QR with the browser camera, with manual search as fallback; marks attendance; rejects expired members and duplicate scans.
Payment history: list with status chips, receipt detail (order id, items, amount, method, time, company name), download as PDF.
Screens: Packages, Package detail + add-ons, Checkout, Payment status (verifying, success, pending, failed), Receipt, Payment history, Renewal prompt, Expired-membership gate, QR card.

M3 ADDA EVENTS AND BOOKING
Admin creates an adda: title, description, date and time, venue, total seats, price or included in package, booking and cancellation cut-off, night-meal option, status (draft, open, full, running, finished, cancelled). Reschedule or cancel notifies booked members.
Member: upcoming list (title, date, time, seats left like 8/15), book, cancel (until cut-off), 'booked' state on the card, add to phone calendar. Booking needs an active membership or a paid one-adda pass; night meal add-on is part of booking.
Check-in by QR; attendance log; admin exports attendance CSV.
Adda mode: during the adda window (or admin switch) the app shows a full-screen brown 'আড্ডা চলছে — ফোনটা নামিয়ে রাখুন' screen, silences chat, music and notifications (except an urgent 'Contact organizer' button), auto start and end by schedule, moderator and admin can override, returns to normal after.
Live show: monthly live-show card with YouTube link (opens externally) and countdown, set by admin.
Screens: Adda list, Adda detail, Booking confirm, My bookings, Adda mode screen, Live-show card.

M4 HOME
Header (logo, bell with unread badge). Cards in this order: membership status (days left, Renew), next adda (seat booking or booked), live show with countdown, today's question, good-work news, pinned announcement, continue reading, recently played. Sections and their order are admin-controlled. Bottom bar: Home, Group, Chat, Books (বইঘর), Music, Profile (nav_style five_tabs_profile_top moves Profile to the top corner).
Announcements (ঘোষণা, the Body Message): only admin sends; all members receive; push; pin; date and time; members read only, no reply, edit, delete or react; read/unread tracking; targeting by audience.

M5 GROUP CHAT
Groups are created by Admin (member_can_create_groups only in FULL). Size 20 to 200 members, set per group. Tabs: My groups, All groups. Members send join requests; admin or group admin approves. Chat: text only, reply, @mention, pinned message, unread count, notification mute, report message, moderator mute (e.g. 24 h) with warning, slow mode (admin or moderator), long-press sheet (reply, copy, report, pin for staff, delete own). Member list shows nicknames only. Composer has text field, Unicode emoji button, send; no attachments. Optimistic send, offline queue with 'not sent, tap to retry', drafts.
Screens: Group list (My, All), Group detail and join request, Group chat, Group info and members, Pinned message strip, Slow-mode countdown, Report sheet, Moderator tools sheet.

M6 PRIVATE CHAT (request based)
Find a member by nickname; send a chat request (daily request limit); the other member accepts, declines or blocks; messages flow only after acceptance. Tabs: Messages, Requests (n). Text only, reply, copy, delete own, unseen/seen ticks and typing indicator with privacy controls, search in chat, mute, block, report (always in the menu), drafts, retention job. Blocked users cannot request or message.
Screens: Chat list, Chat, Find member, Requests, Member profile (nickname, bio, buttons: request, block, report), Blocked list.

M7 BOOKS (বইঘর)
Categories (story, poetry, travel and admin-defined), search, list with cover, author, page count; detail with description; 'আমার পড়া' shelf with progress; first pinned book 'আড্ডার গাইডবুক' (own book) with the member's name watermark. Reader: PDF with lazy pages, font and zoom, night and sepia modes, bookmarks, page notes, last-page resume, progress, offline download for the allowed period with watermark, screenshot block. Admin can upload several PDF versions per book. EPUB is a later flag. FULL profile adds: free sample pages, wishlist, ratings and approved reviews, paid book store with 'Read (পড়ুন)' button after purchase.
Screens: Library, Category, Search, Book detail, Reader, Bookmarks and notes, My reading, Downloads, (FULL: Wishlist, Reviews, Book checkout).

M8 MUSIC
Player with admin-made playlists (e.g. old songs, Rabindrasangeet, Nazrulgeeti, modern), member playlists, queue, shuffle, repeat, sleep timer, background and lock-screen controls, mini player on every tab and full player; paused automatically in adda mode; offline songs later; only licensed or royalty-free music; lyrics only if licensed.
Screens: Music home (categories), Search, Playlists, Playlist detail, Full player, Queue sheet, Sleep timer sheet.

M9 PROFILE AND SETTINGS
Nickname, display name, bio, membership card and QR, my bookings, payment history, notification settings, privacy (who can send requests, show online status), blocked list, language (Bangla/English), text size, help and FAQ, complaint and feedback form, policies, about (company info, version, changelog), logout, delete account. Notification settings: per category on and off, per-chat mute, quiet hours; security and payment notices cannot be switched off.

M10 FULL-PROFILE MODULES (all built; hidden when flag is off)
Shop (flag shop_emoji): Shop home with FIVE emoji boxes (হাসি ও আনন্দ, ভালোবাসা, আড্ডা ও চা, উৎসব, প্রকৃতি ও বাংলা), clean 3D-style AI-generated emoji (transparent WebP; owner confirms tool license and no copying of Apple or Google emoji); box detail; item preview; buy; instant unlock after verified payment; usable from the composer emoji panel in group and private chat and as reactions; sent as text tokens like [[e:love_03]] that the server validates against ownership; locked items show a lock; items are permanent; restore on any device. Admin sets all prices. Coupons, scheduled offers, bundles, gifting, user refund requests, receipts and history.
Gamification (flag gamification): daily login reward, badges, referral code with bonus, message reactions with purchased emoji.
Extras (FULL): wishlist, book reviews, quote-of-the-day push, birthday notification, dark theme.

M11 SUPPORT, POLICIES, HELP
FAQ (searchable, by category), complaint and feedback form (becomes a support ticket with replies and notifications), bug report. Nine policies editable in admin in bn and en with version and date and recorded consent: Privacy, Terms, Community Guidelines, Payment and Refund, Copyright and Takedown, Age and Child Safety, Account and Data, Permissions note, Play Data Safety answers. Copyright takedown requests handled by admins.

STATES AND DIALOGS (all required): logout, delete account (type to confirm), delete message, block, report sheet with reasons, leave group, join request sent, booking confirm and cancel confirm, payment confirm, notification permission explainer, session expired, no internet, maintenance, forced and optional update, banned, under-age, generic error, rate-limit message.
