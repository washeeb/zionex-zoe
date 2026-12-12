# Reference

## Commands

Typed in the `server` folder (Windows: `C:\ZionEXZoe\php\php.exe artisan …`; Ubuntu: `sudo -u www-data php artisan …`;
Docker: `docker compose -f installer/docker/docker-compose.yml exec -u www-data app php artisan …`).

| Command | What it does |
|---|---|
| `zoe:install "<name>"` | First run: the church and its head office. |
| `zoe:super-admin <e-mail> "<name>"` | First run: the first super admin (asks for the password). |
| `licence:status` | The licence state and this installation's code. |
| `licence:activate <key>` | Enters the licence key. |
| `licence:checkin` | Checks in with the licence server now. |
| `zoe:backup` | Makes a backup now. |
| `zoe:backup --check` | Checks the newest backup with a restore into a scratch database. |
| `zoe:restore <path to .synbak>` | Puts a backup back (asks first). |
| `zoe:backup:key` | Makes the backup passphrase if there is none (never changes one). |
| `zoe:audit-key` | Makes the audit trail key if there is none (never changes one). |
| `optimize` | Makes Zoe read its settings again after `.env` changed. |

## Files and folders

| | Windows | Ubuntu |
|---|---|---|
| Zoe | `C:\ZionEXZoe\server` | `/var/www/zionex-zoe/server` |
| Settings | `C:\ZionEXZoe\server\.env` | `/var/www/zionex-zoe/server/.env` |
| Backups | `…\server\storage\app\backups` | `…/server/storage/app/backups` |
| Zoe's log | `…\server\storage\logs\laravel.log` | `…/server/storage/logs/laravel.log` |
| Web server log | `C:\ZionEXZoe\caddy\caddy.log` | `journalctl -u caddy` |
| Database passwords | `C:\ZionEXZoe\installer-secrets.txt` | in `.env` |

## Ports

| Port | Use | Open to |
|---|---|---|
| 443 | https: everything staff and members use | the network (and the internet with an internet name) |
| 80 | hands out the certificate, sends http on to https, and certificate renewal | the same |
| 5432 (or next free) | the database | this computer only |
| 9101-9106 (Windows) | PHP workers | this computer only |

## What runs on a schedule

| When | What |
|---|---|
| Every minute | Messages and reminders due, online payments waiting, receipts and statements |
| 02:00 every night | The backup (the newest seven kept) |
| 03:15 every night | The licence check-in |
| 04:30 every Sunday | The check of the newest backup |
