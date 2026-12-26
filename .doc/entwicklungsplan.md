# DinkyCal J! – Entwicklungsplan

Stand: 2026-10-11
Status: Version 1.0.0 umgesetzt (Meilensteine M0–M9 und die Ausbauten unten); noch nicht live

## Ausgangslage

DinkyCal ist eine neue Joomla-Komponente zur Verwaltung und Anzeige von Terminen/Events,
als schlanker Ersatz für iCagenda. Im Gegensatz zu iCagenda: **keine Buchungsfunktion**,
**keine Frontend-Zugriffsrechte** (Frontend ist rein lesend, Backend nutzt normale
Joomla-ACL für Erstellen/Bearbeiten/Veröffentlichen/Löschen).

## Getroffene Grundsatzentscheidungen

| Thema | Entscheidung |
|---|---|
| Ziel-Joomla-Version | Nur Joomla 6.x |
| Kategorien | Eigene, einfache Kategorietabelle (keine Wiederverwendung von `#__categories`) |
| Karten-/Standortanzeige | OpenStreetMap / Leaflet (kein API-Key nötig) |
| Wiederkehrende Termine | Vorerst **nicht** im Funktionsumfang (mögliche spätere Erweiterung) |
| Frontend-Buchungen/Rechte | Explizit **nicht** vorgesehen – Frontend ist reine Anzeige |
| Veranstaltungsorte (Venues) | Erst im Ausbau (siehe M9), nicht in der ersten Version |

## Architektur-Grundsatz

- `com_dinkycal` – Komponente: Backend-Verwaltung + Frontend-Anzeige
- `mod_dinkycal` – Modul für Terminlisten in Modulpositionen (ähnlich Custom Weblinks)
- `plg_content_dinkycal` – Content-Plugin, parst `{dinkycal ...}`-Tags in Artikeln/Beiträgen
- Joomla 6 MVC mit Namespaces, Service Provider, Bootstrap-5-Admin-UI
- Datenbankschema über Joomla-Install-/Update-SQL-Skripte versioniert
- Dieses Repository ist eine vollständige Joomla-Installation; über `.gitignore` sind
  nur die DinkyCal-eigenen Erweiterungsverzeichnisse versioniert (Joomla-Core ist
  ausgeschlossen)

## Meilensteine

Jeder Meilenstein ist einzeln installier- und testbar und baut auf dem vorherigen auf.

### M0 – Grundgerüst der Komponente
**Umfang:** Manifest (`dinkycal.xml`), Verzeichnisstruktur, Service Provider, leere
Admin-Liste ("Termine"), Installation/Deinstallation, Sprachdateien-Grundgerüst
(de-DE, en-GB).
**Abnahme:** Komponente lässt sich als ZIP installieren, erscheint im Backend-Menü,
zeigt eine leere Terminliste ohne Fehler.

### M1 – Kategorien-Verwaltung (Backend)
**Umfang:** Eigene Tabelle `#__dinkycal_categories` (Titel, Alias, Beschreibung, Status,
Reihenfolge). Backend-Liste + Formular (Anlegen/Bearbeiten/Löschen/Papierkorb,
Batch-Status).
**Abnahme:** Kategorien lassen sich im Backend vollständig verwalten.

### M2 – Termine: Datenmodell + Backend-CRUD
**Umfang:** Tabelle `#__dinkycal_events` mit: Titel, Alias, Kategorie (FK), Datum
von/bis, Uhrzeit von/bis (optional), Beschreibung (Editor), Beitragsbild
(Joomla Media Field), Ort (Textfeld), Adresse/Koordinaten für Karte, Status
(veröffentlicht/unveröffentlicht/Papierkorb), Erstellungs-/Änderungsdaten.
Backend-Formular inkl. Validierung (Enddatum ≥ Startdatum etc.).
**Abnahme:** Termin mit allen Feldern anlegen, bearbeiten, Bild zuweisen,
veröffentlichen, löschen – alles fehlerfrei im Backend.

### M3 – Backend-Liste: Filter, Sortierung, Batch
**Umfang:** Terminliste mit Filter nach Kategorie/Status/Zeitraum, Sortierung nach
Datum/Titel, Batch-Verarbeitung (Kategorie ändern, in Papierkorb verschieben).
**Abnahme:** Alle Filter- und Sortieroptionen funktionieren korrekt gegen Testdaten.

### M4 – Frontend: Terminliste
**Umfang:** `view=events` – chronologische Liste kommender (optional auch
vergangener) Termine, Filter nach Kategorie über URL/Menüpunkt-Parameter,
Pagination, Menüpunkt-Typen ("Terminliste", "Terminliste nach Kategorie").
**Abnahme:** Menüpunkt anlegen → Frontend zeigt korrekt sortierte, gefilterte Liste.

### M5 – Frontend: Detailansicht + Karte
**Umfang:** `view=event` – Einzelansicht mit Bild, Beschreibung, Datum/Zeit, Ort,
eingebetteter Leaflet/OSM-Karte (nur wenn Adresse/Koordinaten gepflegt sind),
Fallback ohne Karte.
**Abnahme:** Klick auf Termin aus der Liste → Detailseite lädt korrekt inkl. Karte;
Termin ohne Adresse zeigt Seite ohne Kartenfehler.

### M6 – Modul `mod_dinkycal`
**Umfang:** Konfigurierbares Modul (Anzahl Termine, Kategorie-Filter, Zeitraum,
Layout-Optionen ähnlich Custom Weblinks), Verlinkung zur Detailseite.
**Abnahme:** Modul in beliebiger Position aktivierbar, zeigt korrekt
gefilterte/konfigurierte Terminliste.

### M7 – Content-Plugin / Shortcode
**Umfang:** `plg_content_dinkycal` parst Tags wie `{dinkycal id=12}` (einzelner
Termin) und `{dinkycal category=5 limit=3}` (Mini-Liste) in Artikeltexten/Custom
Fields.
**Abnahme:** Tag in einem Testartikel wird beim Aufruf durch die entsprechende
Termin-Ausgabe ersetzt.

### M8 – Feinschliff & Release-Reife
**Umfang:** Vollständige Sprachdateien, responsives Styling, DSGVO-Hinweis zu
OSM-Tile-Einbindung (externe Requests), Datumsformat-/Zeitzonen-Einstellungen,
Update-Server-Stub für spätere Versionen, Installations-Doku.
**Abnahme:** Frisch installierte Komponente funktioniert vollständig auf
Test-Joomla-6-Instanz, keine Konsolen-/PHP-Fehler.

### M9 – Ausbau: Veranstaltungsorte (später)
**Umfang:** Eigene Entity "Venues" (Name, Adresse, Karte, Beschreibung), Termine
können optional einen Venue statt Freitext-Ort wählen; wiederverwendbar über
mehrere Termine.
**Abnahme:** Venue anlegen, einem Termin zuweisen, Detailseite/Modul zeigen
Venue-Daten korrekt an.

## Empfehlung zur Reihenfolge

Nach M2 (Backend-CRUD) einen ersten stabilen Zwischenstand committen, damit die
Datenbasis für Frontend/Modul/Plugin feststeht, bevor mehrere Ausgabewege
gleichzeitig entwickelt werden.

## Optimierungen und mögliche Ausbauten (aus dem Code-Review vom September 2026)

Das Review fand eine saubere Codebasis (keine SQL-Injection, durchgängiges Escaping und CSRF-Prüfung,
kein N+1-Problem); umgesetzt sind der Composite-Index, das LIKE-Escaping, das gemeinsame
`EditFormTrait`, die Monatsgruppierung, das Hinweis-Badge und das Suchformular (siehe `CHANGELOG.md`).
Was bewusst offen blieb:

- **Venue-Adressliste im Termin-Formular** (`Event\HtmlView::getVenueAddresses()`): lädt alle
  veröffentlichten Adressen in einen `<script>`-Block, ohne Obergrenze. Bei 268 Orten unkritisch (wenige
  KB); erst bei Tausenden Orten lohnt ein Nachladen per AJAX (`venue.getAddress&id=`).
- **Content-Plugin, mehrere Tags je Artikel**: jeder `{dinkycal …}`-Tag erzeugt ein eigenes Modell und
  eine eigene Abfrage. Bei wenigen Tags je Seite irrelevant; bei vielen wäre ein Sammeln über
  `WHERE id IN (…)` sinnvoll.
- **Textfilter-Rechte der Beschreibungsfelder**: reine Konfigurationsfrage (Joomla-Standard, Filterung beim
  Speichern über `ComponentHelper::filterText`). Als Prüfpunkt in `.doc/installation.md` („Nach der
  Installation → Textfilter prüfen“) aufgenommen.
- **Nachrüstbar, falls gebraucht** (nicht angefragt): Backend-Filter nach Hinweis-Badge; abgesagte Termine
  optional aus Listen/Modul ausblenden (Opt-in); zweiter Index `(published, date_from)` nur, wenn `EXPLAIN`
  ihn für das Modul-Zeitraumfeld (`days_ahead`) rechtfertigt.

- **Bedienung im Backend (Touren, Orte, Terminliste):** umgesetzt in 1.4.0 (Tour einer bestehenden Tour zuordnen, durchsuchbare
  Ortsauswahl, Ortsfilter und Stapel „Ort setzen“) und 1.5.0 (Dubletten finden und zusammenführen); offen bleiben das Ortsfeld
  mit Vorschlägen und die Tour-Vorschläge, siehe [ux-verbesserungen-plan.md](ux-verbesserungen-plan.md) (Abschnitt „Umsetzungsstand“).

- **Tags für Termine:** umgesetzt in 1.7.0 (eigene Tabellen, Verwaltung, Terminformular, Stapel, Frontend-Filter, Smart Search,
  Export/Import); Plan und Entscheidungen: [tags-implementierungsplan.md](tags-implementierungsplan.md), Bedienung:
  [installation.md](installation.md) („Tags“).

Im Review geprüft und **bewusst so gelassen** (nicht erneut als Mangel melden): die `getStoreId()`-Overrides
der `ListModel`-Klassen, die durchgängige `bind`/`ParameterType`-Nutzung, die Basisklassen `AbstractSimpleTable`/
`AbstractListView`/`AbstractItemFormView`/`ListFilterTrait` (nicht weiter eindampfen), die an zwei Stellen
dokumentierte Venue-Fallback-Logik (das Finder-Plugin kann die Modelle nicht wiederverwenden), die
`a.*`-Selects in den Modellen und das Frontend-JS (keine unsicheren DOM-Schreibzugriffe – eine Ausnahme im Karten-Popup des Backends fand die Prüfung von 1.7.4, behoben –, CSRF bei AJAX,
sinnvolle Trennung von `event-map.js`/`address-map.js`).

## Offene Punkte für spätere Entscheidung

- ~~Genaues Tag-/Parameter-Format für den Shortcode (M7)~~ – entschieden in M7:
  `{dinkycal id=..}` / `{dinkycal category=.. limit=.. scope=..}`.
- ~~Umfang der Frontend-Liste: nur zukünftige Termine oder auch vergangene
  anzeigbar~~ – entschieden: konfigurierbares Termin-Archiv (Menüpunkt/Modul/
  Shortcode/globale Option), siehe `.doc/installation.md`.
- ~~Ob Smart-Search-Integration gewünscht ist~~ – entschieden: `plg_finder_dinkycal`
  indexiert Termine (Typ "DinkyCal Event", Kategorie als Facette), siehe
  `.doc/installation.md`. Tags-Integration (com_tags) weiterhin nicht umgesetzt,
  da bisher nicht angefragt.
- ~~Wie sich eine "Tour" (derselbe Termin an mehreren, nicht wiederkehrenden
  Terminen) abbilden lässt~~ – bewusst kein neues Datenmodell (eigene
  Datums-Tabelle je Termin): hätte Anstehend/Vergangen-Filterung,
  Finder-Indexierung, Modul und Shortcode grundlegend verändert, im selben
  Widerspruch zum bereits getroffenen Verzicht auf wiederkehrende Termine.
  Stattdessen "Als Kopie speichern" (Joomlas Standard-`save2copy`-Task) im
  Termin-/Kategorie-/Venue-Formular ergänzt – jeder Termin bleibt ein
  eigenständiger Datensatz. Die leichtgewichtige Tour-Gruppierung ist
  inzwischen umgesetzt (Schema 0.13.0): ein gemeinsamer Schlüssel `tour` je Termin (kein Tour-Datensatz),
  gesetzt durch „Als Tour-Kopie speichern“ (daneben bleibt „Als Kopie speichern“ ein unabhängiger Termin), den Stapel „Tour“ und die iCagenda-Migration; Venue, Ort und
  Beschreibung bleiben je Termin eigenständig. Im Frontend zeigt die Terminseite „Weitere Termine dieser
  Tour“. Siehe `.doc/installation.md`.
- ~~Wie Daten aus iCagenda übernommen werden~~ – iCagenda hat keinen Export, daher liest
  eine Migrations-Registerkarte (unter Export/Import, Trockenlauf + Import, wiederholbar über
  `#__dinkycal_migration_map`) dessen Tabellen direkt aus derselben Datenbank. Regeln und
  Entscheidungen siehe `.doc/installation.md`; entwickelt gegen die Echtdaten der
  empulsiv-Testinstanz (404 Termine → 527 DinkyCal-Termine). Dafür kam das Termin-Feld
  `link` (Website/Ticket-Link) hinzu. Der allgemeine Export und Import (JSON, optional ZIP mit Bildern,
  auf Wunsch über einen Server-Ordner) steht unter Export/Import, dazu eine iCalendar-Datei (.ics) als reiner
  Export. Die iCagenda-Migration ist dort eine eigene Registerkarte.
- **Marktbeobachtung OneCore (Comdev)** – Stand September 2026: ein breites „All-in-one"-Framework
  (Directory, Immobilien, Kleinanzeigen, Events als ein Inhaltstyp), kein 1:1-Konkurrent zum schlanken
  DinkyCal. Kein Handlungsbedarf für den DinkyCal-Zuschnitt (die Nicht-Ziele wiederkehrende Termine,
  Buchung und Frontend-Rechte bleiben); die einzige Konsequenz, das Frontend-Suchformular, ist umgesetzt.
  Bei Bedarf in einigen Monaten neu bewerten, wenn mehr Praxiserfahrung und Bewertungen vorliegen.
- **CSV-Export/-Import (mögliche spätere Erweiterung, derzeit kein Bedarf)** – Termine als Tabelle für
  Excel/Calc, etwa zum Massenbearbeiten oder für Berichte. Bewusst zurückgestellt: Das JSON-/ZIP-Archiv
  deckt Sicherung und Umzug vollständig ab, die .ics-Datei die Kalender-Apps; ein flaches CSV würde die
  Beziehungen (Kategorie, Veranstaltungsort, Tour) und Bilder nur verlustbehaftet abbilden. Bei Bedarf
  zu klären: Spalten und Trennzeichen (Excel-Locale), Zeichensatz (UTF-8 mit BOM), Beziehungen über Namen
  statt IDs, nur Export oder auch Import.
- **Abonnierbarer Kalender (mögliche spätere Erweiterung, nicht angefragt)** – ein öffentlicher
  iCal-Feed per URL (`webcal://…`), den Kalender-Apps selbst regelmäßig abrufen, statt einer
  einmal exportierten Datei; denkbar pro Kategorie (`?category=…`) und als Menüpunkt-/Modul-Link
  „Kalender abonnieren“. Der Baustein ist da: `IcalExporter` erzeugt bereits UID-stabile,
  schwebende Zeiten und `STATUS:CANCELLED`. Zu klären: öffentlich oder mit Schlüssel in der URL
  (Veranstaltungen sind ohnehin öffentlich sichtbar, Entwürfe dürfen nie auftauchen), Caching/ETag
  gegen häufiges Abrufen, wie weit zurück/voraus der Feed reicht, Ausgabe im Frontend-Controller
  statt im Backend (kein Login, kein CSRF-Token).
- **Backend: Ortsfeld mit Vorschlägen („Meinten Sie …“) und Tour-Vorschläge** – zurückgestellt, bis 1.4.0/1.5.0 im Alltag
  erprobt sind; Auslöser und Eckpunkte in [ux-verbesserungen-plan.md](ux-verbesserungen-plan.md).
- **Smart-Search-Index nach Stapelaktionen** – Stapel (Kategorie, Tour, Ort) und Zusammenführen führen den Index nicht sofort nach
  (gilt für Joomlas eigene Inhaltstypen ebenso). Mögliche Verbesserung: den Index für die betroffenen Termine gleich mit
  aktualisieren; bisher reicht ein neues Indizieren.
