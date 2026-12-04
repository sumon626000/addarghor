# Part 11 private chat and moderation

P31–P35 add exact nickname lookup, daily-limited requests, an incoming request decision, private two-member threads and plain-text messaging. The Flutter chat reuses the account-scoped encrypted draft and UUID-backed resend queue. Private chat refreshes through authenticated HTTP and supports message search, text replies, deletion, seen receipts and ephemeral typing. Members can independently suppress typing and seen signals in profile settings.

Blocks stop private requests and messages in both directions and hide affected group posts and reply previews. Group and private reports are reviewed by authorized staff. Opening a private report records an audit entry and exposes only the reported text and reason. Super Admin settings control independent link, phone-pattern and banned-word filters and the retention schedule. The default retention is twelve months. Minor accounts are limited to existing accepted relationships for lookup until an approved friend-relationship flow exists.

Group and private permissions, offline restart, exact rule behavior and audit receipts have feature verification pending. Moderator canned responses and configurable automatic moderation actions remain open.
