# What you need

## The computer

| | Smallest | Recommended |
|---|---|---|
| **Memory** | 4 GB | 8 GB or more |
| **Processor** | 2 cores | 4 cores |
| **Disk free** | 20 GB | 100 GB or more, on an SSD |
| **System** | Windows 10 or 11 (64-bit), Windows Server 2019 or later, or Ubuntu 24.04 | |

**Why the disk:** sermon audio, recordings and the backups (seven nights are kept) take the most room. Allow about
2.5 GB a year for a weekly podcast, and the size of the database and files again for each backup kept.

## From SyncLytics

- **The release ZIP** (or setup.exe made from it). Install only this, never a copy of Zoe from anywhere else.

**Why:** the release is signed. Zoe checks its own files, and a changed file makes it view only until it is put back.

## For the installation

- **An administrator account** on the computer (Windows), or a user who may use `sudo` (Ubuntu).
- **Internet during the installation**, to fetch PostgreSQL, PHP and the web server from their makers. With no
  internet, use the offline pack (Chapter 4).
- **Ports 80 and 443 free.** These are where web servers listen. If another web server (IIS, Apache, another
  program) already uses 443 on that computer, the installer stops and names it.
- **Optional: an internet name** (for example `church.example.org`) pointing at the server, and an e-mail address
  for certificate notices. On a server in the building, the router must send ports 80 and 443 to it.

## After the installation

- **The server may reach SyncLytics over https** for the daily licence check-in (Chapter 7).
- **An e-mail account for Zoe to send from** (sign-in codes, member app links, receipts): an SMTP address, user and
  password from your e-mail provider.
- **Optional: an SMS provider account** (Hubtel, Arkesel, mNotify or Twilio) for text messages, and/or a **WhatsApp
  Business account** (Meta) for WhatsApp messages (Chapter 12.1).
- **Somewhere to keep backup copies away from the building**: a USB disk kept at home, or cloud storage (Chapter 10).
