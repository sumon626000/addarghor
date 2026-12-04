# Part 09 groups

P25–P28 connect group discovery, join requests, nickname rosters, group management and text chat to the API and Filament. Approved membership and account access are checked before reads and writes. The server locks group membership changes to enforce capacity. FULL self-service creation requires both the profile and the flag. Staff can approve, decline, add or remove members from the group resource.

Messages have stable client UUIDs. Android stores account-scoped drafts and its pending outbox in platform-secured storage. The chat sends optimistically, retries transient failures and supports text replies, copying, self-deletion, mentions, pinned messages and reporting. Group moderation includes report review, message removal, pin, slow mode and a moderator mute of up to 24 hours. Mention notices respect member and per-group mute settings. Reverb carries an empty change signal, and the app rereads authorized data through the API.

Set the Flutter build define `REVERB_WS_URL` to the WebSocket URL ending in `/app/{public-app-key}`. Debug builds can use WS. Production expects WSS. Keep the Reverb secret on the server. The app polls while a chat is open when Reverb is unavailable.

The feature matrix has not yet been exercised on a phone. Run join approval and capacity, CLIENT/FULL group creation, offline restart and replay, message authorization, reconnect, moderator restrictions and bilingual UI checks during P30.
