# 2026-12-12 — The installation guide

**Found:**
- `zoe:restore` takes a path (from the `server` folder), not a bare file name.
- A restore on a new server keeps that server's `APP_KEY` and `ZIONEX_AUDIT_KEY`; care notes, prayer requests and
  some secrets are encrypted with `APP_KEY`, so the guide has the step to copy both from `.env.from-backup`.
- The platform's licence messages say "Settings → Licence" and "connect head office", which is the Suite's wording;
  in Zoe the page is Church → Licence.

**Decided:**
- The guide follows the Suite's: chapters in Markdown, one PDF built locally, not kept in git.
- It documents what the code does today, checked against it, not what the plan says.
- The licence wording belongs in the platform (a page name from the app's own settings): a follow-up, not part of
  the guide.

**Why:** the owner wants a lay-person installation guide with the reason for each step, rebuilt each phase.
