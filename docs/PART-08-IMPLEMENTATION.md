# Part 08 implementation and verification

- P23 adds the in-app notice inbox with unread count, mark read/all, dismiss, per-category delivery preferences, Dhaka quiet hours and hidden previews. Android push has an explanation before the permission prompt, channels, a session-bound encrypted token, a queued FCM HTTP v1 sender and an authenticated notice lookup for foreground and notification-tap deep links.
- P24 records booking/cancellation, event changes, booking reminders, announcements, membership expiry, payment state changes and sign-ins. Optional push categories can be turned off. Payment and security messages remain enabled. Super Admin can edit the Bengali and English notice messages in Settings. Chat mute and adda-mode suppression depend on their later phases.

## Firebase configuration

Configure one Firebase Android app per enabled Android application ID. The active flavor needs matching public Flutter build values `FIREBASE_PROJECT_ID`, `FIREBASE_APP_ID`, `FIREBASE_API_KEY` and `FIREBASE_MESSAGING_SENDER_ID` supplied through Dart defines. Laravel needs `FIREBASE_PROJECT_ID` and `GOOGLE_APPLICATION_CREDENTIALS` referring to a readable service-account file in the queue and scheduler processes. In Docker, provide that file through a private read-only mount. Keep the service account outside source control and APKs.

The in-app inbox works independently of Firebase credentials. Live FCM, Android permission-denied behavior, foreground/background and cold-start delivery remain to be tested.
