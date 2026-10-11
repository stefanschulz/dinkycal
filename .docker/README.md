# dinkycal-dev — disposable dev/test instance

Fresh Joomla 6 + MariaDB for developing `com_dinkycal` (see
[../.doc/entwicklungsplan.md](../.doc/entwicklungsplan.md) for the milestone plan).

- Front end: <http://dinkycal.localhost/>
- Admin: <http://dinkycal.localhost/administrator/> (see `.env`)
- Direct fallback (no `*.localhost` DNS, e.g. curl): <http://localhost:8091/>

All `docker compose` commands below are run from the repo root with
`--project-directory .docker`.

## Prerequisites

The shared reverse proxy must be up once (see `P:\sites\_proxy\`):

```bash
docker network create dev-proxy        # once per machine
cd P:/sites/_proxy && docker compose up -d
```

## Bring-up

```bash
cp .docker/.env.example .docker/.env       # then edit if you want
docker compose --project-directory .docker up -d
```

First boot: the official Joomla image runs an unattended install using the
`JOOMLA_*` env vars (takes ~30-60s; watch
`docker compose --project-directory .docker logs -f joomla`).

## Installing the extension

On Windows run the `docker exec`/`docker cp` commands from **Git Bash with
`MSYS_NO_PATHCONV=1`** (otherwise `/var/www/html` and `/tmp/...` get mangled
into Windows paths).

1. Build the packages from the repo root:

   ```bash
   php build/package.php
   ```

   → one zip per extension, e.g. `dist/com_dinkycal.zip`, `dist/mod_dinkycal.zip`
   (the release package with all four is built by `php build/release.php`, see the top-level README)

2. Install each into the running instance (`com_dinkycal` first - `mod_dinkycal`
   depends on it):

   ```bash
   docker cp dist/com_dinkycal.zip dinkycal_dev_web:/tmp/pkg.zip
   MSYS_NO_PATHCONV=1 docker exec -w /var/www/html dinkycal_dev_web \
     php cli/joomla.php extension:install --path=/tmp/pkg.zip

   docker cp dist/mod_dinkycal.zip dinkycal_dev_web:/tmp/pkg.zip
   MSYS_NO_PATHCONV=1 docker exec -w /var/www/html dinkycal_dev_web \
     php cli/joomla.php extension:install --path=/tmp/pkg.zip
   ```

   Re-run the relevant pair of commands after every manifest/schema change to
   upgrade in place (the installer runs in `upgrade` mode).

## Iterating on the code

**Slow, faithful loop** (matches how it ships): edit `extension/`, rebuild the
zip, re-run `extension:install`, refresh.

**Fast loop**: after the first install, uncomment the `../extension/...` bind
mounts in `docker-compose.yml` and re-run
`docker compose --project-directory .docker up -d`. Edits under `extension/`
then apply immediately. Re-run `extension:install` only when the manifest or
`sql/` changes.

## Reset

```bash
docker compose --project-directory .docker down -v
docker compose --project-directory .docker up -d
```
