# Problems and fixes

| What you see | Why | What to do |
|---|---|---|
| The installer stops: *port 443 is already used by …* | Another web server (IIS, Apache, another program) holds https. | Stop or remove it, or install Zoe on another computer. Run the installer again. |
| The installer stops: *could not download …* | No internet, or a site is blocked. | Use the offline pack (4.4). On Ubuntu, wait a few minutes and run again. |
| The browser warns that the connection is not private | The device does not yet trust Zoe's own certificate. | Trust it once (9.2). With an internet name, check the name points at the server. |
| Phones cannot open Zoe at all | Wrong address, PC asleep or off, or the firewall. | Use the address shown at the installation; set the PC never to sleep; check the network is *Private* (4.5). |
| *View only* banner | The licence (Chapter 7.4). | Follow the message; backups keep running meanwhile. |
| No e-mails arrive | E-mail settings missing or wrong. | Chapter 8.3, then **Church → Set-up → Test e-mail**. |
| **Church → Backups** says *no passphrase* | `BACKUP_PASSPHRASE` is empty. | On a server: `php artisan zoe:backup:key` (from the `server` folder) makes one and shows it once: write it down. Docker: set it in `installer/docker/.env`. |
| **Church → Backups** says the tools are not found | PostgreSQL's `pg_dump` is not where Zoe looks. | The installers set `BACKUP_PG_BIN`; on a set-up of your own, set it to PostgreSQL's `bin` folder. |
| An update stops: *the backup before the update failed* | Nothing was changed. | Read the reason on **Church → Backups**, fix it, run the update again. |
| Uploading a sermon fails | The file is over the limit. | Over 200 MB: shorten or compress the audio. Behind your own web server: 12.3. |
| A page says *Server error* | Something unexpected. | Note the time and send the newest lines of the log to SyncLytics (paths in Chapter 14). |

**Note:** SyncLytics may ask for the **installation code** (Church → Licence) and the version. Never send the
`.env` file, the backup passphrase or `installer-secrets.txt` to anybody.
