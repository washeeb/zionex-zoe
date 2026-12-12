# Optional parts

Each of these is switched on only if the church uses it. Some need a paid extra in the licence.

## 12.1 Text messages (SMS)

**Messages → Message settings & reminders**: choose the provider (Hubtel, Arkesel, mNotify or Twilio), enter the
account details and the **sender ID** the provider approved, and send a test.

**Why:** reminders, receipts by SMS and member app sign-in codes go out through the church's own provider account,
paid to that provider.

## 12.2 Online giving (giving extra)

**Giving → Online payment settings**: the provider (Paystack, Hubtel or Flutterwave) and its keys. Members then give
on the public giving page or in the member app. Zoe must have an **internet name**, so the provider can send members
back and confirm payments.

## 12.3 Sermon podcast and large uploads (media extra)

Sermon audio may be up to 200 MB a file. The installers already set PHP and the web server to take that.

**Why it matters only for other set-ups:** if Zoe runs behind a web server you set up yourself, raise its own upload
limit to 210 MB too. The **Podcast** page warns when the server takes less than Zoe's limit.

Allow about 50 MB per sermon on the disk, or keep audio in cloud storage (12.5).

## 12.4 Live services (media extra)

**Media → Live services** shows services streamed on YouTube, Cloudflare Stream or Mux; nothing is installed for
those. A church that streams **from its own server** installs the free **MediaMTX** program beside Zoe:

1. In **Live services → Stream provider**, choose *the church's own media server*, give its player and streaming
   addresses, and save. Zoe shows the lines to put in MediaMTX's `mediamtx.yml`.
2. Replace each line of the same name in `mediamtx.yml` with Zoe's, restart MediaMTX, and run it as a service.
3. Open port **1935** (streaming software such as OBS sends there). Serve port **8888** over https through the web
   server, for example as `live.church.example.org`. Keep **9996** and **9997** closed to the outside.

**Why so many steps:** the video then never leaves the church's own servers. It needs about 4 to 6 Mbit/s upload from
the church, plus 3 Mbit/s for each viewer, which few church connections have; YouTube needs none of that.

A **live audio cast** (radio-style) plays any Icecast or Shoutcast stream with an https address.

## 12.5 Cloud storage for audio and recordings

**Media → Live services → File storage…**: Amazon S3 or an S3-compatible service (Cloudflare R2, Backblaze B2, Wasabi, DigitalOcean
Spaces). Make a **private** bucket and a key that may use only that bucket. Keep the server's clock right (Windows
Time, or time syncing on Ubuntu), because the links are signed with the time.

**Warning:** files kept in cloud storage are **not** in Zoe's backups. Turn on the storage's own versioning.

## 12.6 The member app (paid extra)

Members open `https://<the church's address>/my/` and add it to their home screen. It needs:

- **An internet name and the right address**: `APP_URL` in `.env` must be exactly the address members use (the
  installers set it). Passkeys and sign-in links work only for that address.
- **E-mail** (Chapter 8.3) for sign-in links, and **SMS** (12.1) for sign-in codes by text.
- For giving in the app, online giving (12.2); for sermons and live services, the media extra.

**Why the right address:** a passkey made for one address does not work at another, and a sign-in link would point
somewhere members cannot reach.
