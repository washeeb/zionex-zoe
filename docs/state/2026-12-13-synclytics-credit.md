# SyncLytics SMS/WhatsApp credit in Zoe, part B2 (2026-12-13)

Branch `synclytics-credit`, stacked on `whatsapp` (PR 47). The licence-server side is the Suite's part B1
(branch `message-credit`).

- `Credit` keeps the check-in answer's `messages` grant in `system_meta` (`synclytics_credit`), with the token
  encrypted. It is forgotten when an answer carries none.
- `Gateways\SyncLyticsCredit` posts to `<licence server>/api/license/messages/send` and `/balance`, sending the
  licence id, installation id and token. Batches go 100 at a time. A refusal (no credit) stops the message; sending it
  again goes on from where it stopped. No delivery status comes back.
- The SMS provider `synclytics` ("SyncLytics credit") is only offered once credit was granted. WhatsApp
  `via: synclytics` keeps the church's own keys for later. Messages record provider `synclytics`.
- Web: the provider option, the credit left, and the own account / SyncLytics choice on the WhatsApp card.
- Tests: `MessageCreditTest` (2) and the check-in in `ReleaseTest`. Server 205/205; web Messages 4/4.

Next: B3, SES Licensing: add credit to a licence on a paid invoice, set the approved sender, show balances.
