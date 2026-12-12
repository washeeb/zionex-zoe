# Installing with Docker

For a computer that already runs Docker (Docker Engine with Compose on Linux). Zoe, its database and the Caddy web
server each run in their own container.

## 6.1 Settings

From the folder the release ZIP was unpacked into:

```bash
cp installer/docker/.env.docker.example installer/docker/.env
nano installer/docker/.env
```

Fill in at least:

| Setting | What to put |
|---|---|
| `DOMAIN` and `APP_URL` | The internet name, e.g. `church.example.org` and `https://church.example.org` |
| `ACME_EMAIL` | An e-mail for certificate notices |
| `DB_PASSWORD` | A long random password (letters and digits) |
| `BACKUP_PASSPHRASE` | 12 or more characters, **written down** and kept away from the server |
| `MAIL_*` | Your e-mail provider's SMTP details |

**Warning:** `installer/docker/.env` holds the church's secrets. Never e-mail it, put it in a shared folder, or add
it to a Git repository.

## 6.2 Start

```bash
docker compose -f installer/docker/docker-compose.yml --profile https up -d --build
docker compose -f installer/docker/docker-compose.yml logs app | head -30
```

The first start prints **two keys** (`APP_KEY` and `ZIONEX_AUDIT_KEY`). **Copy both lines into
`installer/docker/.env` at once**, then restart (`... up -d`).

**Why at once:** they are made fresh on every start until they are saved. Zoe then could not read what it stored
with the earlier key.

Then, the first time only:

```bash
docker compose -f installer/docker/docker-compose.yml exec -u www-data app php artisan zoe:install "Grace Chapel"
docker compose -f installer/docker/docker-compose.yml exec -u www-data app php artisan zoe:super-admin admin@church.example.org "Full Name"
```

**Check:** open `https://church.example.org/app/`.

**Why `--profile https`:** it adds Caddy, which fetches and renews the certificate. Without it, Zoe answers only on
`127.0.0.1:8080`, for a web server of your own in front (set `TRUSTED_PROXIES` to its address).

## 6.3 Where things are

The database is in the Docker volume `db-data`; uploads, recordings, backups and logs in `storage`. Back the volumes
up with the rest of the machine, and keep Zoe's own backups too (Chapter 10).
