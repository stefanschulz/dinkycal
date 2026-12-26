# DinkyCal – Austauschformat (`dinkycal-export`)

Stand: 2026-11-15, Formatversion **1** (um den optionalen Abschnitt `tags` und je Termin `tag_ids` erweitert, siehe Abschnitt 3). Dieses Format wird von **DinkyCal J!** (Joomla) und **DinkyCal WP** (WordPress)
gemeinsam genutzt: Was die eine Seite exportiert, kann die andere importieren. Dieses Dokument beschreibt den Vertrag;
maßgeblich für die Joomla-Seite sind `admin/src/Transfer/Exporter.php`, `Importer.php`, `ArchiveReader.php` und `MediaPath.php`.

## 1. Dateien

- **`*.json`**: ein UTF-8-JSON-Dokument (ohne Bilder).
- **`*.zip`**: ein ZIP-Archiv mit **`dinkycal.json`** auf oberster Ebene und den Bildern unter **`media/<Pfad>`** (Bilder unkomprimiert
  gespeichert). Der `<Pfad>` ist der portable Bildpfad aus Abschnitt 5.
- Der Dateiname ist frei; J! schreibt `dinkycal-export-<JJJJMMTT>-<HHMMSS>-<8 Hex>.json|zip`.
- Grenzen beim Lesen (J!): JSON höchstens 64 MiB, jedes Bild höchstens 64 MiB, höchstens 50.000 Einträge im ZIP.

## 2. Kopf

```json
{
  "format": "dinkycal-export",
  "format_version": 1,
  "generator": "dinkycal-joomla",
  "component_version": "1.5.2",
  "exported_at": "2026-10-13T08:37:49Z",
  "categories": [ … ],
  "venues": [ … ],
  "tags": [ … ],
  "events": [ … ],
  "media": [ … ],
  "media_missing": [ … ]
}
```

| Feld | Pflicht | Bedeutung |
|---|---|---|
| `format` | ja | Immer `"dinkycal-export"`. Alles andere wird abgelehnt. |
| `format_version` | ja | Ganze Zahl ≥ 1. Ein Leser lehnt eine **höhere** Version als die ihm bekannte ab. |
| `generator` | nein | Herkunft: `"dinkycal-wp"` oder `"dinkycal-joomla"`. Nur Information, Leser ignorieren es. J! schreibt es ab 1.7.2. |
| `component_version` | nein | Version des schreibenden Programms; nur Information. |
| `exported_at` | nein | UTC, `YYYY-MM-DDTHH:MM:SSZ`. |
| `categories`, `venues`, `events` | ja | Listen (dürfen leer sein). |
| `tags` | nein | Liste der Tags (Abschnitt 3); fehlt sie, gibt es keine. |
| `media`, `media_missing` | nur im ZIP | Siehe Abschnitt 5. |

## 3. Einträge

Beziehungen laufen über die `id`s **innerhalb der Datei**; der Import ordnet sie neu zu. Ganze Zahlen sind JSON-Zahlen, `null` ist erlaubt,
wo angegeben. Zeichenketten sind UTF-8.

### Kategorie (`categories[]`)

| Feld | Typ | Hinweis |
|---|---|---|
| `id` | int | Nur für Verweise innerhalb der Datei. |
| `title` | string ≤ 255 | Pflicht. |
| `alias` | string ≤ 255 | URL-tauglicher Name; leer → aus dem Titel. Gleicher Alias = dieselbe Kategorie (wird beim Import wiederverwendet). |
| `description` | string | HTML. |
| `published` | int | Status (Abschnitt 4). |
| `ordering` | int | Sortierreihenfolge. |
| `created`, `modified` | string \| null | UTC, `YYYY-MM-DD HH:MM:SS`; `null` = unbekannt. |

### Veranstaltungsort (`venues[]`)

`id`, `title` (≤ 255, Pflicht), `alias`, `address` (≤ 255, Freitext, wie ihn eine Karte/Geokodierung versteht), `description` (HTML, nur intern),
`published`, `ordering`, `created`, `modified` wie bei der Kategorie. Gleicher Name **und** gleiche Adresse = derselbe Ort (wird beim Import wiederverwendet).

Optional (J! ab 1.8.3), `format_version` bleibt 1: `lat`, `lon` (Zahlen, Grad; beide oder keine, sonst `null`), `map_zoom` (0–19 oder
`null`) und `map_image` (nur im ZIP: Eintrag `maps/venue-<ID>-<8 Hex>.jpg`, JPEG bis 1 MB und 1600 px Kantenlänge). J! übernimmt sie nur
für neu angelegte Orte; die Kartenbilder stehen bewusst nicht in `media[]`. Ein Leser ohne diese Felder ignoriert sie.

### Tag (`tags[]`)

| Feld | Typ | Hinweis |
|---|---|---|
| `id` | int | Nur für Verweise aus `events[].tag_ids`. |
| `title` | string ≤ 255 | Anzeigename. |
| `alias` | string ≤ 255 | URL-tauglicher Name; **er entscheidet über Wiederverwendung** (gleicher Alias = derselbe Tag). Fehlt er, wird er aus dem Titel gebildet. |
| `description` | string | Optional, schlichter Text. |

Tags sind flach (keine Hierarchie) und gehören nur zu DinkyCal-Terminen. Der Status eines Tags (veröffentlicht, unveröffentlicht)
wird **nicht** übertragen: importierte Tags sind veröffentlicht. J! schreibt **alle** Tags, die nicht im Papierkorb liegen, auch
unbenutzte, sortiert nach Alias.

### Termin (`events[]`)

| Feld | Typ | Hinweis |
|---|---|---|
| `id` | int | Nur für Verweise/Meldungen. |
| `title` | string ≤ 255 | Pflicht. |
| `alias` | string ≤ 255 | URL-Name; kann bei Terminen einer Tour gleich sein. |
| `category_id` | int \| null | Verweis auf `categories[].id`; unbekannt → ohne Kategorie (Warnung). |
| `venue_id` | int \| null | Verweis auf `venues[].id`; unbekannt → ohne Ort (Warnung). |
| `date_from` | string | **Pflicht**, `YYYY-MM-DD`, Kalenderdatum ohne Zeitzone. |
| `date_to` | string | `YYYY-MM-DD`, nicht vor `date_from`; fehlt es, gilt `date_from` (eintägig). |
| `time_from`, `time_to` | string \| null | `HH:MM` oder `HH:MM:SS`, **Ortszeit ohne Zeitzone** (die Uhrzeit, die dort angezeigt wird). `null` = keine Uhrzeit. |
| `description` | string | HTML. |
| `image` | string | Bildpfad (Abschnitt 5) oder leer. |
| `location` | string ≤ 255 | Freitext-Ort; wird nur beachtet, wenn kein `venue_id` gesetzt ist. |
| `address` | string ≤ 255 | Freitext-Adresse, ebenso. |
| `link` | string ≤ 500 | Nur `http://`/`https://`-Adressen; anderes wird verworfen (Warnung). |
| `notice` | string | `""`, `"cancelled"`, `"soldout"` oder `"changed"`; anderes wird verworfen (Warnung). |
| `notice_text` | string ≤ 100 | Eigener Text des Hinweis-Badges, nur mit `notice`; ohne Tags. |
| `tour` | string | Tour-Schlüssel (siehe unten) oder `""`. |
| `tag_ids` | int[] | Optional: die `id`s der Tags des Termins (aus `tags[]`); fehlt die Liste oder ist sie leer, hat der Termin keine Tags. J! schreibt sie immer. |
| `published` | int | Status (Abschnitt 4). |
| `ordering` | int | |
| `created`, `modified` | string \| null | wie oben. |

**Touren:** Termine mit demselben nicht-leeren `tour` gehören zusammen (derselbe Termin an mehreren Daten). Es gibt keinen Tour-Datensatz,
der Schlüssel ist nur ein gemeinsamer Wert aus 1–32 Zeichen `A-Z a-z 0-9` (J! erzeugt 16 Hexzeichen). Beim Import bleibt er erhalten,
wenn er so aussieht, sonst wird er leer. Jeder Termin behält seinen **eigenen** Ort und seine eigene Beschreibung.

## 4. Status (`published`)

| Wert | Bedeutung | Entsprechung in WordPress (Vorschlag) |
|---|---|---|
| `1` | veröffentlicht | `publish` |
| `0` | unveröffentlicht | `draft` |
| `-2` | Papierkorb | `trash` |

Jeder andere Wert wird beim Import zu `0`.

## 5. Bilder und Medien

- Ein Bild ist **ein Pfad relativ zur Website** der Form `images/<Ordner…>/<Datei>`: nur Buchstaben, Ziffern, `_`, Leerzeichen und
  `. , ( ) + @ = -` in den Segmenten, kein führender Punkt, kein `..`, keine Backslashes; erlaubte Endungen `jpg jpeg png gif webp avif`
  (**kein SVG**). Alles andere gilt als „nicht portabel“ und wird beim Import verworfen (Warnung).
- J! schreibt im Feld `image` den Joomla-Medienwert, der hinter dem Pfad ein Anhängsel haben darf:
  `images/events/a.jpg#joomlaImage://local-images/events/a.jpg?width=1920&height=600`. **Maßgeblich ist nur der Teil vor `#`.** Andere
  Programme dürfen das Anhängsel weglassen und ignorieren es beim Lesen.
- Im ZIP steht die Datei unter `media/<Pfad>`. `media[]` listet jede Datei: `{ "path", "size", "sha256" }` (Prüfsumme der Bytes);
  `media_missing[]` die Pfade, deren Datei beim Export fehlte. **Nur Dateien, die in `media[]` mit gültigem Pfad und `sha256` (64 Hexzeichen)
  stehen, werden übernommen.** Beim Import bildet J! die Prüfsumme der entpackten Datei und vergleicht sie mit dem Eintrag
  (Abweichung: das Bild wird verworfen, Warnung). Eine vorhandene gleichnamige Datei mit anderem Inhalt wird nicht überschrieben, das
  Bild bekommt einen neuen Namen (`<Name>-<8 Hex der Prüfsumme>.<Endung>`); eine identische Datei wird wiederverwendet.

## 6. Verhalten des Imports (J!)

- Der Import **fügt nur hinzu**, er ändert und löscht nichts. Kategorien (gleicher Alias) und Orte (gleicher Name + Adresse) werden
  wiederverwendet. Ein Termin, den es mit gleichem Titel, Datum (von/bis), Beginn und Ort schon gibt, wird übersprungen
  (Mehrfachimport ist also gefahrlos).
- Ein einzelner fehlerhafter Termin (kein Titel, ungültiges Datum, Ende vor Beginn) wird gemeldet und übersprungen, der Rest läuft weiter.
- Tags werden über den `alias` gesucht (Fallback: der Titel, daraus der Alias) und, wenn es sie nicht gibt, veröffentlicht angelegt;
  ein vorhandener Tag bleibt unverändert. Die `tag_ids` eines Termins werden nur für Termine ausgewertet, die der Import **neu anlegt**:
  ein schon vorhandener Termin wird nicht nachträglich getaggt. Unbekannte `tag_ids` werden gemeldet und übersprungen.
- Es gibt einen **Trockenlauf**, der alles prüft und nichts schreibt.
- **Unbekannte Felder und unbekannte zusätzliche Abschnitte werden ignoriert.**

## 7. Regeln für die gemeinsame Weiterentwicklung

1. **Innerhalb von `format_version` 1** dürfen nur **optionale, zusätzliche** Felder und Abschnitte dazukommen. Jeder Leser muss unbekannte
   ignorieren; jeder Schreiber muss damit rechnen, dass ein Leser sie nicht kennt.
2. Alles, was bestehende Felder in Bedeutung, Typ oder Pflicht ändert, **erhöht `format_version`**. Ein Leser lehnt eine höhere Version ab.
3. Die Kennung **`dinkycal-export`**, der Name **`dinkycal.json`** im ZIP und das Muster **`media/<Pfad>`** ändern sich nie.
4. Plattformabhängiges gehört nicht in die festen Felder: Joomla-Medienwerte (`#joomlaImage…`) und WordPress-Anhänge werden vom jeweiligen
   Programm auf den portablen Pfad aus Abschnitt 5 abgebildet.
5. Änderungen des Formats werden hier und in `CHANGELOG.md` festgehalten und mit der WP-Seite abgestimmt.

## 8. Abstimmung mit DinkyCal WP

Stand 2026-11-15: DinkyCal WP 0.11.2 hat die Vorschläge übernommen (siehe `P:\dev\dinkycal-wp\.doc\AUSTAUSCHFORMAT.md`). Mit einer WP-Datei im Stil
von 0.11.2 (`generator`, `tags`/`tag_ids`, `ext`, ein Bild unter `images/uploads/…`, Tour-Schlüssel mit Groß-/Kleinbuchstaben, ein unbekannter
Tag-Verweis) wurde der J!-Import 1.7.1 auf der Dev-Instanz geprüft: Analyse und Import laufen ohne Fehler durch, `generator` und `ext` werden
ignoriert, Tags werden angelegt, der unbekannte Verweis wird gemeldet, der Tour-Schlüssel bleibt erhalten, das Bild kommt als
`images/uploads/2026/10/…` zurück.

**Entschieden**

- **Bildpfade aus WordPress:** WP schreibt Bilder als `images/uploads/<Pfad unterhalb von uploads>` (im ZIP unter `media/images/uploads/…`), J!
  nimmt sie unverändert an. WP-Bilder liegen in Joomla damit getrennt von eigenen. Beim Import entfernt WP das Präfix `images/uploads/` wieder.
- **Herkunftskennung `generator`:** optional im Kopf, `dinkycal-wp` bzw. `dinkycal-joomla`, rein informativ. WP schreibt es, J! schreibt es ab 1.7.2 und ignoriert es beim Lesen.
- **Tour-Schlüssel:** 1 bis 32 Buchstaben und Ziffern, Groß-/Kleinschreibung bleibt erhalten; beide Seiten erzeugen 16 Hexzeichen, nehmen aber jeden
  gültigen Schlüssel an.

**Offen (ohne Formatfolgen)**

- **`alias`** ist in WP der „Slug“ und dort pro Beitragstyp eindeutig; bei Touren tragen mehrere Termine denselben Alias. Die WP-Seite erzeugt beim Import
  eindeutige Slugs (`<slug>-<Datum>`) und nimmt den Alias nur als Vorschlag.
- **Beschreibungs-HTML** wird in J! beim Import nach Joomlas Textfilter bereinigt; WP bereinigt nach seinen Regeln (`wp_kses_post`).
- **Club:** J! kennt kein Sonder-Tag „Club“; WP schreibt es als normales Tag (und im Kompatibilitätsmodus zusätzlich die Club-Kategorie).
- **Zeitangaben:** `time_from`/`time_to` und `date_*` sind Ortszeit ohne Zeitzone, `created`/`modified`/`exported_at` UTC. Das gilt auf beiden Seiten.
