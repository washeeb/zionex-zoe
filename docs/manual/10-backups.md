# Backups and restoring

## 10.1 What Zoe does by itself

- **Every night at 02:00** it makes a backup: the whole database, the settings file and the church's files (photos,
  sermon audio, documents). It is **encrypted** with the backup passphrase.
- It keeps the **newest seven** on the server and removes older ones.
- **Every Sunday at 04:30** it checks the newest backup by putting it into a scratch database and comparing the
  counts of members, gifts, attendance and other records. The result shows on **Church → Backups**.

**Why the weekly check:** a backup is only worth something if it can be put back. The check proves it every week,
without touching the real data.

## 10.2 The backup passphrase

It was shown once at the installation (Docker: you chose it). **Keep it written down, away from the server**, for
example in the pastor's safe and with the treasurer.

**Warning:** without the passphrase no backup can be opened, by you, by SyncLytics or by anybody. If the server is
lost and the passphrase with it, the church's records are gone.

## 10.3 Church → Backups

The owner, the super admin and the IT administrator see this page:

- **Back up now**: makes a backup straight away (for example before a big change).
- **Check the newest**: runs the restore check now.
- **Download**: saves a backup to this computer. It stays encrypted, so the IT administrator can carry it without
  being able to read it.
- Warnings if the passphrase is missing or PostgreSQL's tools are not found.

## 10.4 Keep a copy away from the building

The backups on the server are lost with the server (theft, fire, a failed disk). At least **once a week**, download
the newest backup and keep it **somewhere else**: a USB disk kept at home, or the church's cloud storage.

**Why weekly:** if the worst happens, the church loses at most a week of records.

## 10.5 Putting a backup back (restore)

Restoring **replaces** the database and the files with those in the backup. Everything done after that backup is
lost, so first make a backup of the current state if Zoe still runs.

1. Copy the `.synbak` file to the server's backups folder (Windows: `C:\ZionEXZoe\server\storage\app\backups`;
   Ubuntu: `/var/www/zionex-zoe/server/storage/app/backups`).
2. In the `server` folder run (Windows: `C:\ZionEXZoe\php\php.exe` instead of `php`; Ubuntu: `sudo -u www-data php`):

```bash
php artisan zoe:restore storage/app/backups/<file name>.synbak
```

3. It asks you to confirm, puts Zoe in maintenance mode, restores, and brings Zoe back.
4. The backup's settings file is saved beside the current one as `.env.from-backup`.

**Moving to a new server:**

1. Install Zoe on the new server (Chapters 4 to 6).
2. In the new server's `.env`, put the **same backup passphrase** as the old one (`BACKUP_PASSPHRASE=…`).
3. Restore the backup as above.
4. Open `.env.from-backup` and copy its `APP_KEY=` and `ZIONEX_AUDIT_KEY=` lines over the ones in `.env`. Then run
   `php artisan optimize`. Delete `.env.from-backup` afterwards.
5. Send the new installation code to SyncLytics (Chapter 7): the licence follows the server.

**Why step 4:** pastoral care notes, prayer requests and some passwords are stored locked with `APP_KEY`, and the
audit trail is sealed with `ZIONEX_AUDIT_KEY`. With the new server's own keys, Zoe could not read them.

**Note:** restoring is never a button in the browser. It needs somebody at the server, on purpose.
