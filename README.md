# আড্ডার ঘর — Build pack (Cursor / Codex / Claude Code / any coding agent)

## Local P01 quick start on Windows

Start Docker Desktop. Use PowerShell in this repository. Install Flutter 3.44.5 and the Android SDK for the app. The script builds the PHP and MinIO images, generates local credentials on first run, applies migrations and starts the local services.

    .\scripts\local.ps1

Open http://127.0.0.1:8080/api/v1/health for the health response and http://127.0.0.1:8080/admin/login for Filament. Mailpit is on port 8025 and the MinIO console on port 9001. Filament access is local-only until staff roles and policies are implemented in P07.

With an emulator already running, use:

    .\scripts\local.ps1 -RunApp -Flutter C:\path\to\flutter.bat

See app/README.md for a physical Android phone, the English health check, and standalone test commands. Docker Compose keeps local database and storage data in named volumes.

## What is inside
- AGENTS.md, CLAUDE.md, .cursor/rules/master.mdc : the same master rules (the tool you use reads its own file; delete the others if you like)
- docs/SPEC-1..4.md : full specification (rules, modules and screens, admin/API/DB/security, 20-phase plan and audits)
- prompts/PART-01..20.md : 20 large prompts, give them to the AI ONE AT A TIME, each in a fresh chat
- PROGRESS.md, DECISIONS.md, CODEBASE_MAP.md : tracking files the AI updates
- scripts/scan.sh : starter anti-placeholder scan (the AI improves it in P01)

## Setup (once)
1. Make a new private git repo and copy this whole folder into it (keep the hidden .cursor folder). Commit.
2. Install: Flutter + Android Studio (with emulator), PHP 8.5 + Composer (only for native tooling), Docker (or PostgreSQL + Redis), Git, Node (for Filament assets).
3. Open the repo in your AI coding tool in agent mode (it must be able to read files, write files and run terminal commands).

## Run
1. Open a fresh chat. If your tool does not auto-read the rules file, start with: "Read AGENTS.md first."
2. Paste the full text of prompts/PART-01.md. Let the AI finish, then continue through PART-20 in order.
3. You check the result on the emulator and a real phone (the AI ends each part with up to 10 check steps).
4. If something is wrong: "Fix these failures in Part N and re-verify: ..."
5. If the chat gets full, the AI stops at a phase boundary and updates PROGRESS.md. Open a new chat, say "Read AGENTS.md first", paste the same PART file again; it continues from PROGRESS.md.
6. Parts 5, 7, 8, 9 end with an audit. Run that audit in a NEW chat for best results (use the audit prompt in docs/SPEC-4.md section C).
7. Next part only after the previous one is verified.

## Things only you can do (AI will remind you)
SMS provider account, UddoktaPay live merchant, Firebase project, VPS and domain, keystore backups, lawyer review of policies, written licenses for every book and song, store accounts, closed test with real members.

## Notes
- The client PDF is the default behavior (launch_profile = CLIENT). Your extra features are built too but hidden behind admin flags (FULL).
- Package prices in the spec are DRAFT (read from a small screenshot of the client PDF). Confirm them with the client.
- Models differ a lot in quality. For payments, security and the audits (Parts 3, 5, 7, 10) use the strongest model you have, or have an experienced developer review.

Apply the relevant sections of docs/DESIGN-AND-REGRESSION.md in each phase. Its phase and audit instructions take precedence when they differ from earlier workflow text.

Hostinger VPS setup, environment template and demo seeding are documented in [HOSTINGER.md](HOSTINGER.md).
