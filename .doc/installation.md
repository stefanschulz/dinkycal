# DinkyCal J! – Installation

Richtet sich an Admins, die die fertig gebauten Erweiterungs-ZIPs auf einer
echten Joomla-6-Site installieren (nicht an die Docker-Entwicklungsumgebung –
dafür siehe [../.docker/README.md](../.docker/README.md)).

## Voraussetzungen

- Joomla 6.x
- MySQL/MariaDB (die einzige aktuell unterstützte Datenbank, siehe
  `sql/install.mysql.sql`)

## Installation

Ein einziges ZIP enthält alles: **`pkg_dinkycal-<Version>.zip`** – Erweiterungen → Verwalten →
Hochladen & installieren. Das Paket installiert in der richtigen Reihenfolge

1. die Komponente **`com_dinkycal`** (legt die Datenbanktabellen an und richtet die Backend-Menüpunkte ein),
2. das Modul **`mod_dinkycal`** (Terminlisten in Modulpositionen),
3. das Content-Plugin **`plg_content_dinkycal`** (`{dinkycal ...}`-Tags in Artikeln/Custom Fields),
4. das Smart-Search-Plugin **`plg_finder_dinkycal`** (Termine über Joomlas Suche).

Modul und Plugins muss man nicht benutzen – ein nicht angelegtes Modul und ein deaktiviertes Plugin
kosten nichts. Die einzelnen ZIPs gibt es nur für die Entwicklung (`php build/package.php`, siehe
[../.docker/README.md](../.docker/README.md)); `mod_dinkycal` und `plg_content_dinkycal` greifen auf Modelle von
`com_dinkycal` zurück, deshalb dort zuerst die Komponente.

## Nach der Installation

- **Content-Plugin aktivieren**: Plugins werden von Joomla nach der
  Installation standardmäßig **deaktiviert** angelegt. Unter
  System → Plugins → "Content - DinkyCal" suchen und veröffentlichen –
  ohne das bleiben `{dinkycal ...}`-Tags im Artikeltext unverändert stehen.
- **Smart-Search-Plugin aktivieren** (falls installiert): ebenso unter
  System → Plugins → "Smart Search - DinkyCal" veröffentlichen. Setzt
  voraus, dass Smart Search (com_finder) selbst installiert/aktiv ist –
  bei einer Standard-Joomla-Installation der Fall.
- **Kategorien anlegen**: Unter Komponenten → DinkyCal → Kategorien
  mindestens eine Kategorie anlegen, bevor Termine erfasst werden (ein
  Termin kann auch ohne Kategorie angelegt werden).
- **Menüpunkt für die Terminliste**: Menüs → (Menü) → Neu → Menüpunkttyp
  "Terminliste" bzw. "Terminliste nach Kategorie" wählen, um die
  Frontend-Übersicht öffentlich erreichbar zu machen.
- **Textfilter prüfen**: Die Beschreibungen von Terminen und Veranstaltungsorten werden im Frontend
  unverändert ausgegeben; gefiltert wird beim Speichern nach Joomlas Textfilter-Einstellung (wie bei
  Beiträgen). Unter System → Globale Konfiguration → Textfilter einmal kontrollieren, ob jede Benutzergruppe,
  die Termine oder Orte anlegen darf, eine passende Filterung hat – **Super User sind in Joomla
  standardmäßig ungefiltert**, eine zu freizügige Gruppe lässt sonst rohes HTML/Script durch.

## Modul `mod_dinkycal` einrichten

Module → Neu → "DinkyCal Events" (bzw. "DinkyCal Termine" auf Deutsch).
Relevante Parameter: Kategorie-Filter, "Anzeigen" (anstehend/vergangen/
globaler Standard, siehe Archiv-Abschnitt unten), Anzahl Termine, Zeitraum
in Tagen (0 = kein Limit, nur bei "anstehend" wirksam), sowie Sichtbarkeit
von Datum/Kategorie/Ort und **Bild anzeigen** (Vorschaubild je Termin, standardmäßig aus).

## Content-Plugin-Tags

In einem Artikeltext oder einem Textarea-Custom-Field:

- `{dinkycal id=12}` – zeigt Termin mit ID 12 als kompakte Karte.
- `{dinkycal category=5 limit=3}` – zeigt bis zu 3 anstehende Termine der
  Kategorie mit ID 5 (Kategorie weglassen = alle Kategorien).
- `{dinkycal category=5 limit=3 scope=past}` – dieselbe Mini-Liste, aber aus
  dem Termin-Archiv (`scope=upcoming` explizit für anstehend, weglassen =
  globaler Standard, siehe unten).
- `{dinkycal tag=jazz limit=5}` – Mini-Liste der Termine mit dem Tag, dessen **Alias** `jazz` ist
  (siehe „Tags“); lässt sich mit `category=` kombinieren. Ein Alias, den es nicht gibt (oder der
  unveröffentlicht ist), zeigt nichts – nicht etwa alle Termine.

Eine nicht gefundene oder unveröffentlichte ID sowie eine Kategorie ohne
Termine lassen den Tag stillschweigend verschwinden (kein Fehler).

## Tags

Tags (Komponenten → DinkyCal → **Tags**) schlagen Stichworte wie „Jazz“ oder „Open Air“ vor, die ein Termin
zusätzlich zur Kategorie tragen kann – mehrere je Termin. Sie gehören nur zu DinkyCal-Terminen und werden nicht mit
Joomlas Tag-System (`com_tags`) oder anderen Erweiterungen geteilt.

- **Verwaltung:** Titel, Alias (eindeutig; er steckt in Links und im Shortcode), Beschreibung (Text, erscheint über der
  nach dem Tag gefilterten Liste) und Status. Die Liste zeigt je Tag die **Zahl der Termine**. Ein **unveröffentlichter**
  Tag bleibt an seinen Terminen, erscheint im Frontend aber nicht (kein Badge, kein Filter) und wird für neue Termine nicht
  angeboten. **Löschen** (aus dem Papierkorb) ist auch bei benutzten Tags möglich: Die Zuordnungen verschwinden, die Termine
  bleiben unverändert.
- **Im Terminformular:** Feld **Tags** (rechts unter der Kategorie), eine Mehrfachauswahl mit Suche. Wer Tags anlegen darf
  (Recht „Anlegen“ der Komponente), kann dort einen **neuen Tag einfach eintippen** und mit Enter übernehmen; er entsteht
  beim Speichern, veröffentlicht, und ein vorhandener Tag mit gleichem Alias wird wiederverwendet („Jazz“, „jazz“ und
  „Jazz!“ sind ein Tag). „Als Kopie speichern“ und „Als Tour-Kopie speichern“ übernehmen die Tags des Originals.
- **In der Terminliste:** die Tags stehen als kleine Marken unter dem Titel, Filter **Tag** (ein Tag oder „Ohne Tags“),
  Stapelaktionen **Tags hinzufügen** und **Tags entfernen** (mehrere mit Strg/Cmd wählen; was die Termine sonst tragen, bleibt –
  ein „Tags ersetzen“ gibt es mit Absicht nicht).
- **Im Frontend:** In Terminlisten stehen die Tags unter jedem Termin, auf der Terminseite unter der Kategorie, als Links auf die
  nach dem Tag gefilterte Liste (Menüpunkt-Option **Tags anzeigen**, Modul-Option **Tags anzeigen**). Gefiltert wird so:
  - `…/termine?tag=jazz` – jede Terminliste (Menüpunkt, auch die Startseite) lässt sich mit `tag=<Alias>` filtern; der Filter im
    Suchformular der Liste hat dafür ein Auswahlfeld **Tag** (angeboten werden Tags, die mindestens ein veröffentlichter
    Termin trägt);
  - Menüpunkttyp **Terminliste mit einem Tag** (Menüs → Neuer Menüpunkt → DinkyCal), der einen Tag fest vorgibt;
  - Shortcode `{dinkycal tag=alias}` und die Modul-Option **Tag**.
  Ein Alias, der keinen veröffentlichten Tag trifft, ergibt eine leere Liste. Schöne Adressen der Art `/termine/tag/jazz` gibt es
  noch nicht; die Links hängen `?tag=` an die Liste.
- **Smart Search:** Die Tag-Titel stehen als Filter-Facette **Tag** im Index und sind im Volltext findbar. Beim Speichern eines
  Termins und bei den Stapelaktionen wird der Termin sofort neu indiziert; **nach Änderungen an einem Tag selbst** (Titel,
  Status, Löschen) gilt wie bei Kategorie und Tour: neu indizieren (`php cli/joomla.php finder:index`).
- **Export/Import:** siehe „Export / Import“ und [export-format.md](export-format.md).

## Touren (derselbe Termin an mehreren Terminen)

Eine Tour ist ein Termin, der an mehreren Tagen und meist an wechselnden Orten stattfindet. Jeder
Termin bleibt ein eigener Datensatz mit **eigenem Veranstaltungsort, Ort und eigener Beschreibung**;
die Termine einer Tour sind nur über einen gemeinsamen Schlüssel verbunden (es gibt keinen Tour-
Datensatz). So entsteht eine Tour:

- **Als Tour-Kopie speichern** im Termin-Formular: Die Kopie wird ein weiterer Termin der Tour des
  Originals (hat es noch keine, entsteht sie jetzt mit beiden). Jede Kopie (auch „Als Kopie speichern“) wird
  **unveröffentlicht** gespeichert, weil sie fast immer noch Änderungen braucht; nach dem Bearbeiten auf „Veröffentlicht“ stellen. Daneben bleibt **Als Kopie speichern**
  unverändert: Es macht einen unabhängigen Termin, der keiner Tour angehört.
- **Stapel → Tour** in der Terminliste: die ausgewählten Termine zu einer Tour machen (gehört einer
  von ihnen schon zu einer, treten die anderen ihr bei) oder aus ihren Touren entfernen.
- Im Termin-Formular zeigt das Register **Tour** die übrigen Termine der Tour (Links zum Bearbeiten);
  **Aus der Tour entfernen** nimmt diesen Termin beim Speichern heraus. **Zu einer Tour hinzufügen**
  macht ihn zu einem weiteren Datum einer **vorhandenen** Tour (Auswahl mit Suche durch Tippen, beschriftet
  mit Titel, Anzahl und Zeitraum); er behält dabei alle eigenen Daten.
- **Stapel → Tour → „Zu bestehender Tour hinzufügen“** macht dasselbe für mehrere markierte Termine.
  Bleibt von einer Tour nur ein Termin übrig, ist es keine Tour mehr und er wird freigegeben.
- In der Terminliste findet **Filter → Tour → „Ohne Tour“** die losen Termine; die Sortierung „Tour“
  stellt die Termine einer Tour nebeneinander.
- Die **iCagenda-Migration** macht aus den Kopien eines iCagenda-Termins mit mehreren Daten eine Tour.
  Der Export als Archiv nimmt den Schlüssel mit, der Import übernimmt ihn.

Im Frontend steht auf der Seite eines Tour-Termins der Abschnitt **Weitere Termine dieser Tour**: die
übrigen veröffentlichten Termine mit Datum, Uhrzeit und Ort, vergangene gedämpft. In der Terminliste des
Backends zeigt ein Badge **Tour (n)** die Größe der Tour.

## Adressen (SEF-URLs)

Ein Termin hat eine sprechende Adresse: `<Menüpunkt>/<ID>-<Alias>`, z. B. `/termine/2656-madis-live-tour-2026`.
Die ID bleibt bewusst in der Adresse (Aliase sind nicht eindeutig, die Termine einer Tour tragen alle denselben).
Gibt es keinen Menüpunkt für die Terminliste, lautet die Adresse `/component/dinkycal/event/<ID>-<Alias>`.
Die alten Adressen (`index.php?option=com_dinkycal&view=event&id=…`) funktionieren weiter; die Terminseite
setzt einen Canonical-Link auf die schöne Adresse. In der schönen Adresse müssen ID **und** Alias zum Termin
passen, sonst antwortet die Seite mit 404 (so zeigt eine alte Adresse einer anderen Erweiterung nie einen fremden
Termin); wird ein Termin umbenannt, ändert sich also seine Adresse. Die Smart-Search-Treffer zeigen nach einer
Neuindizierung auf die neuen Adressen. Ob die Adressen ohne `index.php` erscheinen, bestimmen wie bei jeder
Joomla-Komponente die globalen Einstellungen „URL-Rewrite“ und „Suchmaschinenfreundliche URLs“.

## Anzahl der Termine und Seitenblätterung

Die Terminliste (beide Menüpunkttypen) hat die Optionen **Termine pro Seite** (1–100; 0 übernimmt die Listenlänge
des Systems aus der Globalen Konfiguration) und **Seitenblätterung anzeigen**. Ausgeschaltet zeigt die Liste nur
die ersten Termine, auch wenn die Adresse `?start=…` enthält – z. B. für eine Startseite mit den nächsten zehn
Terminen. Das Modul hat dafür sein Feld „Anzahl“.

## Vorschaubild und Datumsbox für Templates

Der Menüpunkt der Terminliste (beide Typen) und das Modul haben die Option **Bild anzeigen** (standardmäßig aus): Sie
zeigt das Bild jedes Termins als Vorschaubild (`.dinkycal-event-thumb`, mit Link zum Termin, lazy geladen). Termine ohne Bild bekommen einen Platzhalter
(zusätzliche Klasse `.dinkycal-event-thumb-placeholder`); in den Komponenten-Optionen lässt sich ein eigenes Bild wählen.
Mit **Details-Link anzeigen** (ebenfalls Menüpunkt und Modul, standardmäßig aus) bekommt jeder Termin zusätzlich einen
Link „Details“ zur Terminseite (`.dinkycal-event-more > a.dinkycal-event-details`) – etwa als Button, wie ihn iCagenda in
der Liste zeigte. Außerdem steht in Liste und Modul der Tag des Beginns als eigene Elemente (`.dinkycal-event-datebox` mit
`.dinkycal-event-day`, `.dinkycal-event-month`, `.dinkycal-event-year`; Monat als Kurzname in der Sprache der Seite).
Die Box ist per CSS **ausgeblendet** und lesbar bleibt das ausgeschriebene Datum; ein Template blendet sie ein,
wenn es eine Datumsbox („großer Tag, kleiner Monat“) zeigen will.

## Suchformular

Über der Terminliste (beide Menüpunkttypen) steht ein Suchformular: **Suche** (Titel, Ort oder
Veranstaltungsort; mehrere Wörter müssen alle vorkommen), **Kategorie** (beim Menüpunkttyp „nach
Kategorie“ entfällt die Auswahl) sowie **Von/Bis** als Datumsfelder. Ein Zeitraum zeigt die
Termine, die ihn berühren – aber nur im Rahmen der Einstellung „Anstehend/Vergangen“ des Menüpunkts
(anstehend: ab heute, Archiv: bis gestern); ein Zeitraum außerhalb davon liefert nichts. Die Auswahl steht als normale Adress-Parameter in der URL (`?q=…&from=…`),
ist also verlinkbar und bleibt beim Blättern erhalten; „Zurücksetzen“ erscheint, sobald gefiltert
wird. Im Menüpunkt lässt sich das Formular mit **Suchformular anzeigen** abschalten. Der Datumsdialog
bietet nur Tage an, die die Liste auch zeigen könnte: bei „anstehend“ von heute bis zum letzten
anstehenden Termin, im Archiv vom ersten Termin bis gestern; beim Menüpunkt „nach Kategorie“ nur
nach den Terminen dieser Kategorie. Das stellt der Browser selbst anhand der Felder `min`/`max` ein.

## Monatsgruppierung

Die Terminliste (beide Menüpunkttypen) zeigt über jeder Gruppe von Terminen eine
Monatsüberschrift. Ein mehrtägiger Termin steht unter dem Monat, in dem er beginnt. Im
Menüpunkt lässt sich das mit **Nach Monat gruppieren** abschalten; ohne Menüpunkt (direkter
Link) ist die Gruppierung an. Modul und Content-Plugin gruppieren nicht. Bei mehreren
Seiten (Pagination) wiederholt sich die Überschrift, wenn ein Monat über den Seitenwechsel
geht.

## Hinweis-Badge (abgesagt, ausverkauft, Programmänderung)

Im Termin-Formular markiert die Auswahl **Hinweis-Badge** einen Termin als **Abgesagt**,
**Ausverkauft** oder **Programmänderung**. Der Termin bleibt veröffentlicht und erscheint
weiterhin in Terminliste, Detailseite, Modul und Content-Plugin, mit einem farbigen Badge –
damit Besucher, die nach dem Termin suchen, den Hinweis sehen statt ins Leere zu laufen. In
der Terminliste des Backends steht das Badge neben dem Titel. Das Feld **Eigener Badge-Text**
(erscheint, sobald ein Hinweis gewählt ist) ersetzt den Standardtext, z. B. „Abgesagt wegen
Krankheit“. Soll ein Termin gar nicht mehr erscheinen, wie gewohnt depublizieren. Die Suche
(Smart Search) behandelt Termine mit Hinweis wie alle anderen.

## Terminliste im Backend: Ort, Filter und Stapel

Die Terminliste zeigt eine Spalte **Ort** (der Veranstaltungsort, sonst der Freitext-Ort kursiv). Die **Suche**
findet Titel, Freitext-Ort und Namen des Veranstaltungsortes (`id:12` findet einen Termin). **Filter → Ort** (mit
Suche durch Tippen) wählt einen Ort, „Mit Veranstaltungsort“ oder „Ohne Veranstaltungsort (nur Freitext)“.

In der Stapelverarbeitung setzt **Veranstaltungsort** (Suchfeld und Liste) den Ort der markierten Termine; ihr Freitext-Ort
und ihre Adresse werden dabei ersetzt, die Rückfrage nennt vorher, wie viele Termine das betrifft. **Veranstaltungsort
entfernen** löst den Ort, übernimmt aber seinen Namen und seine Adresse als Freitext. Wie bei der Kategorie und der Tour
gilt: Der Suchindex wird bei Stapelaktionen nicht sofort nachgeführt (siehe „Smart Search“).

Im Termin-Formular ist die Auswahl des Veranstaltungsortes eine Auswahl mit Suche durch Tippen (Name und Anfang
der Adresse); die Schaltfläche „Als Veranstaltungsort übernehmen“ legt aus dem Freitext einen neuen Ort an und wählt ihn.

## Orte aufräumen: Zähler, Dubletten, Zusammenführen

Der Import legt nur dann einen gemeinsamen Ort an, wenn Name **und** Adresse gleich sind; dieselbe Spielstätte kann deshalb
mehrfach vorkommen (andere Schreibweise, andere geokodierte Adresse). Die Orte-Liste hilft beim Aufräumen:

- Die Spalte **Termine** zeigt, wie viele Termine einen Ort verwenden (die Zahl führt zu diesen Terminen).
- **Filter → Termine** („Mit kommenden“, „Nur mit vergangenen“) und **Filter → Kartenbild** lassen sich kombinieren; „Ohne Kartenbild“
  mit „Mit kommenden Terminen“ zeigt, wo noch ein Bild fehlt. Gezählt werden veröffentlichte Termine.
- **Filter → Termine → „Ohne Termine“** zeigt Orte, die kein Termin mehr braucht (zum Löschen); **Filter → Prüfen → „Mögliche Dubletten“** zeigt Orte
  mit gleichem Namen (Groß-/Kleinschreibung und ein angehängtes Länderkürzel wie „(NL)“ zählen nicht) oder gleicher Adresse, nach
  Namen sortiert, sodass die Paare nebeneinander stehen.
- **Zusammenführen:** zwei oder mehr Orte markieren und „Zusammenführen“ wählen. Auf der Bestätigungsseite wählen Sie den Ort, der
  bleibt (vorgeschlagen: der mit den meisten Terminen); die Termine der anderen Orte werden ihm zugeordnet, die anderen Orte werden
  **gelöscht**, ihre Namen und Adressen stehen danach in der Meldung. Der bleibende Ort ändert sich nicht.
- **Löschen** (Papierkorb → „Aus dem Papierkorb löschen“): Auch ein **benutzter** Ort lässt sich löschen. Die Termine, die ihn verwenden,
  behalten seinen Namen und seine Adresse als eigenen **Freitext** (Ort und Adresse des Termins) und verlieren nur die Verknüpfung; die
  Meldung danach nennt die Zahl dieser Termine, die Rückfrage vorab weist darauf hin. Das gilt ab 1.7.1; vorher blieb am Termin nichts vom Ort.
- Wer einen Ort speichert, den es dem Namen oder der Adresse nach schon gibt, bekommt einen Hinweis (gespeichert wird trotzdem).
  **Als Veranstaltungsort übernehmen** im Termin-Formular verwendet einen Ort mit gleichem Namen **und** gleicher Adresse wieder,
  statt einen zweiten anzulegen, und weist auf Orte mit gleichem Namen oder gleicher Adresse hin.

## Termin-Archiv (vergangene Termine)

Standardmäßig zeigen Terminliste, Modul und Shortcode nur *anstehende*
Termine (`Enddatum >= heute`). Für ein Archiv vergangener Termine (absteigend
sortiert, neuester zuerst) gibt es an drei Stellen eine "Anstehend"/
"Vergangen"-Einstellung, die jeweils den globalen Standard überschreiben
kann:

- **Menüpunkt**: Menüpunkttyp "Terminliste"/"Terminliste nach Kategorie" →
  Feld "Anzeigen".
- **Modul**: Parameter "Anzeigen".
- **Shortcode**: Attribut `scope=upcoming` bzw. `scope=past`.

Bleibt eine dieser drei Stellen auf "Globalen Standard verwenden" (bzw. das
Shortcode-Attribut wird weggelassen), greift die globale Option
Komponenten → DinkyCal → Optionen → "Standard-Zeitraum" (Standard:
anstehend).

## Sortierung der Terminliste im Backend

Die Terminliste im Backend startet standardmäßig mit der **höchsten ID zuerst** (neu angelegte Termine stehen oben).
Das lässt sich unter Komponenten → DinkyCal → Optionen → Tab "Backend" → "Standard-Sortierung der Terminliste" ändern (ID, Startdatum,
Titel, Status oder Tour, jeweils auf- oder absteigend). Eine in der Liste selbst gewählte Sortierung bleibt für die
Sitzung erhalten, bis die Filter zurückgesetzt werden; danach gilt wieder die Option. Die Sortierung im Frontend ist
davon unabhängig.

## Smart Search (Termine durchsuchbar machen)

`plg_finder_dinkycal` macht veröffentlichte Termine über Joomlas Smart
Search (com_finder) durchsuchbar (Titel, Beschreibung, Ort/Venue, Typ
"DinkyCal Event", Kategorie als Filter-Facette). Nach der Aktivierung:

1. Smart Search → Content & Index → Maintenance → **Optimise**, oder direkt
   ein vollständiger Rebuild über die Kommandozeile:
   `php cli/joomla.php finder:index`.
2. Neu angelegte, bearbeitete oder gelöschte Termine werden danach
   automatisch live nachgeführt (Speichern eines Termins reindexiert ihn
   sofort, Löschen entfernt ihn sofort aus dem Index).

**Zeitlimit des Hosters (HTTP 504):** Das Indizieren im Backend läuft in vielen kleinen Anfragen; setzt der Hoster
(oder ein Proxy davor) ein knappes Zeitlimit je Anfrage, bricht es mit „HTTP-Statuscode 504“ ab. Dann entweder die
Stapelgröße in den Smart-Search-Optionen verkleinern und erneut indizieren (bereits Indiziertes wird übersprungen) oder
den Index über SSH aufbauen: `php cli/joomla.php finder:index` läuft ohne Zeitlimit des Webservers (so geschehen beim Umstieg
von empulsiv.de).

**Bekannte Einschränkung**: Publizieren/Depublizieren/Papierkorb über die
**Listenansicht** (Mehrfachauswahl + Sammelaktion) aktualisiert den
Suchindex in der Praxis nicht sofort – das betrifft nachweislich auch
Joomlas eigene Core-Inhaltstypen (z. B. Artikel) gleichermaßen und ist
keine DinkyCal-Eigenheit. Nach einer solchen Sammelaktion entweder den
Termin einmal öffnen und speichern, oder regelmäßig neu indexieren (z. B.
über einen Cronjob mit obigem CLI-Befehl).

Ein vergangener Termin bleibt weiterhin durchsuchbar (Sichtbarkeit im
Suchindex folgt dem Veröffentlicht-Status des Termins, nicht dem
Anstehend/Vergangen-Zeitraum aus dem Archiv-Abschnitt oben).

## Export / Import

Das Austauschformat (`dinkycal-export`) wird gemeinsam mit **DinkyCal WP** genutzt und ist in [export-format.md](export-format.md) beschrieben.

Komponenten → DinkyCal → **Export / Import** (nur für Super User / `core.admin`). Registerkarten:
**Export**, **Import** (Upload und Regeln), **Dateien auf dem Server** (Tabelle der Dateien im
Server-Ordner, je Datei Analysieren, Importieren, Herunterladen, Löschen; darunter das Ergebnis der
letzten Analyse bzw. des letzten Imports) und – solange iCagenda installiert ist – **iCagenda-Migration**.
Der Button **Optionen** in der Werkzeugleiste öffnet die Komponenten-Optionen (u. a. den Server-Ordner).

**Export**: schreibt *alle* Kategorien, Veranstaltungsorte, Tags (auch unbenutzte, nicht die im Papierkorb) und Termine in eine JSON-Datei
(`dinkycal-export`, Formatversion 1; Beziehungen laufen über die Nummern innerhalb der Datei).
Mit **Bilder mitnehmen** entsteht stattdessen ein ZIP-Archiv mit derselben `dinkycal.json` und den
von Terminen genutzten Bildern unter `media/` – jedes Bild einmal, unter seinem
Original-Pfad (`images/…`), mit Größe und SHA-256 in der JSON. Referenzierte Bilder, die auf dem
Server fehlen, stehen als Liste in der Datei; Bilder außerhalb von `images/` und SVG werden nicht
mitgenommen (steht in der Übersicht). Dafür braucht PHP die Erweiterung `zip`.

**Kalenderdatei (.ics)**: Unter **Format** lässt sich statt des Archivs eine iCalendar-Datei für
Kalender-Apps (Outlook, Apple Kalender, Google Kalender u. a.) exportieren – eine Einbahnstraße, die
sich nicht wieder importieren lässt (dafür gibt es das Archiv). Sie enthält nur **veröffentlichte**
Termine, wahlweise nur die anstehenden oder alle, und auf Wunsch nur die einer Kategorie. Pro Termin:
Titel, Datum und Uhrzeit, Ort (Veranstaltungsort mit Adresse), Beschreibung als Text (mit Hinweis-Badge
und Link), Kategorie, die Adresse der Terminseite und – bei „Abgesagt“ – `STATUS:CANCELLED`. Termine
ohne Uhrzeit werden zu ganztägigen Terminen. Uhrzeiten sind „schwebend“ (ohne Zeitzone), genau wie
in DinkyCal: 19:30 bleibt 19:30. Eine Termin-ID bleibt als `UID` stabil, ein erneut importierter Export
aktualisiert die Termine im Kalender also statt sie zu verdoppeln. Auch Kalenderdateien lassen sich im
Server-Ordner speichern, herunterladen und löschen.

**Import**: liest eine solche Datei (JSON oder ZIP) und **ergänzt, was fehlt** – es wird nie etwas
überschrieben oder gelöscht. Die Datei kommt per **Upload** (begrenzt durch `upload_max_filesize`/
`post_max_size` des Servers, die Seite zeigt den Wert) oder – für große Archive – wird per FTP in
den Server-Ordner (siehe unten) kopiert; beide Wege enden in der Tabelle „Dateien auf dem Server“. **Analysieren** ist ein
Trockenlauf, der alles prüft (auch jedes Bild), aber nichts schreibt; **Jetzt importieren** führt
es aus. Als „schon vorhanden“ gelten: eine Kategorie mit gleichem Alias, ein Veranstaltungsort mit
gleichem Namen und gleicher Adresse, ein Tag mit gleichem Alias, ein Termin mit gleichem Titel, gleichen Daten, gleicher
Startzeit, gleichem Ort und Veranstaltungsort. Ein zweiter Import derselben Datei – oder einer Datei
von derselben Website – legt daher nichts an; ein bestehender Termin wird nie aktualisiert, auch
nicht sein Bild. Zwei in jeder Hinsicht gleiche Termine in einer Datei werden zu einem. Bilder
kommen unter ihren Originalpfad zurück; liegt dort schon eine **andere** Datei, wird sie nicht
angetastet, die neue erhält einen Namen mit Prüfsummen-Zusatz (`bild-1a2b3c4d.jpg`) und der Termin
nutzt diese. Dateien mit falscher Prüfsumme, zu große oder keine Bilder werden abgelehnt (der Termin
kommt dann ohne Bild). Alles aus der Datei wird erneut geprüft (Datum, Uhrzeit, http(s)-Links,
Hinweis-Badge, Bildpfade). Beschreibungen laufen durch den Joomla-Textfilter – **Super User werden
standardmäßig nicht gefiltert**, also nur Dateien aus vertrauenswürdiger Quelle importieren. Kleine
Eigenheit: Aliase werden beim Import wie in jedem Formular normalisiert (aus `a---b` wird `a-b`).

**Tags beim Import:** Tags der Datei werden über den Alias gefunden (fehlt er, wird er aus dem Titel gemacht), fehlende werden
veröffentlicht angelegt, ein vorhandener Tag bleibt unverändert (auch bei anderem Titel). Die Tags eines Termins werden nur an
Termine gehängt, die dieser Import **neu anlegt**; ein schon vorhandener Termin wird nicht nachträglich getaggt. Verweise auf Tags,
die die Datei nicht enthält, werden gemeldet und weggelassen. Der Trockenlauf zählt Tags und Zuordnungen mit, schreibt aber nichts.

**Bereitstellung**: Der Export kann im Browser heruntergeladen oder **auf dem Server gespeichert**
werden – sinnvoll bei großen Archiven. Er landet im Server-Ordner (Standard: `tmp/dinkycal-transfer`
im Joomla-Verzeichnis, einstellbar unter Komponenten → DinkyCal → Optionen → Export / Import). Im
Register „Dateien auf dem Server“ lassen sich gespeicherte Dateien herunterladen, löschen, analysieren oder importieren. Der Ordner enthält sämtliche Termindaten:
er wird per `.htaccess` für den direkten Webzugriff gesperrt und alle Dateinamen enthalten eine
Zufallskennung – **die Sperre wirkt nur auf Apache**; auf nginx o. Ä. unbedingt einen Ordner
**außerhalb des Web-Roots** (absoluter Pfad) in den Optionen eintragen.

## Migration aus iCagenda

Auf einer Website, auf der iCagenda noch installiert ist, übernimmt DinkyCal dessen Termine
und Kategorien direkt aus der Datenbank (iCagenda hat keine Exportfunktion). Auf der
Seite **Export / Import** erscheint dafür die Registerkarte **iCagenda-Migration** (nur für
Super User / `core.admin`, nur solange die iCagenda-Tabellen existieren). **Wichtig:** zuerst migrieren,
dann iCagenda deinstallieren – die Deinstallation löscht dessen Tabellen.
Den ganzen Umstieg (Vorbereitung, Menüpunkte, Suche, Weiterleitungen, Go-live) beschreibt die
[Umstiegs-Checkliste](umstieg-icagenda.md).

Die Seite bietet **Analysieren** (Trockenlauf, schreibt nichts, zeigt Zahlen und Hinweise) und
**Jetzt importieren**. Umwandlung:

- Ein iCagenda-Zeitraum (`period`) wird **ein** mehrtägiger Termin.
- Jedes zusätzliche Einzeldatum (`dates`), das nicht schon im Zeitraum liegt, wird ein
  eigener Termin (wie bei einer Tour mit „Als Kopie speichern“) und im Bericht unter
  „Bitte prüfen“ aufgeführt – sie teilen sich Ort und Beschreibung, falls die Termine an
  verschiedenen Orten stattfinden, bitte nacharbeiten.
- Uhrzeiten nur, wenn iCagenda sie anzeigen sollte (`displaytime`); sie sind Ortszeit und
  werden unverändert übernommen.
- Ort mit Name **und** Adresse → Veranstaltungsort (identische Orte werden zusammengefasst);
  Platzhalter wie „Online“, „Diverse“, „Youtube“ oder Orte ohne Adresse bleiben Freitext.
- Kurzbeschreibung → einleitender Absatz vor der Beschreibung (bei leerer Beschreibung allein).
- Website → Feld **Link** des Termins.
- „Veranstaltung abgesagt?“ samt eigenem Label → **Hinweis-Badge**: Der Label-Text entscheidet
  zwischen Abgesagt, Ausverkauft und Programmänderung (iCagenda-Betreiber nutzen das Feld als
  allgemeines Status-Badge). Sagt das Label mehr als der Standardtext („Abgesagt wg.
  Krankheit“), bleibt es als **Eigener Badge-Text** erhalten. Ein Label an einem nicht
  markierten Termin zeigt iCagenda selbst nicht an und wird deshalb ignoriert.
- Nicht übernommen: der Absage-Hinweistext (in den Echtdaten nie befüllt), Anmeldungen, Custom Fields, Features, Zugriffsebenen, Sprache,
  E-Mail/Telefon, Kartenkoordinaten, Kategoriefarben.

Der Import ist wiederholbar: Was schon übernommen wurde, merkt sich DinkyCal in der Tabelle
`#__dinkycal_migration_map` und überspringt es beim nächsten Lauf. Kategorien mit gleichem
Alias bzw. Orte mit gleichem Namen und gleicher Adresse werden wiederverwendet.

### Weiterleitungen der alten Adressen

Unter dem Bericht legt der Abschnitt **Weiterleitungen der alten iCagenda-Adressen** Einträge in der
Joomla-Komponente „Weiterleitungen“ an, die die alten Termin-Adressen mit **301** auf die neuen leiten:

- iCagenda-Adressen sind `[<Menüpfad>/]<ID>-<Alias>` und mit Datum `…/<JJJJ-MM-TT-HH-MM>`. Die neue Adresse wird
  aus dem importierten Termin gebildet (über `#__dinkycal_migration_map`); die Zeile mit Datum landet auf dem
  Termin, der diesen Tag enthält, die ohne Datum auf dem nächsten anstehenden Termin der Tour (sonst dem letzten).
- Die **Menüpfade** der alten Adressen (z. B. `kalender`, `/` für Adressen direkt hinter der Domain) sind mit
  den Menüpunkten von iCagenda vorbelegt und lassen sich ergänzen. Die neuen Adressen richten sich nach den
  DinkyCal-Menüpunkten, wie sie heißen, ist egal – deshalb den Schritt erst ausführen, wenn die Menüpunkte
  angelegt sind. Ist URL-Rewrite aus, stehen die Einträge mit `/index.php/…` (so waren die alten Adressen auch).
- Optional leitet ein alter Menüpfad selbst (`/kalender`) auf einen DinkyCal-Listenmenüpunkt, sofern DinkyCal ihn
  nicht schon bedient (z. B. weil der Menüpunkt auf DinkyCal umgestellt wurde).
- Das Plugin **System – Weiterleitung** muss aktiviert sein (der Abschnitt warnt sonst); die Einträge greifen
  nur, wenn die alte Adresse 404 liefert. Parameter der alten Listenansicht (`filter_category`, `filter_from`) werden
  nicht umgeleitet.
- Stimmen alte und neue Adresse zufällig überein (gleiche ID und gleicher Alias), entsteht keine Zeile, die
  Seite wird ja ausgeliefert. Der Bericht zählt außerdem alte Termine, deren Adresse schon einen anderen
  DinkyCal-Termin zeigt (gleiche ID und gleicher Alias, meist ein anderes Datum derselben Tour): dort kann keine
  Weiterleitung greifen.
- Wiederholbar: eigene Einträge werden aktualisiert (z. B. nach geänderten Menüpunkten), von Hand angelegte oder
  geänderte bleiben unberührt, eine vom Plugin gesammelte, noch leere Adresse wird ergänzt.

## Datumsformat

Komponenten → DinkyCal → Optionen → "Datumsformat" steuert einheitlich, wie
Termindaten im Backend und im Frontend (Terminliste, Detailansicht, Modul,
Content-Plugin) angezeigt werden.

**Keine Zeitzonen-Umrechnung**: Termine speichern Datum und Uhrzeit bewusst
als reine Kalenderwerte (z. B. "15.09.2026, 19:00"), nicht als UTC-Zeitpunkt.
Das entspricht der Realität einer Veranstaltung – eine Uhrzeit im
Programmheft ändert sich nicht, wenn ein Website-Besucher aus einer anderen
Zeitzone zugreift. Es gibt daher bewusst keine Zeitzonen-Einstellung; jede
Umrechnung würde die angezeigte Uhrzeit verfälschen.

## Karte: Position und Kartenbild am Veranstaltungsort

Am Ort (Komponenten → DinkyCal → Veranstaltungsorte):

1. Adresse eingeben und **Adresse suchen** klicken. Ungefähre Angaben genügen; bei mehreren Treffern wählen Sie einen aus.
   Die gewählte Adresse ersetzt die Eingabe im Adressfeld.
2. Mit einem Klick in die Karte den Marker setzen oder ihn verschieben. Das geht auch ohne Suche.
3. Den Ausschnitt zurechtschieben und **Als Kartenbild übernehmen** klicken, dann speichern.

Das Bild liegt unter `images/dinkycal/maps/`. Ein neues ersetzt das alte, mit dem Ort wird es gelöscht. Beim Zusammenführen
behält der bleibende Ort sein Bild. Eine Deinstallation lässt die Bilder liegen. Es ist so groß wie die Karte im Formular
(höchstens 800 × 450). Export und Import nehmen die Position mit, das Bild nur in einem ZIP mit Bildern. Übernommen wird beides
für neu angelegte Orte; vorhandene ändert der Import nicht.

**Auf der Website** zeigt die Terminseite das Bild mit „© OpenStreetMap“; Bild und Link führen zur Stelle des Markers auf
openstreetmap.org. Ohne Bild oder bei freier Adresse erscheint nur der Link. Nach dem Update von einer Version vor 1.8.0 gibt es
deshalb zunächst überall nur den Link, bis am jeweiligen Ort ein Bild übernommen ist.

**Optionen** (Komponenten-Optionen): Die Adresssuche lässt sich abschalten oder auf einen anderen Dienst umstellen, der die
Schnittstelle von Nominatim spricht (nur `https://`).

## Datenschutz (Karte)

Beim Aufruf einer Terminseite gehen keine Anfragen an Dritte; erst wer dem Link folgt, überträgt Daten an openstreetmap.org. Ein
Hinweistext steht unter dem Link. Im Backend lädt der Browser der Redaktion Kartenkacheln von OpenStreetMap und fragt bei
**Adresse suchen** den Suchdienst. Leaflet liefert DinkyCal selbst aus. Die Nutzungsregeln der Dienste einzuhalten, liegt beim
Betreiber der Website; Nominatim erlaubt höchstens eine Anfrage pro Sekunde über alle Nutzer.

## Updates

Das Paket meldet sich beim Update-Server `https://www.the-loom.de/extensions/dinkycal/update.xml` an.
„Erweiterungen → Aktualisieren → Auf Updates prüfen" findet neue Versionen und installiert sie als Ganzes
(Komponente, Modul und beide Plugins). Die Datenbank wird dabei über die Update-Skripte in
`admin/sql/updates/mysql/` mitgezogen. Der Feed prüft Joomla-6 und PHP 8.3 als Mindestvoraussetzung und
liefert Prüfsummen (SHA-256/384/512) für den Download mit.
