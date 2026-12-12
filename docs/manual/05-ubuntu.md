# Installing on Ubuntu

For a rented server or a server in the building, with **Ubuntu 24.04**. Every command below is typed on the server,
after signing in to it (for example `ssh root@<server address>` from your PC).

## 5.1 Before you start

- **With an internet name:** point it at the server's address (an *A record* at your domain seller) and wait until
  it works (`ping church.example.org` shows the server's address).

**Why:** the free certificate is only given once the name reaches this server.

- Copy the release ZIP to the server, for example from your PC:

```powershell
scp C:\Downloads\zionex-zoe-1.2.0-grace-chapel-B7K2M9QX.zip root@<server address>:~/
```

## 5.2 Install

On the server:

```bash
sudo apt-get update && sudo apt-get install -y unzip
cd ~ && unzip -q zionex-zoe-*.zip -d zoe
sudo bash zoe/installer/ubuntu/install.sh --zip ~/zionex-zoe-*.zip --domain church.example.org --email you@example.org
```

Leave out `--domain` and `--email` for a server used only inside the church.

The script works through nine steps (5 to 10 minutes): PHP 8.4, PostgreSQL 17 and the Caddy web server from their
makers, the database, Zoe itself, the keys, the web server with https, the scheduler and the firewall (SSH, 80 and
443 only). Then:

1. It shows the **backup passphrase**. **Write it down now**, away from the server (Chapter 10).
2. It asks for the **church's name**, then the **super admin's e-mail, name and password**.
3. It shows the **installation code** for the licence (Chapter 7).

**Check:** open `https://church.example.org/app/` (or `https://<server address>/app/`) in a browser.

**Why https without an internet name works too:** Zoe makes its own certificate. Each device trusts it once
(Chapter 9); until then the browser warns.

## 5.3 Where things are

| What | Where |
|---|---|
| Zoe | `/var/www/zionex-zoe/server` |
| Settings | `/var/www/zionex-zoe/server/.env` (only root and Zoe can read it) |
| Backups | `/var/www/zionex-zoe/server/storage/app/backups` |
| Logs | `/var/www/zionex-zoe/server/storage/logs` |
| Web server settings | `/etc/caddy/Caddyfile` and `/etc/caddy/sites/` |
| Scheduler | `/etc/cron.d/zionex-zoe` |

## 5.4 Several small churches on one server

Each church gets its own copy, with its own folder, database, system user, internet name and licence:

```bash
sudo bash zoe/installer/ubuntu/install.sh --zip ~/zionex-zoe-*.zip --instance gracechapel --domain grace.example.org --email you@example.org
```

**Why separate copies:** one church can never see another's members, files or backups, and each is updated and
restored on its own. The `--instance` name is 1 to 20 lowercase letters, digits or dashes; its folder is
`/var/www/zionex-zoe-gracechapel`. Each release ZIP is made for one church, so use each church's own.
