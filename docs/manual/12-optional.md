# Optional parts

Each of these is switched on only if the church uses it. Some need a paid extra in the licence.

## 12.1 Text messages (SMS)

**Messages → Message settings & reminders**: choose the provider (Hubtel, Arkesel, mNotify or Twilio), enter the
account details and the **sender ID** the provider approved, and send a test.

**Why:** reminders, receipts by SMS and member app sign-in codes go out through the church's own provider account,
paid to that provider.

### WhatsApp (free in Zoe)

Messages and reminders can also go by WhatsApp, through the church's own **WhatsApp Business account** (Meta's
WhatsApp Cloud API). Zoe charges nothing for this; Meta bills the church for each conversation the church starts.

1. In Meta's **WhatsApp Manager**, add the church's number and verify the business.
   **Why:** Meta only lets a checked business send messages that members did not ask for first.
2. Create one **message template** (category *Utility* or *Marketing*) whose text is just `{{1}}`, for example
   named `zoe_message`, and wait for Meta to approve it.
   **Why:** WhatsApp only lets a business start a conversation with an approved template; Zoe puts each message
   into its one blank, so one template carries every message.
3. In Meta's app, make a **system user** with a permanent access token for WhatsApp, and note the **phone number ID**
   (WhatsApp → API Setup) and the **app secret** (App settings → Basic).
   **Why:** a permanent token keeps working; the everyday token from the set-up page stops after a day.
4. In Zoe, **Messages → Message settings & reminders → WhatsApp**: enter the phone number ID, the token, the
   template name and language, and the app secret, then **Save WhatsApp** and **Send a test**.
5. Copy the **webhook address** and **verify token** Zoe then shows into Meta's app (WhatsApp → Configuration →
   Webhook) and subscribe to **messages**.
   **Why:** that is how WhatsApp tells Zoe a message was delivered or failed, and that someone replied **STOP**
   (Zoe then puts the number on the stop list). It only works when the server has a web address with https
   (Chapter 6); without it messages still go but show as "sent", never "delivered".

New lines in a message are sent as " · ", because WhatsApp does not allow them in a template's blank. Receipts
and member app sign-in codes still go by SMS or e-mail.

### SyncLytics credit instead of your own account

A church that does not want its own SMS provider or WhatsApp Business account can buy **SMS and WhatsApp credit
from SyncLytics**. Once SyncLytics has added it, it shows in Zoe after the next daily licence check-in (Chapter 7).

- **SMS:** in Message settings choose the provider **SyncLytics credit**, type the sender name you would like, and
  save. **Why:** SyncLytics asks its provider to approve that name for you; until it is approved, messages come
  from SyncLytics' name. Each part of an SMS uses one credit.
- **WhatsApp:** on the WhatsApp card choose **SyncLytics credit** and save. **Why:** messages then come from
  SyncLytics' WhatsApp number with the church's name first, and need no Meta account of your own. Each message uses
  one credit.
- **Bundles** (GHS, before any VAT and levies; credit never runs out): SMS 500 for 25, 2,000 for 90, 5,000 for
  200, 20,000 for 700; WhatsApp 100 for 60, 500 for 275, 2,000 for 1,000. **Why WhatsApp costs more:** Meta charges
  for each message; through the church's own WhatsApp account it is free of SyncLytics' charge.
- **Check the credit** on the same page says what is left. When it runs out, a message stops with "Not enough
  SyncLytics credit"; once SyncLytics adds more, **Send again** goes on from where it stopped.
- Delivery reports do not come back this way: messages show as "sent".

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
