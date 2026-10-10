# Changelog

Versions follow the `com_dinkycal` manifest and its schema update scripts
(`extension/com_dinkycal/admin/sql/updates/mysql/`). Milestones M0–M9 (component
skeleton up to venues) are described in [.doc/entwicklungsplan.md](.doc/entwicklungsplan.md).

## Unreleased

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

## 0.9.0

- Added a composite index `(published, date_to)` on `#__dinkycal_events`. The frontend
  list, the module and the shortcode filter on exactly these columns; on 518 events this
  turns a full table scan into a range scan over 36 rows. Applied automatically on update.
- Fixed the backend list search: `%` and `_` in a search term were interpreted as SQL
  wildcards and matched every row. They are now matched literally (spaces still act as
  wildcards between words).

## 0.8.0

- Added the iCagenda migration (`view=migration`): dry run and repeatable import of
  events, categories and places straight from the iCagenda tables. Progress is tracked in
  the new table `#__dinkycal_migration_map`. See `.doc/installation.md`.

## 0.7.0

- Added an optional `link` field (website/ticket link) to events.
