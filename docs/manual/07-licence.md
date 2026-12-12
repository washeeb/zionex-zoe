# The licence

Until the licence key is entered, Zoe is **view only**: everything can be looked at, nothing new is saved.

## 7.1 Activate

1. Sign in as the super admin and open **Church → Licence** (or the first step of **Church → Set-up**).
2. Copy **This installation's code** and send it to SyncLytics.
3. Paste the **Licence key** SyncLytics sends back, and click **Enter the key**.

On a server you can also do this in the terminal: `php artisan licence:status` shows the code, and
`php artisan licence:activate <key>` enters the key (from the `server` folder).

**Why a code per installation:** the key is made for this one installation, with your church's paid extras. A key
for another installation, or for another ZionEX product, is refused with a message saying so.

## 7.2 What the licence page shows

- Who it is for, when it ends, and how many days are left. A warning shows from 30 days before the end.
- The paid extras switched on (giving, projects, property, media, the member app).
- **A new version is out**, when SyncLytics has published one (Chapter 11).

## 7.3 The daily check-in

Each night at 03:15 Zoe tells SyncLytics' licence server that it is still in use, and brings back a renewed key if
there is one, and the newest version number. Only the licence number and the installation code are sent, never the
church's records.

**Why:** a key that expects check-ins and gets none for a long time goes to a grace period, then view only. Make sure
the server can reach the internet over https.

## 7.4 When Zoe becomes view only

| Message says | What to do |
|---|---|
| *not activated* | Enter the key (7.1). |
| *expires on …* or *expired … keeps working until …* | Ask SyncLytics to renew. The renewed key arrives by itself at the next check-in, or enter it. |
| *the grace period has ended* | The same; Zoe is view only until the renewed key is in. |
| *has not been reached since …* | The server cannot reach the licence server: check its internet connection. |
| *running on a different server* / *issued for a different installation* | Zoe was moved or its hardware changed. Send the new installation code to SyncLytics. |
| *has been modified* / *has been changed* | One of Zoe's files was edited. Reinstall the release ZIP (Chapter 11), which puts the files back. |
| *withdrawn* | Contact SyncLytics. |

**Note:** backups keep working while Zoe is view only, so nothing is lost while it is sorted out.
