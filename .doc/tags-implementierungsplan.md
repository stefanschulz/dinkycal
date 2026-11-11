# DinkyCal J! – Plan: Tags

Stand: 2026-11-11 (Entscheidungen getroffen, Umsetzung offen). Grundlage: das gemeinsame Austauschformat `dinkycal-export` 0.11.0 aus
`P:\dev\dinkycal-wp\.doc\AUSTAUSCHFORMAT.md` sowie der Joomla-Stand 1.6.1.

## Ziel

Termine in DinkyCal J! sollen Tags zugewiesen bekommen, im Frontend und in Joomla Smart Search
auffindbar sein und im gemeinsamen JSON-/ZIP-Austauschformat übertragbar sein. Es wird ein
DinkyCal-eigener Tag-Bestand verwendet. Tags gehören ausschließlich zu DinkyCal-Terminen und werden
nicht mit Joomla-Artikeln oder anderen Erweiterungen geteilt.

Das Austauschformat bleibt bei `format_version: 1`: `tags[]` und `events[].tag_ids` sind additive,
optionale Angaben. Alte Exporte ohne diese Angaben bleiben gültig; ältere Importer ignorieren die
neuen Angaben. Maßgeblich für die Formatregeln ist die WP-Spezifikation.

## Ist-Zustand in Joomla

- Termine liegen in `#__dinkycal_events`; es gibt kein Tag-Feld und keine Tags-Zuordnung.
- Exporter/Importer übertragen Kategorien, Orte, Termine und Bilder. Kategorien haben eine eigene
  DinkyCal-Tabelle; sie sind nicht Joomlas Tags.
- `com_tags` ist nicht in DinkyCal integriert. Der Entwicklungsplan führt die Integration bislang
  als nicht umgesetzt.
- Der Joomla-Importer ergänzt Daten, überschreibt bestehende Termine aber nicht. Sein Duplikatsschlüssel
  ist Titel, Datumsbereich, Beginn und Ort.

## Befund aus DinkyCal WP

- WP registriert `dinkycal_tag` als **eigene nicht-hierarchische Taxonomie** ausschließlich für den
  Post Type `dinkycal_event`. Es ist nicht die WordPress-Standardtaxonomie `post_tag`.
- DinkyCal WP benutzt WordPress' Taxonomie-Infrastruktur und den üblichen „Tags“-Eingabebereich,
  eigene CRUD-/Zuweisungsrechte und eine eigene Tag-Verwaltung. Die Tags vermischen sich daher nicht
  mit Tags anderer WordPress-Inhaltstypen.
- Diese Tags sind echte Produktfunktion: Mehrfachzuordnung, Filter in Listen/Shortcodes, Badges in
  Listen und Detailseiten sowie ein konfigurierbarer Club-Tag. Club-Markierung ist dort selbst ein Tag,
  kein getrenntes Event-Feld.
- Im Export gibt WP `tags[]` und je Event `tag_ids` aus. Importiert wird in den eigenen Taxonomie-
  Namensraum; Alias/Slug entscheidet über Wiederverwendung. Kompatibilitätsimport kann `ext.club_event`
  oder eine konfigurierte Kategorie auf den Club-Tag abbilden.
- Der aktuelle WP-Exporter liest die Tag-Taxonomie mit `hide_empty: false` und gibt daher auch
  unbenutzte Tags in `tags[]` aus. Die Austauschformatspezifikation legt diesen Randfall bislang
  nicht ausdrücklich fest.
- Der WP-Dokumentvorschlag `com_tags` für Joomla ist eine Empfehlung zur Nutzung der Joomla-Plattform,
  kein Beleg dafür, dass die WP-Tags ebenfalls global geteilt wären.

Joomlas `com_tags` wäre zwar die native Integrationsoption, aber kein identisches Datenmodell:
Joomla-Tags gehören zu einem gemeinsamen Bestand und können von mehreren Erweiterungen verwendet
werden; die WP-Tags sind für DinkyCal reserviert. Alias-Wiederverwendung in Joomla könnte einen
bereits für andere Inhalte verwendeten Tag mit DinkyCal verbinden.

## Architekturentscheidung

**Entscheidung (Nutzer, 2026-10-14):** DinkyCal bekommt eigene Tags. Eine gemeinsame Nutzung mit Joomla-
Artikeln oder anderen Erweiterungen ist nicht gewünscht, weil dies Begriffe und Inhalte vermischen könnte.
`com_tags` und `#__contentitem_tag_map` werden daher nicht verwendet.

Die Komponente verwaltet die Tag- und Zuordnungstabellen selbst. Das entspricht dem WP-Namensraum und
hält Alias, Rechte, Pflege und Filter innerhalb DinkyCal. Im Gegenzug implementiert DinkyCal Verwaltung,
Formularauswahl, Frontend-Badges und -Filter, Routen sowie die Finder-Anbindung selbst.

## Gewünschtes Verhalten

### Backend und Tag-Verwaltung

1. Ein Termin erhält eine Mehrfach-Tag-Auswahl im bestehenden Terminformular.
2. Speicherung und Verwaltung verwenden DinkyCal-eigene Tag- und Zuordnungstabellen.
3. Tag-Zuordnungen werden beim Speichern ersetzt, beim Löschen des Termins entfernt und beim Kopieren
   eines Termins entsprechend den vorhandenen Kopierregeln behandelt.
4. Berechtigungen folgen dem gewählten Namensraum. Importberechtigungen bleiben an die vorhandene
   Export-/Import-ACL gebunden.

### Frontend und Smart Search

- Termin-Detailseiten zeigen die zugeordneten Tags als Links.
- WP hat echte Tag-Filter in Listen/Shortcodes und Tag-Badges. Joomla bildet diese Funktionen im
  DinkyCal-eigenen Namensraum nach; globale Joomla-Tag-Seiten werden nicht verwendet.
- DinkyCal stellt eigene Tag-Filter für die Terminliste und Shortcodes bereit. Tag-Links zeigen auf
  die entsprechende gefilterte DinkyCal-Terminliste.
- Das Finder-Plugin indexiert Tags als Beziehungen/Metadaten soweit die Joomla-Finder-API dies für
  eigene Inhaltstypen vorsieht. Bestehende Kategorie-Facetten bleiben davon unberührt.
- Tag-Filter in Terminliste und Shortcode sollen als Funktionsparität zu WP Teil des ersten
  Umsetzungsumfangs sein; konkrete Filterparameter und Darstellung kommen in die technische Spezifikation.

### Exportformat

- `tags` wird nur dann ausgegeben, wenn es mindestens einen Tag gibt (auch unbenutzte); jede Zeile enthält
  `id`, `title`, `alias` und optional `description`. Die IDs gelten nur innerhalb des Exports.
- Jedes Event erhält `tag_ids`, eine Liste der Export-IDs seiner Tags. Ohne Zuordnung ist die Liste
  leer oder das Feld kann fehlen.
- WP exportiert alle DinkyCal-Tags einschließlich unbenutzter Tags. Joomla sollte das zunächst
  genauso halten, damit ein Backup/Umzug den vollständigen DinkyCal-Tag-Bestand erhält. Die gemeinsame
  Spezifikation sollte dieses Verhalten ausdrücklich festschreiben.
- Die WP-Tags sind nicht hierarchisch; auch DinkyCal J! verwendet flache Tags. Das Format überträgt
  keine Hierarchie.

### Importformat

- `tags` und `tag_ids` fehlen dürfen und werden als keine Tags behandelt. Unbekannte `tag_ids` werden
  übersprungen und im Importbericht als Warnung ausgewiesen.
- Tags werden nach normalisiertem Alias gesucht. Fehlt ein brauchbarer Alias, wird der Titel
  URL-normalisiert und als Fallback verwendet. Vorhandene DinkyCal-Tags werden wiederverwendet; neue
  Einträge werden über die DinkyCal-Tabellen und Validierungsregeln angelegt.
- Tags eines neu importierten Events werden zusätzlich zu Kategorie und Veranstaltungsort zugeordnet.
- Ein bereits vorhandenes Event bleibt gemäß Austauschvertrag unverändert, auch wenn die Importdatei
  andere oder zusätzliche Tags enthält. Im Trockenlauf wird derselbe Ausgang mit Zählern/Warnungen
  sichtbar gemacht; es gibt keine stillschweigende Aktualisierung bestehender Zuordnungen.
- Bestehende IDs aus anderen Websites werden niemals als lokale IDs interpretiert.

## Umsetzungsschritte

### 1. DinkyCal-Tag-Datenmodell festlegen

- Modellieren: `#__dinkycal_tags` (Titel, Alias, Beschreibung, Status und Audit-Felder analog zu
  anderen DinkyCal-Entitäten) sowie `#__dinkycal_event_tag_map` (Event-ID, Tag-ID, eindeutige Relation).
- Löschregeln, Indizes, Transaktionen und Fremdschlüssel-Verhalten an die bestehenden Tabellen anpassen.
- Alias-Eindeutigkeit gilt nur innerhalb DinkyCal. Import und UI lesen oder verändern keine Joomla-Tags.

### 2. Terminmodell und Formular

- Neue Tag- und Zuordnungstabellen über Installations-SQL und versionierte Update-Skripte ergänzen;
  bestehende Events starten ohne Tags.
- Tag-Feld im Event-Formular ergänzen und die Werte in `EventModel`/Tag-Helper beim Speichern
  synchronisieren.
- Neu anlegen, Bearbeiten, Papierkorb, endgültiges Löschen, „Als Kopie speichern“, „Als Tour-Kopie
  speichern“ und Batch-Aktionen auf konsistente Tag-Zuordnungen prüfen.
- Berechtigungen, CSRF und Validierung wie bei den bestehenden Joomla-Formularen erhalten.

### 3. Frontend und Finder

- Tags in Event-Modell/-View laden und auf die DinkyCal-Tag-Filteransicht verlinken.
- `plg_finder_dinkycal` um Tag-Beziehungen ergänzen, ohne bestehende Indexeinträge oder Kategorie-
  Facetten zu verändern. Reindexierungsbedarf nach Tag-Änderungen dokumentieren.
- DinkyCal-Tag-Filter mit veröffentlichten und unveröffentlichten Terminen prüfen: öffentlich
  erscheinen dürfen nur veröffentlichte Termine.

### 4. Export

- `Exporter::buildData()` um Tags und Event-Tag-IDs erweitern; Export-IDs stabil innerhalb eines
  Dokuments vergeben und Relationen unabhängig von Joomla-IDs serialisieren.
- **Alle** DinkyCal-Tags exportieren, auch unbenutzte (Entscheidung 5, WP-Parität, vollständiger Bestand beim Umzug); Ausgabe deterministisch nach Alias sortieren.
- Transferbericht und Dokumentation um Tag-Zahlen ergänzen.

### 5. Import und Trockenlauf

- Importer liest optional `tags` und `tag_ids`, normalisiert Alias/Titel und ordnet Quell-IDs auf
  lokale DinkyCal-Tag-IDs ab.
- Erzeugung/Wiederverwendung erfolgt ausschließlich in DinkyCal-Tabellen und folgt DinkyCal-ACL,
  Validierung und Alias-Regeln.
- Zuordnungen für neu angelegte Termine in derselben konsistenten Speicherfolge schreiben; Fehler
  einer einzelnen Tag-Zuordnung sollen im Bericht sichtbar sein und den restlichen Import nicht
  abbrechen.
- Importbericht um `tags_created`, `tags_reused`, `event_tags_added`, `unknown_tag_refs` und
  gegebenenfalls Fehler ergänzen. Trockenlauf darf keine Tags, Zuordnungen oder Assets schreiben.
- Duplikate nicht nachträglich taggen; das wäre eine Änderung vorhandener Termine und widerspräche
  ausdrücklich dem aktuellen Austauschvertrag.

### 6. Paket, Sprache und Doku

- Deutsche und englische Feld-, Spalten-, Warnungs- und Berichtstexte ergänzen.
- `dinkycal.xml` um Installations-, Update- und Deinstallations-SQL ergänzen.
- Deinstallation entfernt DinkyCal-eigene Tag-Daten zusammen mit den übrigen Komponentendaten; sie
  greift nicht in `#__tags` ein.
- `.doc/installation.md`, `.doc/export-format.md` und `.doc/entwicklungsplan.md` aktualisieren.
- Das Tag-Kapitel der WP-Spezifikation mit der Joomla-Implementierung abgleichen; gemeinsame Regeln
  bleiben format_version 1 und Alias-/Titel-Zuordnung.

## Abnahmekriterien

1. Ein Redakteur kann einen oder mehrere ausschließlich DinkyCal-eigene Tags dem Termin zuweisen und
   wieder entfernen.
2. Kopieren, Tour-Kopieren, Bearbeiten, Löschen und Papierkorb erzeugen keine verwaisten oder
   unerwartet übertragenen Tag-Zuordnungen.
3. Tag-Badges/Links und Tag-Filter zeigen nur veröffentlichte, öffentliche Termine; der Finder findet
   tag-bezogene Termine.
4. Ein Export mit Tags enthält `tags[]` und passende `tag_ids`; ein Export ohne Tags bleibt
   format_version 1 und ist weiterhin gültiges JSON/ZIP.
5. WP-Exportdateien mit Tags lassen sich trocken analysieren und importieren; Alias-Matches verwenden
   lokale Tag-IDs statt IDs aus der Datei.
6. Unbekannte Tag-IDs werden gemeldet, nicht als Fehler für den gesamten Import behandelt.
7. Wiederholter Import erzeugt keine doppelten Tags, Termine oder Zuordnungen. Schon vorhandene
   Termine werden nicht umgetaggt.
8. Alter Export ohne Tags funktioniert unverändert; zusätzliche Tag-Angaben sind für ältere Joomla-
   Importer weiterhin ignorierbar.

## Entscheidungen (Nutzer, 2026-11-11)

Alle Vorschläge wurden angenommen.

1. **Datenmodell:** `#__dinkycal_tags` mit Titel, Alias (eindeutig innerhalb von DinkyCal), Beschreibung, Status
   (veröffentlicht, unveröffentlicht, Papierkorb) sowie Erstell-/Änderungsdaten wie bei Kategorien und Orten; keine
   Sortierreihenfolge (alphabetisch). Zuordnung in `#__dinkycal_event_tag_map`. Eigene Rubrik „Tags“ im Backend-Menü mit den
   üblichen Komponentenrechten. Ein unveröffentlichter Tag bleibt dem Termin zugeordnet, erscheint aber im Frontend weder als
   Badge noch als Filter. Die Beschreibung dient später als Einleitung der Tag-Liste.
2. **Löschen:** erlaubt, auch wenn der Tag benutzt wird; die Zuordnungen verschwinden, die Termine bleiben. Vor dem
   endgültigen Löschen warnt die Seite mit der Zahl der betroffenen Termine (wie beim Zusammenführen von Orten). Beim Löschen
   eines Termins verschwinden dessen Zuordnungen.
3. **Stapel und Kopien:** Stapelaktionen „Tags hinzufügen“ und „Tags entfernen“ (Mehrfachauswahl), kein „Tags ersetzen“.
   „Als Kopie speichern“ und „Als Tour-Kopie speichern“ übernehmen die Tags des Originals; die Kopie bleibt unveröffentlicht.
4. **Frontend:** Tags als kleine Badges in der Liste (neben dem Hinweis-Badge) und als Links auf der Detailseite, gesteuert durch
   die bestehenden Anzeige-Optionen. Filter über `?tag=<alias>` in jeder Terminliste; neuer Menüpunkt-Typ „Terminliste nach Tag“
   (analog zu „nach Kategorie“); Shortcode `{dinkycal tag=alias}` (Alias statt ID, damit portabel); optionaler Tag-Filter im Modul.
   Ist der Tag nicht veröffentlicht oder gibt es keine passenden Termine, zeigt die Liste die normale Leer-Meldung. Schöne
   URLs wie `/kalender/tag/<alias>` sind nicht Teil des ersten Umfangs und können später über den Router folgen.
5. **Export:** alle Tags, auch unbenutzte. Der Status geht dabei verloren, weil das Format keinen kennt.
6. **Import:** importierte Tags sind veröffentlicht; gleicher Alias bei anderem Titel verwendet den vorhandenen Tag unverändert;
   fehlt der Alias, wird er aus dem Titel erzeugt; vorhandene Termine werden nicht nachträglich getaggt.
7. **iCagenda-Migration:** unverändert.
8. **Smart Search:** Tag-Titel als eigene Taxonomie „Tag“ (Facette) und im Volltext; nach Tag-Änderungen neu indizieren
   (Doku wie bei Kategorie und Tour).
9. **Version:** Release 1.7.0 mit Update-Skript für die zwei neuen Tabellen; bestehende Termine starten ohne Tags. Die
   Deinstallation entfernt nur DinkyCal-Daten, nicht Joomlas `#__tags`.
10. **Terminformular:** Mehrfachauswahl mit Suche (wie die Ortsauswahl), die neue Tags direkt beim Tippen anlegt (veröffentlicht,
    nur mit dem Recht, Tags anzulegen); wer es nicht darf, wählt nur vorhandene Tags.

## Risiken und Grenzen

- Tag-Ansichten, Filter und Verwaltung sind eigener Implementierungsumfang; sie entstehen nicht
  automatisch über Joomlas Tag-System und müssen gegenüber WP-Funktionsumfang eingeplant werden.
- Das Format überträgt weder Tag-Hierarchie noch Tag-Veröffentlichungsstatus. Diese bleiben lokale
  DinkyCal-Einstellungen.
- Tag-Zuordnungen eines vorhandenen Termins werden absichtlich nicht ergänzt. Wer einen bestehenden
  Termin aktualisieren oder seine Tags angleichen will, muss ihn im Backend bearbeiten.

