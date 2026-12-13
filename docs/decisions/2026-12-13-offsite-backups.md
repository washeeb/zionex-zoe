# 2026-12-13 — Off-site backup copies

**Owner:** free in Zoe, every kind of place (in the Suite, cloud and SFTP copies stay the paid add-on).

**Decided:**
- The Suite's destinations code moved to the platform (0.8.0) instead of a copy in Zoe; the platform has no licence
  rule, each app decides which kinds it allows.
- Settings are tested with a small file before saving, so a wrong key or an unplugged drive shows at once, not at
  02:00. A place switched off is saved without the test.
- A copy that fails does not fail the backup: the backup is on the server and the run says which copy failed and
  why, as in the Suite's "partial".
- Destination changes go straight to the audit trail (not the Recorder): like backups they must work while the
  licence is view only, and they are node-local, never synced, so no outbox event.
