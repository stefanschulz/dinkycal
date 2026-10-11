# Rehearsal instance: restored copy of the empulsiv live site

For rehearsing the switch from iCagenda to DinkyCal (see [../../.doc/umstieg-icagenda.md](../../.doc/umstieg-icagenda.md))
on a restored Akeeba backup of empulsiv.de before touching the live site. Disposable: recreate it whenever a
newer backup should be tried. Not part of the DinkyCal development instance in `..` (`docker-compose.yml` there).

| What | Where |
|---|---|
| Site | <http://localhost:8140/> |
| Backend | <http://localhost:8140/administrator/> - as on the live site: Admin Tools redirects to `/` unless the secret URL parameter is given |
| phpMyAdmin | <http://localhost:8141/> |
| Database | `127.0.0.1:3340`, database `joomla`, user `joomla`/`joomla` (root/root), prefix `jos_` |

The users, passwords and the Admin Tools secret are the live site's (they come with the backup). Mail sending is
switched off (`mailonline = false`), the site is called "empulsiv (Probeinstanz)". The stack is PHP 8.4 + Apache +
MariaDB 11.4, built from the empulsiv template's `.docker/Dockerfile` (`../../../../templates/empulsiv/.docker`, which
has to exist next to this repository).

## Restore a backup

The backup folder (default `P:/dev/#prework`, override with `BACKUP_DIR`) is mounted read-only at `/backup` and holds
the Akeeba archive (`site-….jpa` plus `.j01`, `.j02`, … parts) and an Akeeba Kickstart file (`restorek91.php`, 9.1).
On Windows run everything from Git Bash with `MSYS_NO_PATHCONV=1`.

```bash
cd .docker/rehearsal
docker compose up -d --build                      # empty docroot + empty database

# 1. extract the archive (all parts are found next to the .jpa; ~6 GB, a few minutes)
docker exec -d empulsiv_rehearsal_web sh -c \
  'php -d memory_limit=1G -d max_execution_time=0 /backup/restorek91.php /backup/<site-….jpa> /var/www/html > /tmp/extract.log 2>&1'

# 2. the unattended ANGIE restoration: write its config, point it at this stack, run it
docker exec empulsiv_rehearsal_web sh -c 'cd /var/www/html/installation && php cli.php config:make'
docker exec empulsiv_rehearsal_web sh -c 'cd /var/www/html/installation && sed -i -E \
  "s/^(    dbhost: ).*/\1db/; s/^(    dbname: ).*/\1joomla/; s/^(    dbuser: ).*/\1joomla/; s/^(    dbpass: ).*/\1joomla/; \
   s/^(    maxexectime: ).*/\130/; s/^(  mailonline: ).*/\10/; \
   s/^(  sitename: ).*/\1\"empulsiv (Probeinstanz)\"/; s/^(  siteemail: ).*/\1rehearsal@localhost/" config.yml.php'
docker exec empulsiv_rehearsal_web sh -c 'cd /var/www/html/installation && php -d memory_limit=1G -d max_execution_time=0 cli.php execute'

# 3. clean up and fix ownership
docker exec empulsiv_rehearsal_web sh -c 'cd /var/www/html && rm -rf installation \
  && mkdir -p tmp cache administrator/cache administrator/logs logs && chown -R www-data:www-data /var/www/html'
```

`config:make` takes the live database credentials from the backup into `config.yml.php`; the `sed` replaces them with
this stack's. Run step 2 only after step 1 has finished (`pgrep -f restorek91`).

## Rehearse the switch

Install `.releases/pkg_dinkycal-<version>.zip` through the backend (Extensions -> Install). Installing through
`docker exec ... php cli/joomla.php extension:install` runs as root and leaves root-owned files; run
`chown -R www-data:www-data /var/www/html` afterwards, or a later update through the backend fails with "Copy file failed".
Then follow the checklist. Old iCagenda URLs of the restored site, e.g.
`/kalender/402-madis-live-tour-2026/2026-10-13-19-15`, can be tried against the redirects with `curl -I`.

```bash
docker compose down -v        # throw it away (database and files)
```
