# Changelog

Versions follow the `com_dinkycal` manifest and its schema update scripts
(`extension/com_dinkycal/admin/sql/updates/mysql/`). Milestones M0–M9 (component
skeleton up to venues) are described in [.doc/entwicklungsplan.md](.doc/entwicklungsplan.md).

## Unreleased

- Added a "Cancelled" flag to events (schema 0.10.0/0.11.0, new columns `cancelled` and
  `cancelled_label`; the label is an optional free text that replaces the standard badge text,
  e.g. "Cancelled due to illness"). A cancelled
  event stays published and visible everywhere, marked with a "Cancelled" badge and a
  struck-through date in the frontend list, the detail page, the module and the content
  plugin, and with a badge in the backend list. The module and the plugin now load the
  component's language file themselves, so the badge is translated on any page.
- The iCagenda migration takes over iCagenda's "event cancelled" switch and its custom label
  text (19 events and 8 distinct label texts in the real data). Labels that do not mention a
  cancellation (e.g. "Ausverkauft") are reported under "Needs a look".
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
