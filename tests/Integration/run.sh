#!/usr/bin/env bash
# Integration tests of DinkyCal J! against a real, throw-away Joomla: starts Joomla + MariaDB, builds the package,
# installs it, runs the phpunit suite "Integration" and checks the PHP log for warnings. Run it from the repository root:
#
#   tests/Integration/run.sh          # leaves the containers running when something failed (to look around)
#   KEEP=1 tests/Integration/run.sh   # leaves them running always
#
# Needs Docker, PHP and `composer install`. On Windows run it from Git Bash.
set -euo pipefail
export MSYS_NO_PATHCONV=1

cd "$(dirname "$0")/../.."

PORT="${DINKYCAL_IT_PORT:-18080}"
export DINKYCAL_IT_PORT="$PORT"
export DINKYCAL_IT_URL="http://localhost:${PORT}/"
COMPOSE=(docker compose -f tests/Integration/docker-compose.yml)

cleanup() {
  local status=$?
  if [ "${KEEP:-0}" != "1" ] && [ "$status" = "0" ]; then
    "${COMPOSE[@]}" down -v --remove-orphans > /dev/null 2>&1 || true
  else
    echo "Containers left running on port ${PORT} (docker compose -f tests/Integration/docker-compose.yml down -v removes them)."
  fi
}
trap cleanup EXIT

"${COMPOSE[@]}" down -v --remove-orphans > /dev/null 2>&1 || true
"${COMPOSE[@]}" up -d

echo "Waiting for Joomla to install itself ..."
for i in $(seq 1 90); do
  if curl -fsS "${DINKYCAL_IT_URL}administrator/" 2>/dev/null | grep -q 'name="passwd"'; then
    break
  fi
  if [ "$i" = "90" ]; then
    echo "Joomla did not come up in time" >&2
    "${COMPOSE[@]}" logs --tail 40 joomla >&2 || true
    exit 1
  fi
  sleep 4
done

php build/release.php > /dev/null
version="$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' pkg_dinkycal.xml | head -1)"
package=".releases/pkg_dinkycal-${version}.zip"
container="$("${COMPOSE[@]}" ps -q joomla)"

docker cp "$package" "${container}:/tmp/pkg.zip"
docker exec -w /var/www/html "$container" php cli/joomla.php extension:install --path=/tmp/pkg.zip

# Errors have to show up: in the pages (display_errors) and in the log.
docker exec "$container" sh -c "printf 'display_errors=1\nerror_reporting=E_ALL\nlog_errors=1\n' > /usr/local/etc/php/conf.d/zz-dinkycal-it.ini"
docker exec "$container" sed -i "s/public \$error_reporting = '[a-z]*';/public \$error_reporting = 'maximum';/" /var/www/html/configuration.php
docker exec "$container" chown -R www-data:www-data /var/www/html

# iCagenda's tables, as far as the migration reads them.
prefix="$(docker exec "$container" php -r 'require "/var/www/html/configuration.php"; echo (new JConfig)->dbprefix;')"
sed "s/#__/${prefix}/g" tests/Integration/fixtures/icagenda.sql | "${COMPOSE[@]}" exec -T db mariadb -uroot -proot joomla

since="$(date -u +%Y-%m-%dT%H:%M:%S)"
vendor/bin/phpunit --testsuite Integration

if "${COMPOSE[@]}" logs --since "$since" joomla 2>&1 | grep -E 'PHP (Warning|Deprecated|Notice|Fatal error|Parse error)'; then
  echo "The PHP log of the integration run contains warnings or errors (see above)." >&2
  exit 1
fi

echo "Integration tests passed."
