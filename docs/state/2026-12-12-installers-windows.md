# 2026-12-12 — Installers: Windows setup.exe and the offline pack (part 12b-3)

12b is done (backups, Ubuntu, Docker, Windows). Next: 12c, the installation guide PDF built from
`docs/install-requirements.md`.

- `installer/windows/install.ps1`: modelled on the Suite's, without live updates, the till, branches or `db:seed`
  (Zoe's default seeder makes a test user). PHP, PostgreSQL and Caddy live under `C:\ZionEXZoe`; PHP workers on
  127.0.0.1:9101-9106 (the Suite's use 9001+); the database port is the first free one from 5432. Updates stop the
  tasks, then `zoe:backup --by="Before the update"`. The end asks for the church's name and the first super admin.
- `zoe-setup.iss` (AppId 830B7436-…), `app.ico` made from `web/public/icon-512.png`, `offline-pack.ps1` (PostgreSQL,
  PHP, Caddy; no Composer, the release carries vendor).
- CI `packaging.yml`: `windows-installer` (install, secrets checked, update with the backup counted, `zoe:backup
  --check`, setup.exe built and uploaded) and `windows-offline` (every download site blocked).
