# Changelog

Versions follow the `com_dinkycal` manifest and its schema update scripts
(`extension/com_dinkycal/admin/sql/updates/mysql/`).

## 1.8.4 - 2027-01-02

An address chosen with "Find address" is now written into the address field. Lists with pictures show a placeholder for events without one; you can set your own in the options.

### Added

- Placeholder picture in event list and module; option for an own one.

### Changed

- The chosen search result replaces the address: street, postcode, town and country, or the result's full name without a street.

## 1.8.3 - 2026-12-26

Export and import now take the position and map picture of venues along. Also removes a stray blank before the comma between date and time.

### Added

- Venues in the export carry position, zoom level and, in a ZIP with images, the map picture; importing restores them for new venues.

### Fixed

- Event page, event list and module write date and time without template whitespace in between.

## 1.8.2 - 2026-12-26

Fixes the text and link below the map picture being cut off in some templates. New map pictures are larger and show more of the surroundings; take a picture again to get the new size.

### Changed

- Map pictures are up to 800 x 450 (before: 600 x 300).
- A chosen address opens one zoom level further out.

### Fixed

- The map block on the event page has a new CSS class, `dinkycal-location-map`; styles for the former embedded map no longer apply to it.

## 1.8.1 - 2026-12-26

The venue list can now be filtered by map picture and by upcoming or past events, and shows which venues already have a picture.

### Added

- Venue list filters "Map picture" and "Events", and a label at venues with a map picture.

### Changed

- "Without events" moved from the filter "Check" to the filter "Events".

## 1.8.0 - 2026-12-26

Event pages show a map picture from your own site, linked to OpenStreetMap; visitors no longer contact map services. Take the picture once at each venue; until then there is only the link.

### Added

- Button "Find address" at the venue and a marker set by clicking into the map; the venue keeps the position.
- Button "Use as map picture": the venue keeps a picture of the map under `images/dinkycal/maps`; it is removed with the venue.
- Options to switch the address search off or point it to another service.
- Database fields at the venue for the map picture, position and zoom level (not part of export and import).

### Changed

- The event page shows the venue's map picture with a link to OpenStreetMap, or only a link, instead of an embedded map.
- Opening a form no longer looks up any address.
- The backend loads Leaflet 1.9.4 from the component (BSD licence included) instead of cdnjs.

## 1.7.5 - 2026-12-26

Closes security holes in the backend, so please update. Fixes problems with events, categories, tags, lists and the iCagenda migration. The address field no longer suggests places as you type; the map follows when you leave it.

### Changed and fixed

- Security: see the permission "Edit State" and the place name in the map popup below.
- Changed: no address suggestions while typing; the map preview in the backend follows when the field is left.
- Unit tests (phpunit, run by the CI) for the image path rules, venue name matching, notice badges, the transfer folder, the iCalendar writer
  and the checks of the import. They found one flaw: a tour key followed by a line break passed the key patterns; fixed.
- Fixed: saving an event no longer drops its venue or category when that entry has been unpublished (or trashed) in the meantime.
- Fixed: removing the only tag of an event now takes effect on save.
- Fixed: the event list on the website no longer remembers page, search or time range between visits of one visitor; an address shows what it says, at most 100 events per page.
- Fixed: without the permission "Edit State", the status can no longer be changed through the edit forms; new events, categories, venues and tags then start unpublished.
- Fixed: a tag link now leads to a list of the same time range as the event it belongs to (upcoming or archive), whatever the order of the menu items.
- Fixed: the place name from OpenStreetMap shown in the map popup of the backend is displayed as text, never as HTML.
- Fixed: running the iCagenda migration again after deleting something it had created brings it back instead of failing with "Duplicate entry".
- Fixed: events can be added to a tour that came from an import file.
- Fixed: events of a deleted category are now left without a category instead of pointing to one that no longer exists; the confirmation says so, and that menu items, modules and shortcodes set to it will show no events; the message names the number.
- Fixed: publishing from the list leaves out events without a category and says so; saving a published event without one shows a message instead of an error page.
- Added: the event list in the backend can be filtered for events without a category.
- Fixed: the redirect report of the iCagenda migration counts the old events whose address already shows another event, instead of always reporting 0.
- Fixed: events with the same date and time now have a fixed order, so paging through a list neither repeats nor skips one.
- Removed: the permission "Edit Own", which never had any effect, is no longer offered.

## 1.7.4 - 2026-11-18

- No change to the extension. New: continuous integration on GitHub (syntax checks of all PHP and JavaScript files, `build/check.php` for the versions, XML,
  language files and schema scripts, a test build of the package) and a release workflow that builds the package, its hashes and `update.xml` for every tag `v*`
  and attaches them to a GitHub release.

## 1.7.3 - 2026-11-18

- Fixed: closing a **new** event form without saving ("Close") ran the category check and answered with a required-field error, because the check
  of 1.5.5 also ran for the Close task. Closing never checks the data now; saving still does.

## 1.7.2 - 2026-11-15

- The export header now carries the optional field `generator` (`"dinkycal-joomla"`), as DinkyCal WP writes `"dinkycal-wp"`: information about which program wrote the file.
  Readers ignore it (still `format_version` 1), so every older importer keeps working.

## 1.7.1 - 2026-11-11

- Deleting a **venue that events still use** no longer strips those events of their place: they keep the venue's name and address as their
  own free text (place and address fields), the message afterwards says how many events were affected and the confirmation question
  tells in advance. Before, such events silently lost the place altogether.

## 1.7.0 - 2026-11-11

- **Tags for events.** DinkyCal has its own tags (not Joomla's `com_tags`): menu **Tags**, with title, unique alias, description, status
  and the number of events; deleting a tag takes it off its events. Events get a **Tags** field (search box, and users who may create
  tags can type a new one), "Save as Copy" keeps the tags. In the event list: tag marks under the title, a **Tag** filter, and the
  batch actions **Add tags** / **Remove tags**.
- **Frontend:** tags show under each event in lists (menu item option **Show tags**) and on the event page, as links to the list
  filtered by the tag. `?tag=<alias>` filters any event list (the search form has a **Tag** selector), the new menu item type
  **Events List with a Tag** fixes a tag, `{dinkycal tag=alias}` and a new module option **Tag** filter as well. Unpublished tags are
  never shown. Smart Search indexes the tags as a **Tag** facet and as text.
- **Export/import:** the shared format got the optional `tags[]` and `events[].tag_ids` (still `format_version` 1). The import finds
  tags by alias, creates missing ones (published), reports unknown references and tags only the events it adds.
- Update script `1.7.0.sql` creates the two new tables; existing events start without tags.

## 1.6.1 - 2026-10-25

- New button **Use start date** below the end date in the event form: sets the end date to the start date in one click. It is enabled only while the two dates differ. The button deliberately sits outside the calendar field: Joomla's calendar takes the first button inside its field as its own, so a button placed there breaks the calendar button and turns the date into a date-time.
- The end date now **follows the start date** when the start date is changed: while the end date is empty, equal to the previous start date (single-day events) or would end up before the new start date. A multi-day end date that is still valid is kept.

## 1.6.0 - 2026-10-20

- The backend event list now starts with the **highest ID first** (newest entries on top) instead of the start date ascending.
- New component option **Default sort order of the event list** (Options → Backend, a new tab): ID, start date, title, status or tour,
  ascending or descending. The sort selector of a fresh list shows the configured order. A sort order chosen in the list
  stays in effect for the session until the filters are reset. No update script needed: installations without the saved
  option use the new default. The front end is unaffected.

## 1.5.5 - 2026-10-15

- A category is required whenever an event is saved as **Published**, including when an existing unpublished event is changed to Published. The event form uses Joomla's standard required-field feedback, and the model enforces the rule when saving.

## 1.5.4 - 2026-10-15

- Fixed the event form map preview after **Save as venue**: quick-created and reused venues now return their address, which is added to the live venue-address list before the selection updates the map. Verified in the DinkyCal Docker test instance.

## 1.5.3 - 2026-10-14

- Tested on **Joomla 6.2.0** (PHP 8.4, fresh install, update from 1.0.0, the whole backend and front end with maximum error
  reporting, batch actions, tours, venue merge, import/export, the iCagenda migration and all 3,480 redirects it created; also
  uninstall). No incompatibility found.
- Fixed a PHP deprecation notice ("trim(): Passing null to parameter #1") in the tables' `check()`: "Save as venue" in the event form
  (`venue.quickCreate`) creates a venue without an alias, and with error display on, the notice was printed in front of
  the JSON answer. The values are now cast to strings.

## 1.5.2 - 2026-10-13

- The product is now called **DinkyCal J!** (a sister project for WordPress is called DinkyCal WP). Only the display name
  changed: the component's name in the extension list, the backend menu and the page title, the package name, the update
  server's name and the titles of the documentation. Module and plugins keep their names. Nothing that identifies the
  extension changed (element names `com_dinkycal`, `mod_dinkycal`, `pkg_dinkycal` and the plugins, namespace, tables,
  the `{dinkycal ...}` tags, the `dinkycal-...` CSS classes, the export format, the update server address), so an update
  installs over the old version as usual.

## 1.5.1 - 2026-10-13

- **Save as Copy** and **Save as Tour Copy** of an event now save the copy as **unpublished** (a copy nearly always needs changes
  first), with a message saying so; set it to Published after editing. The original is not touched.

## 1.5.0 - 2026-10-12

Cleaning up venues (plan: `.doc/ux-verbesserungen-plan.md`). No schema change, nothing changes on the front end.

- Venue list: column **Events** (links to the events of the venue), filter **Check** with "Without events" and "Possible
  doubles" (same name - ignoring case and a trailing country code like "(NL)" - or the same address, sorted so that the
  doubles stand together).
- **Merge** (marked venues -> confirmation page -> choose the venue to keep): the events of the others move to it, the others
  are deleted, the message lists their names and addresses.
- Saving a venue that exists already (same name or address) shows a warning; "Save as venue" in the event form reuses a venue
  with the same name **and** address instead of creating a second one, and mentions venues with the same name or address.

## 1.4.0 - 2026-10-12

Backend usability, from notes taken while switching empulsiv.de over (plan: `.doc/ux-verbesserungen-plan.md`). No
schema change, nothing changes on the front end.

- **Tours:** an event can be added to an **existing** tour - in the event form (Tour tab, "Add to a tour": a searchable
  list of the tours with title, number of dates and date span) and in the batch ("Add to an existing tour"). The event
  keeps all its own data. A tour with a single date left is released automatically. New list filter **Tour**
  (in a tour / without a tour) and sort option "Tour".
- **Venues:** the venue list of the event form is a searchable select (name and start of the address); "Save as venue"
  works with it. Event list: new **Venue** column, **Venue** filter (one venue, with a venue, without a venue), the search
  also looks in the free-text place and the venue's name. Batch: **Venue** sets the venue of the selected events (their
  free text is replaced; the confirmation says how many events that affects) or removes it while keeping name and address as
  free text.

## 1.3.0 - 2026-10-11

- Added the option **Show details link** (event list menu items, both types, and the module; off by default): a "Details"
  link below each event that leads to the event page (`.dinkycal-event-more > a.dinkycal-event-details`, with an
  `aria-label` naming the event), for templates and sites that had a details button in the iCagenda list. The
  title stays a link in any case.

## 1.2.1 - 2026-10-11

- Fixed: the event list ignored the menu item's "Show Page Heading" and "Page Heading" options and always showed the
  menu item's title as `<h1>`. "No" now hides the heading, a "Page Heading" text replaces the title. An item
  that never set the option (the empty "use global" value) still shows it, as before.

## 1.2.0 - 2026-10-11

- Added two options to the event list menu items (both types): **Events per page** (1-100, 0 = the system's list
  length from the Global Configuration, which used to be the only way to set it) and **Show page links**. Switched
  off, the list shows only its first page whatever the URL says - for a home page that shows the next ten events.
  Page links keep working with the chosen length (the offset is rounded to it). No schema change.

## 1.1.1 - 2026-10-11

- Redirects for the old iCagenda URLs, tested with the real empulsiv data (404 events, 2188 rows, all answered
  with 301 to a page that exists): a row is no longer written when the old URL is also the new one (the same id
  and alias by chance - the page is served as it is), and the report counts old events whose URL already shows
  another DinkyCal event (same id and alias, so the redirect cannot fire; usually another date of the same
  tour). No schema change.

## 1.1.0 - 2026-10-11

- Added search-engine friendly URLs: the component now has a Joomla router. An event is
  `<menu item>/<id>-<alias>` (e.g. `/termine/2656-madis-live-tour-2026`); without a menu item for the list
  the URL is `/component/dinkycal/event/<id>-<alias>`. The id stays in the URL on purpose: aliases are not
  unique (the dates of a tour are copies with one alias), and the URL survives a renamed event. The old
  `index.php?option=com_dinkycal&view=event&id=...` links keep working, an unknown id answers 404, and the
  event page sets a canonical link so both forms count as one page.
- Every link to an event is built in one place (`RouteHelper::event()`) and carries the alias, so the list,
  the tour dates, the module, the content plugin, Smart Search and the iCalendar export (`URL:` lines,
  absolute) produce the new URLs without a database lookup per link. Smart Search items indexed before
  the update still point to the old form (it keeps working); a reindex refreshes them.
- The event URL has to carry the right alias: `/<menu>/<id>-<alias>` with an id whose event has another alias
  answers 404 instead of showing an unrelated event. This is what keeps old URLs of other extensions (iCagenda
  ids live in the same number range) from landing on the wrong event.
- Added the migration step "Redirects for the old iCagenda URLs" (tab iCagenda migration): it writes 301
  entries into Joomla's Redirects component for every old iCagenda event URL (`[<menu path>/]<id>-<alias>`, also
  with the `/<YYYY-MM-DD-HH-MM>` date), pointing to the DinkyCal event that replaced it (via
  `#__dinkycal_migration_map`; the undated URL of a tour goes to its next date). The menu paths are detected from the
  iCagenda menu items and can be edited; the targets are built by the site router, so they follow the DinkyCal
  menu items whatever they are called. With a dry run, repeatable (own entries are updated, hand-made ones kept),
  and a warning when the "System - Redirect" plugin is off.
- Added two things for templates: the option "Show image" (event list menu items and the module, off by default)
  shows each event's picture as a list thumbnail (`.dinkycal-event-thumb`), and list and module now carry the start
  day as separate elements (`.dinkycal-event-datebox` with day, month and year, hidden by default) for a date badge.
- Added the checklist for the switch from iCagenda (`.doc/umstieg-icagenda.md`).
- No schema change (still 0.13.0).

## 1.0.0 - 2026-10-11

First release. Everything below this heading is new since the development builds; the earlier
development versions (0.x) are listed further down, the milestones M0-M9 (component skeleton up to
venues) are in [.doc/entwicklungsplan.md](.doc/entwicklungsplan.md). Database changes of the 0.x builds
stay in `admin/sql/updates/mysql/` for installations that ran them; a new installation uses
`install.mysql.sql`. `mod_dinkycal`, `plg_content_dinkycal` and `plg_finder_dinkycal` are 1.0.0 as well.

- Release packaging: one package `pkg_dinkycal-<version>.zip` (component, module, both plugins and
  `LICENSE.txt`) built by `build/release.php`, with SHA-256/384/512 files and the `update.xml` for the update
  server `https://www.the-loom.de/extensions/dinkycal/` (the placeholder URLs in the four manifests are
  gone: the package carries the update server). Author, copyright and licence in the manifests now read
  "The Loom / Stefan Schulz" and GPL version 3 or later, matching the `LICENSE` text and the sibling extensions;
  the package ships the licence as `LICENSE.txt`.

- Added the DinkyCal logo and mark (`.design/logo.svg`, `.design/mark.svg`, shipped in
  `media/com_dinkycal/images/`): the mark titles every backend page (single-colour mask that follows
  Atum's light/dark mode), the logo is the extension icon (`<icon>` in the manifest), the sidebar entry
  uses a Font Awesome calendar icon. See `.doc/logo-konzept.md`.
- Added tours (schema 0.13.0, new column `tour`): events of one tour share a key and nothing else
  (each date keeps its own venue, place and text). A new "Save as Tour Copy" button makes the copy
  another date of the original's tour (plain "Save as Copy" stays an independent event); Batch - Tour groups selected events or removes them from their tours; the
  event form has a Tour tab listing the other dates and a "Remove from the tour" switch; the
  backend list shows a "Tour (n)" badge (fixed colours, readable in light and dark mode). The event page shows "More dates of this tour" (other
  published dates with date, time and place, past ones muted). The iCagenda migration turns the
  copies of a multi-date iCagenda event into a tour, and the archive export/import carries the key.
- Added an iCalendar (.ics) export to the Export tab (format choice): the published events - all or
  only the upcoming ones, optionally one category - as an RFC 5545 file for calendar apps, with
  floating local times (no time zone, like DinkyCal itself), all-day events for events without a
  time, place, plain-text description, event page URL, category and `STATUS:CANCELLED` for cancelled
  events; the UID stays stable per event. Like the archive it can be downloaded or saved in the
  server folder (listed there as download/delete only - an .ics cannot be imported).
- Added a search form above the frontend event list (menu item option "Show search form", default
  on): free-text search (every word in title, location or venue name), category and a date range;
  all as GET parameters (`q`, `category_id`, `from`, `to`) so filtered lists can be linked and keep
  their filter across pages. A date range only narrows the list within the menu item's upcoming/past scope. The category menu item
  type fixes the category and shows no category dropdown. The date fields carry min/max matching
  that scope (upcoming: today to the last upcoming event; past: first event to yesterday; a
  category menu item: that category only), so the browser's date picker only offers days the
  list could show.
- The event list now only treats a menu item of this component's event list as "its" menu item: on
  a direct link the site's home item is merely active, which showed the home title as page heading
  and applied the home item's options.
- Export / Import screen: added the Options button to the toolbar (and dropped the leftover Back
  button from the old migration page); the files in the server folder
  moved to their own tab ("Files on the server") with a Joomla-style table - per file Analyse,
  Import, Download and Delete - and the result of the last analysis/import shown below it; the
  Import tab keeps the rules and the upload. After an export saved on the server, an upload, an
  analysis or an import (and an iCagenda migration step) the screen switches to the tab that
  shows the result.
- Added the import to the Export / Import screen: reads a JSON file or ZIP made by the export,
  from an upload (limited by the server's upload size) or from the server folder (for large
  archives, e.g. copied by FTP). It only ever adds: a category with the same alias, a venue with
  the same name and address and an event with the same title, dates, start time, venue and
  location count as present and are skipped, so importing twice - or a file from the same site -
  adds nothing. "Analyse" is a dry run that checks everything, including every image, without
  writing. Images go back to their original path; a different file already there is never
  overwritten (the new one gets a checksum suffix), and files with a wrong checksum, that are not
  images or are too large are rejected. Everything read from the file is validated again: dates,
  times, links (http/https only), notice values, image paths (safe characters below `images/`).
- An upload larger than the server's `post_max_size` used to fail with a misleading "security
  token did not match" (PHP then drops the whole request, token included). The file chooser now
  refuses such a file up front and the server reports the real reason.
- Image paths are now restricted to tame file names (letters, digits and `_ .,()+@=-` and spaces);
  the event detail page escapes the image URL.
- Added the Export / Import screen (admin submenu, super users only). The export writes all
  categories, venues and events to one JSON file (`dinkycal-export`, format version 1); with
  "Include images" it is a ZIP archive holding `dinkycal.json` plus the images the events use
  under `media/<original path>`, each image once, with size and SHA-256 in the JSON. The result
  can be downloaded or saved in a server folder (default: a protected subfolder of Joomla's
  tmp folder, configurable in the component options) for archives too large for a browser
  transfer; saved files can be downloaded or deleted there. The iCagenda migration moved onto
  this screen as its own tab (the button in the event list is gone).
- Added a notice badge to events (schema 0.12.0, columns `notice` and `notice_text`): an
  event can be marked "Cancelled", "Sold out" or "Programme changed", optionally with a custom
  badge text (e.g. "Cancelled due to illness"). The event stays published and visible
  everywhere, marked by a coloured badge in the frontend list, the detail page, the module and
  the content plugin, and by a badge in the backend list. The module and the plugin now load
  the component's language file themselves, so the badge is translated on any page.
  (Intermediate versions 0.10.0/0.11.0 had a plain "cancelled" flag; 0.12.0 converts it.)
- The iCagenda migration takes over iCagenda's "event cancelled" switch and its custom label,
  which its owners use as a general status badge: the label text decides between Cancelled,
  Sold out and Programme changed (16/2/1 events in the real data); a label that says more than
  the standard text is kept as the custom badge text.
- The frontend event list groups events under a month heading (per menu item switchable via
  "Group by month", default on). A multi-day event is listed under the month it starts in.
  Event cards in the list, the module and the content plugin carry a `data-date` attribute
  (`YYYY-MM-DD`, the start date) for scripting.

## Development versions before 1.0.0

### 0.9.0

- Added a composite index `(published, date_to)` on `#__dinkycal_events`. The frontend
  list, the module and the shortcode filter on exactly these columns; on 518 events this
  turns a full table scan into a range scan over 36 rows. Applied automatically on update.
- Fixed the backend list search: `%` and `_` in a search term were interpreted as SQL
  wildcards and matched every row. They are now matched literally (spaces still act as
  wildcards between words).

### 0.8.0

- Added the iCagenda migration (`view=migration`): dry run and repeatable import of
  events, categories and places straight from the iCagenda tables. Progress is tracked in
  the new table `#__dinkycal_migration_map`. See `.doc/installation.md`.

### 0.7.0

- Added an optional `link` field (website/ticket link) to events.
