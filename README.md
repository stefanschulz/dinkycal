<img src=".design/logo.svg" width="96" alt="DinkyCal logo" align="right">

# DinkyCal J!
Slim Joomla 6 component to manage and display calendar / event entries (current version: see [CHANGELOG.md](CHANGELOG.md)): categories, venues
with OpenStreetMap map, event list with search and month grouping, notice badges, tours, module, content
plugin, Smart Search plugin, JSON/ZIP and iCalendar export, import and an iCagenda migration.
See [.doc/installation.md](.doc/installation.md) and [CHANGELOG.md](CHANGELOG.md).

## Versions and map services

Only the latest release is maintained; please update rather than use an older one.

Visitors contact no map service: an event page shows a picture of the map from your own site and a link to openstreetmap.org.
In the backend, the editor's browser loads map tiles from the public OpenStreetMap servers and, on the button "Find address", asks
[Nominatim](https://operations.osmfoundation.org/policies/nominatim/). The search can be switched off or pointed to another
service in the component options. Versions before 1.8.0 looked addresses up on every view of an event page. Whoever runs a site is
responsible for its use of these services.

## Build and release

```
php build/package.php   # development: one zip per extension in dist/
php build/release.php   # release: .releases/pkg_dinkycal-<version>.zip + .sha256/.sha384/.sha512 + update.xml
```

`release.php` zips the component, module and both plugins, wraps them with `pkg_dinkycal.xml` (and the licence as `LICENSE.txt`)
into one Joomla package and writes the update feed. `.releases/` is not versioned. To release a version:

1. Set the same `<version>` in `extension/com_dinkycal/dinkycal.xml` and `pkg_dinkycal.xml` (and in the module/plugin
   manifests if they changed); add the version to `CHANGELOG.md`.
2. Run `php build/release.php` (it stops when the two versions differ) and install the package on a test site.
3. Upload `pkg_dinkycal-<version>.zip`, its three hash files and `update.xml` to
   `https://www.the-loom.de/extensions/dinkycal/`. `update.xml` always describes the newest release only; older zips stay on the server.
4. Commit and tag: `git tag -a v<version> -m "DinkyCal <version>"`.

## Tests

```
composer install
composer test           # phpunit, tests/Unit
php build/check.php     # versions, XML, language files, schema scripts
composer test:integration   # needs Docker: a throw-away Joomla + MariaDB, installs the package, runs tests/Integration
```

The unit tests cover what needs nothing else from Joomla (path rules, parsing, escaping, keys); `tests/Stubs` holds the few Joomla names the tested classes mention.
The integration tests drive the real backend forms and the frontend over HTTP against a Joomla in Docker (tags, copies, batch, filters, venue deleting and merging, export and import, every page without PHP errors). The GitHub CI runs the checks and unit tests on PHP 8.3 and 8.4 and the integration tests on Joomla 6.1.
