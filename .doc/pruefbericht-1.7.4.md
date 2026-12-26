# Prüfbericht DinkyCal J! 1.7.4 – Arbeitsliste

Stand: 2026-12-26, geprüft wurde Commit `8568c7f` (Code-Review durch Claude Opus 5.6, dazu Tests des Release-Pakets 1.7.4 in einer
Wegwerf-Installation: Joomla 6.1.0, PHP 8.3, MariaDB 10.11). Zeilennummern beziehen sich auf diesen Commit.

## Arbeitsweise

1. Ein Fund = ein Commit. Reihenfolge: 1, 2, 3, 4, 5, dann „Mittel“, dann „Niedrig“.
2. Den Fund zuerst selbst am Code nachvollziehen. Die Lösungsvorschläge sind **nicht erprobt**; bessere Lösungen sind willkommen.
3. Erst einen Test schreiben, der fehlschlägt, dann korrigieren. Wo HTTP nicht reicht (JavaScript), von Hand oder im Browser prüfen.
4. Vor dem Commit: `composer test`, `php build/check.php`, `composer test:integration` (braucht Docker).
5. Änderungen in `CHANGELOG.md` unter „Unreleased“ eintragen (Regeln: `CLAUDE.md`), Status hier abhaken.
6. Funde mit **Entscheidung nötig** nicht umsetzen, bevor der Nutzer entschieden hat.

**Nicht ändern:** Austauschformat (`export-format.md`), Bezeichner, eigene Tags statt `com_tags`, „Import ergänzt nur“, 404 bei falschem
Alias im Router, sowie alles unter „bewusst so gelassen“ in `entwicklungsplan.md`. Ausnahme: Fund 8 widerspricht der dortigen Aussage
zum JavaScript und ist trotzdem gültig.

Pfade: `ADMIN` = `extension/com_dinkycal/admin`, `SITE` = `extension/com_dinkycal/site`, `JS` = `extension/com_dinkycal/media/js`.

## Übersicht

| Status | Nr. | Schwere | Fund | Beleg |
|---|---|---|---|---|
| [x] | 1 | hoch | Termin verliert unveröffentlichten Ort beim Speichern | nachgestellt (Browser) |
| [x] | 2 | hoch | Letzter Tag lässt sich nicht entfernen | nachgestellt (Browser) |
| [x] | 3 | hoch | Frontend-Liste merkt sich Seite und Filter | nachgestellt |
| [x] | 4 | hoch | Recht „Status bearbeiten“ über das Formular umgehbar | nachgestellt |
| [x] | 5 | hoch | Tag-Links führen in die falsche Liste | nachgestellt |
| [x] | 6 | mittel | Adresssuche verstößt gegen Nominatim-Regeln (**Entscheidung nötig**) | gelesen |
| [x] | 7 | mittel | Karte lädt ohne Einwilligung (**Entscheidung nötig**) | gelesen |
| [x] | 8 | mittel | OSM-Ortsname wird im Backend als HTML ausgegeben | Leaflet-Verhalten nachgestellt |
| [x] | 9 | mittel | iCagenda-Migration scheitert nach dem Löschen | nachgestellt |
| [x] | 10 | mittel | Importierte Touren sind nicht erweiterbar | nachgestellt |
| [x] | 11 | mittel | Gelöschte Kategorie hinterlässt tote Verweise | nachgestellt |
| [x] | 12 | niedrig | Kategorie-Pflicht lückenhaft, Fehlerseite 500 | nachgestellt |
| [x] | 13 | niedrig | Zählung „shadowed“ immer 0 | gelesen |
| [x] | 14 | niedrig | Sortierung ohne eindeutiges letztes Kriterium | gelesen |
| [x] | 15 | niedrig | `core.edit.own` ohne Wirkung | gelesen |

## Hoch

### 1. Termin verliert unveröffentlichten Ort beim Speichern

- **Dateien:** `ADMIN/forms/event.xml` (`venue_id`, `category_id`), `ADMIN/src/Model/EditFormTrait.php`,
  `ADMIN/src/View/Event/HtmlView.php` (`getVenueAddresses()`)
- **Nachstellen:** Termin mit Ort anlegen, Ort auf „Unveröffentlicht“ setzen, Termin öffnen, nur den Titel ändern, speichern.
- **Ist:** `venue_id` ist `NULL`, `location` und `address` sind leer. Keine Warnung.
- **Soll:** Der Ort bleibt zugewiesen.
- **Ursache:** `sql_where="published = 1"` lässt den zugewiesenen Ort weg, das Feld fällt auf „kein Ort“ zurück. Die Kategorie hat denselben
  Filter (nicht einzeln nachgestellt).
- **Vorschlag:** In `EventModel::getForm()` die Bedingung per `setFieldAttribute()` um die ID des gespeicherten Termins erweitern
  (Ganzzahl erzwingen). Vorbild: `TagHelper::options($db, $alwaysInclude)`. `getVenueAddresses()` genauso erweitern, sonst fehlt die Karte.
- **Fertig, wenn:** Integrationstests für Ort und Kategorie die Zuweisung nach dem Speichern bestätigen und andere unveröffentlichte
  Orte weiterhin nicht angeboten werden.

### 2. Letzter Tag lässt sich nicht entfernen

- **Dateien:** `ADMIN/src/Field/TagsField.php`, `ADMIN/src/Model/EventModel.php` (Z. 79 und 88), `JS/event-form.js` (Z. 279)
- **Nachstellen:** Termin mit genau einem Tag öffnen, Tag entfernen, speichern.
- **Ist:** Meldung „gespeichert“, der Tag ist noch da. Von mehreren Tags einzelne zu entfernen klappt.
- **Soll:** Der Termin hat keinen Tag mehr.
- **Ursache:** Ein leeres `<select multiple>` wird nicht gesendet. `save()` deutet das fehlende Feld als „nicht ändern“.
- **Vorschlag:** Vor dem `<select>` ein verstecktes Feld gleichen Namens mit leerem Wert ausgeben; `TagHelper::resolve()` überspringt leere Werte.
- **Achtung:** `event-form.js` (Z. 279) nimmt als CSRF-Token das **erste** versteckte Feld, das nicht `task` heißt. Das neue Feld stünde davor
  und „Als Ort übernehmen“ würde brechen. Das Token deshalb zugleich über `Joomla.getOptions('csrf.token')` holen.
- **Fertig, wenn:** Ein Integrationstest das Leeren bestätigt und „Als Ort übernehmen“ im Browser weiter funktioniert.

### 3. Frontend-Liste merkt sich Seite und Filter

- **Dateien:** `SITE/src/Model/EventsModel.php` (`populateState()`, Z. 57–95), `SITE/src/View/Events/HtmlView.php` (`applyMenuLimit()`)
- **Nachstellen (in einer Sitzung, Menüpunkt ohne eigene Terminzahl je Seite):**
  1. `/termine?start=20` öffnen, dann `/termine` ohne Parameter: Es kommt wieder Seite 2. Ebenso im Archiv und bei `?q=…`.
  2. `/termine?filter[time_scope]=past`, dann `/termine`: Es kommen weiter vergangene Termine.
  3. `/termine?limit=0`: Alle Termine werden geladen.
  4. `/termine?filter[search][]=x`: PHP-Warnung „Array to string conversion“.
- **Soll:** Jede Adresse zeigt genau das, was in ihr steht. Kein Zustand aus der Sitzung.
- **Ursache:** `parent::populateState()` überschreibt die gesetzten Werte aus der Sitzung und nimmt `filter[…]` und `list[…]` an.
- **Vorschlag:** Den Aufruf entfernen, `list.ordering` und `list.direction` selbst setzen, `limit` auf 1–100 begrenzen und den Start auf
  ein Vielfaches davon abrunden.
- **Fertig, wenn:** Tests alle vier Fälle abdecken und Blättern samt Filter weiter funktioniert. Modul und Content-Plugin sind nicht
  betroffen (`ignore_request`), sollten aber kurz geprüft werden.

### 4. Recht „Status bearbeiten“ über das Formular umgehbar

- **Datei:** `ADMIN/src/Model/EditFormTrait.php` (gilt für Termin, Kategorie, Ort und Tag)
- **Nachstellen:** Nutzer mit `core.manage`, `core.create`, `core.edit`, aber ohne `core.edit.state`. Veröffentlichen in der Liste wird abgelehnt,
  im Formular den Status auf „Veröffentlicht“ stellen und speichern klappt.
- **Soll:** Ohne das Recht bleibt der Status unverändert, neue Einträge sind unveröffentlicht.
- **Vorschlag:** In `getForm()` ohne das Recht `published` auf `disabled="true"` und `filter="unset"` setzen, wie es der Joomla-Kern bei
  Beiträgen tut. Für neue Einträge den Wert ausdrücklich auf 0 setzen, denn bei Tags ist der Standard in der Datenbank 1.
- **Fertig, wenn:** Ein Test mit eingeschränktem Nutzer Bearbeiten und Neuanlage prüft; auch bei direkt gesendetem `jform[published]=1`.

### 5. Tag-Links führen in die falsche Liste

- **Dateien:** `SITE/src/Helper/RouteHelper.php` (`tag()`), `SITE/src/Model/EventsModel.php` (Z. 77–82)
- **Nachstellen:** Menüpunkte „Archiv“ (`time_scope=past`) und „Termine“ (`upcoming`) anlegen, Archiv zuerst. Auf `/termine` einen Tag anklicken.
- **Ist:** Der Link zeigt auf `/archiv?tag=…`, dort steht nichts. Steht „Termine“ zuerst, zeigen umgekehrt Archiv-Tags auf `/termine`.
  In einem Menüpunkt vom Typ „Tag“ wird `?tag=` ignoriert, weil `tag_id` des Menüpunkts Vorrang hat.
- **Soll:** Ein Tag-Link führt in eine Liste mit demselben Zeitraum.
- **Vorschlag:** Beim Bauen des Links eine passende `Itemid` wählen: der aktive Menüpunkt, wenn er eine allgemeine Terminliste ist, sonst die
  erste allgemeine Liste mit gleichem Zeitraum. Listen vom Typ „Kategorie“ und „Tag“ nicht als Ziel nehmen. Den Vorrang des festen
  Tags dann belassen.
- **Hinweis:** Termin-Links zeigen aus demselben Grund auf `/archiv/<id>-<alias>`. Sie funktionieren, die Adresse ist nur unschön.
- **Fertig, wenn:** Tests beide Menü-Reihenfolgen abdecken.

## Mittel

### 6. Adresssuche verstößt gegen Nominatim-Regeln – Entscheidung nötig

**Entschieden und umgesetzt (1.8.0):** Suche nur per Knopf im Backend, Position und Bild am Ort, die Website fragt nicht mehr an (`karte-1.8.0-plan.md`). Die Grenze „eine Anfrage pro Sekunde über alle Nutzer“ wird nur je Browser eingehalten.

- **Dateien:** `JS/address-map.js` (Suche beim Tippen, 500 ms Verzögerung), `JS/event-map.js` (Abfrage bei jedem Seitenaufruf)
- **Regeln:** <https://operations.osmfoundation.org/policies/nominatim/> – clientseitige Autovervollständigung ist verboten, höchstens eine
  Anfrage pro Sekunde über alle Nutzer der Website, Ergebnisse zwischenspeichern. Vor der Umsetzung den aktuellen Wortlaut lesen.
- **Vorschlag:** Im Backend per Knopf suchen; Koordinaten an Ort und Termin speichern; das Frontend fragt dann nicht mehr an.
- **Zu entscheiden:** Neue Spalten samt Update-Skript? Sollen Koordinaten ins Austauschformat (dann mit DinkyCal WP abstimmen)? Oder ein anderer Dienst?

### 7. Karte lädt ohne Einwilligung – Entscheidung nötig

**Entschieden und umgesetzt (1.8.0):** Statt der eingebetteten Karte ein gespeichertes Bild mit Link; keine Einwilligung nötig, weil beim Seitenaufruf nichts von Dritten geladen wird.

- **Dateien:** `SITE/tmpl/event/default_map.php`, `JS/event-map.js`, Sprachschlüssel `COM_DINKYCAL_MAP_PRIVACY_NOTICE`,
  `.doc/installation.md` („Datenschutz (Karte)“)
- **Ist:** cdnjs, OpenStreetMap und Nominatim erhalten beim Öffnen der Seite die IP-Adresse der Besucher. Der Hinweistext nennt cdnjs nicht.
- **Vorschlag:** Leaflet mit ausliefern und die Karte erst nach Klick auf „Karte laden“ holen. Keine Rechtsberatung.
- **Zu entscheiden:** Klick immer nötig oder als Option? Zusammen mit Fund 6 planen.

### 8. OSM-Ortsname wird im Backend als HTML ausgegeben

- **Datei:** `JS/address-map.js`, Z. 96: `marker.bindPopup(label)`
- **Ist:** Leaflet setzt Zeichenketten als HTML ein. `label` ist `display_name` aus frei bearbeitbaren OSM-Daten. Wirkt beim Klick auf die Markierung.
- **Vorschlag:** Ein Element mit `textContent = label` übergeben. Danach die Aussage in `entwicklungsplan.md` berichtigen.
- **Fertig, wenn:** Der Name `<img src=x onerror=alert(1)>` als Text erscheint.

### 9. iCagenda-Migration scheitert nach dem Löschen

- **Datei:** `ADMIN/src/Migration/IcagendaImporter.php` (`remember()`, Z. 123)
- **Nachstellen:** Migration laufen lassen, einen übernommenen Termin endgültig löschen, erneut laufen lassen.
- **Ist:** Der Trockenlauf kündigt eine Neuanlage an, der echte Lauf meldet „Duplicate entry“. Bei gelöschter Kategorie scheitern alle neuen
  Termine dieser Kategorie. Orte nutzen denselben Weg (nicht nachgestellt).
- **Ursache:** Der alte Eintrag in `#__dinkycal_migration_map` bleibt, `remember()` fügt nur ein.
- **Vorschlag:** `INSERT … ON DUPLICATE KEY UPDATE target_id`.
- **Fertig, wenn:** Trockenlauf und echter Lauf dieselben Zahlen melden.

### 10. Importierte Touren sind nicht erweiterbar

- **Dateien:** `ADMIN/src/Helper/TourHelper.php` (`KEY_PATTERN`), `ADMIN/src/Model/EventModel.php` (`tourExists()`, `batchTour()`)
- **Nachstellen:** Zwei Termine mit Tour-Schlüssel `AbC123` importieren, einen dritten per Stapel oder Formular dieser Tour zuordnen.
- **Ist:** Erfolgsmeldung, aber keine Zuordnung.
- **Soll:** Jeder Schlüssel nach `export-format.md` (1–32 Zeichen `A-Z a-z 0-9`) ist nutzbar.
- **Vorschlag:** `KEY_PATTERN` auf `/^[A-Za-z0-9]{1,32}$/D` erweitern.
- **Achtung:** `group` passt dann auch auf das Muster. In `batchTour()` muss `group` vor dem Schlüssel geprüft werden, `ungroup` wird es schon.
- **Fertig, wenn:** Tests Zuordnen, „Tour bilden“ und „Tour lösen“ abdecken.

### 11. Gelöschte Kategorie hinterlässt tote Verweise

- **Datei:** `ADMIN/src/Model/CategoryModel.php` (kein eigenes `delete()`)
- **Ist:** Termine behalten eine `category_id`, die es nicht mehr gibt. Im Test 119 Termine, ohne Hinweis.
- **Vorschlag:** Nach dem Löschen `category_id` nur für wirklich gelöschte Kategorien auf `NULL` setzen und die Zahl melden, Vorbild
  `VenueModel::delete()`. Die Rückfrage vor dem Löschen darauf hinweisen lassen.
- **Hinweis:** Veröffentlichte Termine stehen dann ohne Kategorie da, siehe Fund 12.

## Niedrig

### 12. Kategorie-Pflicht lückenhaft, Fehlerseite 500

- **Datei:** `ADMIN/src/Model/EventModel.php`, Z. 62
- **Ist:** Veröffentlichen aus der Liste prüft die Kategorie nicht. Greift die Prüfung in `save()` auf dem Server, wird die Exception nicht
  abgefangen: Fehlerseite 500, Eingaben weg. Im Browser verhindert das normalerweise die Prüfung im Formular.
- **Vorschlag:** In `save()` `setError()` und `return false`; `publish()` überschreiben und Termine ohne Kategorie mit Meldung auslassen.

### 13. Zählung „shadowed“ immer 0

- **Datei:** `ADMIN/src/Migration/IcagendaRedirects.php`, Z. 188
- **Ist:** `$aliases` wird nie gesetzt, `eventAliases()` (Z. 339) nie aufgerufen.
- **Vorschlag:** In `plan()` vor der Schleife `$aliases = $this->eventAliases();`.

### 14. Sortierung ohne eindeutiges letztes Kriterium

- **Datei:** `SITE/src/Model/EventsModel.php`, Z. 200
- **Ist:** Bei gleichem Datum und gleicher Uhrzeit ist die Reihenfolge offen. Beim Blättern können Termine doppelt auftauchen oder fehlen.
- **Vorschlag:** `a.id` als letztes Kriterium anhängen, wie in `IcalExporter`.

### 15. `core.edit.own` ohne Wirkung

- **Dateien:** `ADMIN/access.xml`, Listen- und Formularansichten
- **Ist:** Das Recht „Eigene bearbeiten“ ist einstellbar, wird aber nirgends ausgewertet.
- **Vorschlag:** Aus `access.xml` entfernen oder in `allowEdit()` und den Listen umsetzen. Entfernen ist der kleinere Eingriff.
