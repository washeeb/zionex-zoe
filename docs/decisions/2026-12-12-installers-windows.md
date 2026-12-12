# 2026-12-12 — Installers: Windows

**Found:** the Suite's Windows installer puts PHP in `C:\php` and uses PostgreSQL's port 5432 and PHP ports 9001+.
A church may already run the Suite (or another PostgreSQL) on the same PC.

**Decided:**
- Zoe brings its own PHP, PostgreSQL and Caddy inside `C:\ZionEXZoe`, picks the first free database port, and uses
  PHP ports 9101+, so it never changes or stops another program's. Only https (443) cannot be shared; the installer
  says which program holds it.
- The release must carry the PHP libraries and screens (release:build does): no Composer and no GitHub access at the
  installation, which keeps the offline pack to three files.
- No `db:seed`: Zoe has no standard data to seed, and Laravel's default seeder would add a test user.
- `.env` and `storage` are readable by administrators and the system only (Zoe runs as the system).
- The setup asks "church network or this computer only" instead of the Suite's setup A/B, which are about tills.
- No Mac route (owner 2026-12-12).

**Why:** the owner chose all four install routes (2026-12-12); a church PC is often shared with other software.
