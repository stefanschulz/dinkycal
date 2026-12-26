# DinkyCal J! – Feature-Übersicht zum Abgleich mit DinkyCal WP

Stand: 2026-12-26 (J!-Seite; WP nicht neu geprüft), **DinkyCal J! 1.8.3** (Joomla 6, PHP ≥ 8.3). Gegenüber steht **DinkyCal WP 0.11.0**, soweit es aus dessen
Dokumentation (`P:\dev\dinkycal-wp\.doc\`: `PROJECT_STATUS.md`, `AUSTAUSCHFORMAT.md`, `USER_GUIDE.md`) hervorgeht; die WP-Spalte ist
keine Prüfung des WP-Codes. **✔** vorhanden, **–** nicht vorhanden, **◐** teilweise / anders. Verbindlich für den Datenaustausch ist
[export-format.md](export-format.md) (Format `dinkycal-export`, `format_version` 1).

## 1. Datenmodell

| Begriff | DinkyCal J! | DinkyCal WP (laut Doku) |
|---|---|---|
| **Termin** | eigene Tabelle: Titel, Alias, Datum von/bis (ohne Zeitzone), Uhrzeit von/bis (optional, Ortszeit), Beschreibung (HTML), Bild, Link (nur http/https), Status (veröffentlicht, unveröffentlicht, Papierkorb) | Beitragstyp mit Meta-Feldern; zusätzlich Mitwirkende, Eintritt/Preis/Tickets, mehrere Links (`ext`) |
| **Kategorie** | genau eine je Termin, eigene Tabelle (Titel, Alias, interne Beschreibung, Status) | genau eine je Termin |
| **Ort** | eigene Tabelle (Name, Adresse, interne Beschreibung, Status); der Termin verweist darauf **oder** trägt Freitext (Ort + Adresse) | eigene Orte plus Freitext |
| **Tag** | ab 1.7.0 eigene Tabelle (Titel, **eindeutiger Alias**, Beschreibung, Status), mehrere je Termin, flach; **nicht** mit Joomlas `com_tags` geteilt | eigene Taxonomie `dinkycal_tag`, mehrere je Termin, flach; „Club“ ist ein Tag |
| **Tour** | nur ein gemeinsamer Schlüssel (`tour`, 16 Hex) an den Terminen, kein Tour-Datensatz; eine Tour mit nur einem Termin löst sich auf | Touren vorhanden (Eingabe, Liste, Filter, Stapel) |
| **Hinweis** | `cancelled`, `soldout`, `changed` plus eigener Text (≤ 100 Zeichen) | Fällt aus, Verschoben, Programmänderung, Ausverkauft |

## 2. Funktionen

### Backend
| Funktion | J! | WP |
|---|---|---|
| Terminliste mit Suche (auch `id:`), Filter (Status, Kategorie, Ort, Tour, Tag, Zeitraum), Sortierung (Standard in den Optionen einstellbar) | ✔ | ✔ |
| Stapelaktionen: Kategorie, Ort setzen/entfernen, Tour bilden/aufnehmen/lösen, **Tags hinzufügen/entfernen** | ✔ | ✔ (Club-Tag statt freier Tags) |
| „Als Kopie speichern“ (Kopie **unveröffentlicht**), „Als Tour-Kopie“ | ✔ | ✔ (Duplizieren als Entwurf) |
| Orte: durchsuchbare Auswahl, „Als Ort übernehmen“ (gleicher Name + Adresse wird wiederverwendet), Dubletten-Warnung, Zähler, Filter „Ohne Termine“/„Dubletten“, **Zusammenführen** (löscht die übrigen endgültig) | ✔ (Löschen eines benutzten Ortes ebenso, ab 1.7.1) | ✔ (Löschen eines benutzten Ortes mit Rückfrage und Freitext-Übernahme) |
| Kategorie am Termin ist Pflicht; beim Löschen einer Kategorie bleiben ihre Termine ohne Kategorie (Filter dafür) | ✔ | nicht geprüft |
| Orteliste filtern: Kartenbild (mit/ohne), Termine (kommend/nur vergangene/ohne), Markierung bei vorhandenem Bild | ✔ (ab 1.8.1) | nicht geprüft |
| Tags anlegen beim Eintippen im Termin (mit Recht „Anlegen“), Tag-Verwaltung mit Terminzahl | ✔ | ✔ |
| Position am Ort (Suche per Knopf, Marker per Klick) und gespeichertes Kartenbild (OpenStreetMap) | ✔ | ◐ (OSM-Link) |
| Rechte | Joomla-ACL der Komponente | WordPress-Rollen |

### Frontend
| Funktion | J! | WP |
|---|---|---|
| Terminliste kommend/Archiv, Monatsgruppierung, Seitenblätterung, Termine je Seite | ✔ (Menüpunkt-Optionen) | ✔ |
| Suchformular: Text, Kategorie, **Tag**, Von/Bis; Filter verlinkbar und beim Blättern erhalten | ✔ | ✔ |
| Listen nach Kategorie / nach Tag (Menüpunkt-Typ, `?tag=<alias>`) | ✔ | ✔ (Block/Shortcode-Option) |
| Datumsbox, Vorschaubild, „Details“-Button, Hinweis-Badge, Tag-Marken (alle Tags je Termin) | ✔ | ✔ (Tags in Listen höchstens drei) |
| Detailseite: Bild, Datum/Zeit, Kategorie, Tags, Ort, Beschreibung, Link, **weitere Termine der Tour**, Kartenbild mit Link (keine Anfrage an Dritte) | ✔ | ✔ |
| Modul / Blöcke („Nächster Termin“, „Einzelner Termin“, Liste) | ✔ Modul `mod_dinkycal` (Anzahl, Kategorie, Tag, Zeitraum) | ✔ Blöcke + Shortcodes |
| Shortcode im Text | ✔ `{dinkycal id=…}`, `{dinkycal category=… tag=… limit=… scope=…}` | ✔ `[dinkycal_events …]` |
| Volltextsuche der Website | ✔ Smart Search (Facetten Typ, Kategorie, Tag) | ◐ WP-Suche (nicht geprüft) |
| Schöne Adressen | ✔ `<Menü>/<id>-<alias>`, Alias muss stimmen (sonst 404), canonical | ✔ eigene Slugs |
| Strukturierte Daten (JSON-LD, Rich Results) | **–** | ✔ |
| Öffentlicher Kalender-Feed (ICS/Atom/RSS), „Zum Kalender hinzufügen“ je Termin | **–** | ✔ |
| Eintritt/Preis/Tickets, Mitwirkende, mehrere Links | **–** (ein `link`) | ✔ (`ext`) |

### Austausch
| Funktion | J! | WP |
|---|---|---|
| Export JSON oder ZIP (mit Bildern unter `media/<Pfad>`) | ✔ | ✔ |
| Import ergänzt nur, Trockenlauf, Mehrfachimport ungefährlich | ✔ | ✔ |
| Kalenderdatei (.ics) aus dem Backend (kommend/alle, nach Kategorie), nicht importierbar | ✔ | ✔ (als Feed) |
| Migration aus iCagenda inkl. 301-Weiterleitungen alter Adressen | ✔ | ◐ (Konverter Alt-Termine; Weiterleitungen als Option) |
| Tags im Format (`tags[]`, `events[].tag_ids`) | ✔ ab 1.7.0 | ✔ ab 0.11.0 |
| Position und Kartenbild eines Ortes im Format | ✔ (ab 1.8.3; Bild nur im ZIP mit Bildern) | **–** (ignoriert die Felder) |

## 3. Verhalten, das für das Format zählt

- **Zuordnung beim Import:** Kategorie über den **Alias**, Tag über den **Alias** (Fallback Titel → Alias), Ort über **Name + Adresse**,
  Termin über **Titel, Datum von/bis, Beginn, Ort**. IDs der Datei gelten nur in der Datei.
- **Nur ergänzen:** ein vorhandener Termin bleibt unverändert, auch seine Tags; Tags eines neu angelegten Termins werden gesetzt.
  Importierte Tags sind **veröffentlicht** (das Format kennt keinen Status); vorhandene Tags bleiben unverändert (auch bei anderem Titel).
- **Export:** alle Tags außer denen im Papierkorb, auch unbenutzte, sortiert nach Alias; `tags` und `tag_ids` werden immer geschrieben
  (leer, wenn es nichts gibt). Status von Kategorien/Orten/Terminen: `1` veröffentlicht, `0` unveröffentlicht, `-2` Papierkorb.
- **Zeiten:** `date_*`/`time_*` sind Ortszeit ohne Zeitzone, `created`/`modified`/`exported_at` UTC.
- **Bilder:** nur Pfade unter `images/…` (kein SVG); J! schreibt im Feld `image` den Joomla-Medienwert, maßgeblich ist der Teil vor `#`.
- **Tour:** nur der Schlüssel (`^[A-Za-z0-9]{1,32}$`), bleibt beim Import erhalten.
- **Hinweis:** unbekannte Werte werden beim Import verworfen und gemeldet (J! kennt nur `cancelled`, `soldout`, `changed`; WP schreibt
  im Kompatibilitätsmodus „verschoben“ als `changed`).

## 4. Unterschiede und offene Punkte für den Abgleich

1. **Tag-Status und -Hierarchie** wandern nicht durch das Format; unveröffentlichte Tags sind in J! für Besucher unsichtbar, in WP gibt es
   dieses Konzept wohl nicht – prüfen, ob WP das Format um einen Status erweitern will (additiv möglich).
2. **Club-Tag:** in WP ein konfigurierbarer Tag; J! kennt keinen Sondertag (der Import setzt `ext.club_event`/Club-Kategorie nicht um).
3. **Felder nur in WP** (`ext`: Mitwirkende, Eintritt/Preis, Tickets, mehrere Links, Originalart des Hinweises) – J! ignoriert sie. Soll J! eines
   davon aufnehmen (zuerst `ticket`/`links`?), wandert es aus `ext` in ein eigenes Feld.
4. **Nur in J!:** iCagenda-Migration mit Weiterleitungen, Smart Search, ACL der Komponente, Menüpunkt-Typen für Listen nach Kategorie/Tag.
5. **Ort löschen:** seit J! 1.7.1 wie in WP geschützt: Termine, die den gelöschten Ort benutzten, behalten Name und Adresse als Freitext
   (Meldung mit der Zahl der Termine, Rückfrage vorab). Das Zusammenführen von Orten war schon sicher (die Termine wandern zum bleibenden Ort).
6. **Bildpfade aus WordPress – entschieden:** WP schreibt `images/uploads/<Jahr>/<Monat>/<Datei>` (ZIP: `media/images/uploads/…`), J! nimmt das
   unverändert an (mit einer WP-0.11.2-Datei geprüft, 2026-11-15).
7. **Herkunftskennung `generator`:** beide Seiten schreiben sie (`dinkycal-wp` bzw. `dinkycal-joomla`, J! ab 1.7.2), beide lesen und ignorieren sie.
8. **Aliase/Slugs:** bei Touren tragen mehrere Termine denselben Alias; WP muss eindeutige Slugs erzeugen und den Alias nur als Vorschlag nehmen.
9. **Beschreibungs-HTML:** J! filtert beim Import mit Joomlas Textfilter (Super User standardmäßig ungefiltert), WP mit `wp_kses_post` –
   gleiche Quelle ist nicht gleich gefiltertes Ergebnis.
10. **Noch ohne Gegenstück in J!:** JSON-LD und öffentlicher Kalender-Feed. Beides wäre eine eigene Ausbaustufe, kein Austauschthema.
