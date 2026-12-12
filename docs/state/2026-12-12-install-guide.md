# 2026-12-12 — The installation guide (part 12c)

Part 12 is done (release and licence, backups, the four install routes, the guide).

- `docs/manual/00-about.md` … `14-reference.md`: choosing, requirements, Windows, Ubuntu, Docker, licence, first
  set-up, devices and certificates, backups and restoring (with moving to a new server), updates, optional parts,
  problems, reference. Facts come from `docs/install-requirements.md` and the code (commands, menus, roles, schedule).
- `web/scripts/manual.mjs` (`npm run manual` in `web`): marked + Playwright's Chromium (pinned 1.63.0, the version
  whose browser is already installed for the Suite) print it to `docs/manual/ZionEX-Zoe-Installation-Guide.pdf`
  (27 pages; gitignored). Rebuild it whenever a chapter or the product changes; update the chapters with each part.
