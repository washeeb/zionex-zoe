# 2026-12-13 — Off-site backup copies (12d)

- Platform 0.8.0 (PR 9): `ZionEX\Platform\Backup\Destinations` (taken from the Suite: folder, S3, Google Drive, SFTP).
- Zoe: `backup_destinations` table, `BackupDestination` (config `encrypted:array`, in `auditRedacted()`),
  `App\Domain\Backup\BackupCopies` (save = test copy first; copy after each backup and keep the newest N),
  `backup_runs.copies` with one result per place; a failed copy keeps the run "ok" with the reason in `error`.
- API: `POST/PUT/DELETE /api/backups/destinations[/{id}]` (`backups.manage`); `GET /api/backups` adds `destinations`
  (secrets shown as "••••") and `types` (fields per kind). Page: Church → Backups, "Copies away from the server".
- Audit: `backup_destination.added/changed/removed` with "settings: changed", never the values.
- Guide chapter 10.4 rewritten; install-requirements says what the server must reach.
