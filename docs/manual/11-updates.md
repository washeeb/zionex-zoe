# Updates

When SyncLytics publishes a new version, **Church → Licence** says so (after the nightly check-in). SyncLytics sends
the new release ZIP (and setup.exe).

## 11.1 Install an update

- **Windows:** run the new `ZionEXZoe-setup-<version>.exe` as administrator and answer the same two questions.
- **Ubuntu:** copy the new ZIP to the server and run the same command as the installation:

```bash
cd ~ && rm -rf zoe && unzip -q zionex-zoe-<new>.zip -d zoe
sudo bash zoe/installer/ubuntu/install.sh --zip ~/zionex-zoe-<new>.zip
```

  (The internet name of the last installation is kept; add `--no-domain` to drop it.)

- **Docker:** unpack the new ZIP over the old folder, keeping `installer/docker/.env`, then
  `docker compose -f installer/docker/docker-compose.yml --profile https up -d --build`. Make a backup first
  (**Church → Backups → Back up now**, then download it).

## 11.2 What an update does

1. Pauses the scheduler, so nothing starts halfway.
2. **Makes a backup** (*Before the update* in the list). If that backup fails, the update **stops and changes
   nothing**, and says why.
3. Replaces Zoe's files. The settings file, the church's files and the backups are kept.
4. Brings the database up to date, then starts everything again and checks Zoe answers.

**Why the backup first:** if anything goes wrong with the new version, the church goes back to exactly where it was
with a restore (Chapter 10).

**Tip:** update outside service times. It takes a few minutes, and Zoe is briefly unavailable.
