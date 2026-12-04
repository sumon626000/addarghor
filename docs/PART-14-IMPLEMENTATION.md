# Part 14 music

P42 adds private licensed MP3 upload, bilingual titles, artist, category, publication date and rights expiry. Admin can take tracks down and publish curated playlists. The app searches, filters by category, stores favorites and creates member-owned playlists. Audio is delivered with HTTP byte ranges using a two-hour ticket bound to a member session and track. Session validity, entitlement, current policy consent and publication rights are checked on each new request.

P43–P44 add a mini player across the tabs, full player, play/pause/stop/seek/skip, queue selection, shuffle, single-track and queue repeat, and a sleep timer. just_audio handles playback and audio_service supplies the Android media session. The app stops playback when the shell learns that the member session has lost access.

APK build, lock-screen controls, interruptions, Bluetooth, weak networks and memory checks remain pending. The music catalog needs publisher-approved tracks and license evidence. Offline music remains a later rights-gated item. Adda-mode pausing is scheduled with P46.
