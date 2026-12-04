# Part 15 QR and Adda mode

P45 adds a rotating 60-second QR to the membership card. Filament staff with the Adda permission can scan a code in a compatible browser or look up an exact nickname. Check-in validates the member, session, booking, and paid entitlement. A unique booking constraint and an event row lock prevent duplicate attendance. Super Admin can export attendance, with an audit entry. The member card does not reveal a phone number in the QR.

P46 uses the configured event start/end and the Adda mode flag. An accepted gate QR can start the mode for that attendee within the early check-in window. Staff can start, stop or restore the schedule. The app hides its normal controls, pauses music and keeps the organizer call action available. The server defers push notifications during the active window. The app restores prior playback and controls on exit when access is still allowed. Existing CMS live-show scheduling and countdown remain available outside the mode.

An event without a configured end uses a three-hour window. Check-in opens 45 minutes before the event. The browser camera requires HTTPS and native QR detection support. Manual nickname entry is available for unsupported browsers. The scanner device and trusted staff need owner confirmation. Camera, expiry, duplicate handling, one-pass eligibility and mode entry/exit need end-to-end verification.
