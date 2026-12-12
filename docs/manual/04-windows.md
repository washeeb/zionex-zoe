# Installing on Windows

## 4.1 Before you start

- Sign in to Windows with an **administrator** account.
- Set the PC **never to sleep** (Settings → System → Power → Screen and sleep → "Never" when plugged in).

**Why:** staff and phones reach Zoe through this PC. While it sleeps, Zoe is not there, and the nightly backup at
02:00 does not run.

- Give the PC a **fixed address on the network** (ask whoever set up the router to reserve its address).

**Why:** phones and other computers are told Zoe's address once. If the router hands this PC a different address
next week, they can no longer find it.

## 4.2 Run setup.exe

1. Copy `ZionEXZoe-setup-<version>.exe` from SyncLytics to the PC, right-click it and choose **Run as administrator**.
2. **Who will use Zoe on this computer?**
   - *The church network: phones and other computers too*, for most churches.
   - *This computer only*, when only the person at this PC uses Zoe.
3. **Reached from the internet?** Leave both boxes empty unless the PC has an internet name pointing at it and the
   router forwards ports 80 and 443 to it. Then type the name (for example `church.example.org`) and an e-mail
   address for certificate notices.
4. A blue window opens and works through nine steps. This takes 5 to 15 minutes, mostly downloading.
5. At the end it shows a **backup passphrase** in yellow. **Write it down now** and keep it away from the PC
   (Chapter 10). It is shown only this once.
6. It asks for the **church or denomination's name**, then the **super admin's e-mail address, full name and a
   password** (at least 12 characters, letters with numbers or symbols). The password is not shown as you type.
7. It shows the **installation code**. Send it to SyncLytics for the licence key (Chapter 7). Press Enter to close.

**Warning:** the backup passphrase cannot be shown again or recovered. Without it, no backup can be opened.

**Check:** open `https://localhost/app/` on the PC. The Zoe sign-in page appears, with no certificate warning.

## 4.3 What was installed, and where

Everything is in `C:\ZionEXZoe`: Zoe itself (`server`), its own database (PostgreSQL 17, the Windows service
`ZionEXZoeDB`), PHP 8.4 and the Caddy web server. Windows starts them by itself at every boot (Task Scheduler:
*ZionEX Zoe Web*, *ZionEX Zoe PHP 1* to *6*, *ZionEX Zoe Scheduler*).

**Why its own copies:** another program on the PC (the ZionEX Suite, or another database) is left exactly as it was.
If port 5432 is taken, Zoe's database uses the next free one.

The passwords made for the database are in `C:\ZionEXZoe\installer-secrets.txt`, which only administrators can open.
Zoe's settings file `C:\ZionEXZoe\server\.env` and the church's files are also closed to everyone else.

## 4.4 Without internet: the offline pack

Use this only when the PC has no internet on the day, or the download sites are blocked.

1. On **any PC that has internet**, open PowerShell and run (the script comes with setup.exe from SyncLytics):

```powershell
powershell -ExecutionPolicy Bypass -File offline-pack.ps1 -Out D:\offline-pack
```

2. Copy the `offline-pack` folder to a USB stick, **beside setup.exe**, keeping its name.
3. On the church PC run setup.exe from the USB stick as in 4.2. It finds the folder by itself and downloads nothing.

**Why:** every file in the pack is checked against the fingerprint recorded when it was downloaded, so a damaged
or swapped file is refused.

## 4.5 Firewall

With *the church network*, the installer opens ports 80 and 443 for the **private** and **domain** network types
only. If phones cannot reach Zoe, check that Windows calls the church network *Private* (Settings → Network →
the network → Network profile type).

## 4.6 Uninstalling

Settings → Apps → ZionEX Zoe → Uninstall stops and removes the scheduled tasks, the firewall rule, the certificate and
the database service. The folder `C:\ZionEXZoe` (database, files, backups) is **kept**; delete it yourself only after
copying a backup elsewhere.
