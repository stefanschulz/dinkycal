# Umstieg von iCagenda auf DinkyCal J! – Checkliste

Für eine Website, auf der iCagenda läuft und durch DinkyCal ersetzt wird. Die Schritte stehen in der
Reihenfolge, in der sie sich bewährt haben; die Details zu Migration und Weiterleitungen stehen in
[installation.md](installation.md#migration-aus-icagenda). Wer kann, probiert alles zuerst auf einer Kopie
(Staging) durch und wiederholt es dann live.

**Eckpunkte:** iCagenda bleibt bis ganz zuletzt installiert (die Migration liest seine Tabellen). Die neuen
Adressen richten sich nach den DinkyCal-Menüpunkten, die Weiterleitungen werden deshalb erst danach erzeugt.

## 1. Vorbereitung

- [ ] **Sicherung** von Datenbank und Dateien.
- [ ] **Bestandsaufnahme der alten Adressen** (hier später für die Weiterleitungen und die Kontrolle):
  - Menüpunkte von iCagenda: Menüpfad notieren (z. B. `kalender`), und ob einer auf der **Startseite** liegt
    (dann stehen die Termin-Adressen direkt hinter der Domain, `/407-name`).
  - Zwei, drei echte Beispiel-Adressen aus dem Browser: ein Termin, ein Termin mit Datum
    (`…/402-name/2026-10-13-19-15`), die Liste.
  - Wo sonst iCagenda steckt: **Module** (z. B. „Terminliste“ in der Seitenleiste), Menüpunkte in anderen
    Menüs, **Template** (CSS/JS, das auf iCagenda-Klassen zielt, z. B. `body.com_icagenda`), Links in
    Artikeln, Newslettern und sozialen Netzwerken.
  - Wird der **Kalender abonniert** (iCal-Feed von iCagenda, Terminseiten in externen Kalendern)? DinkyCal
    exportiert .ics-Dateien, bietet aber noch keinen abonnierbaren Feed; solche Abos brechen.
- [ ] Anzahl der Termine in iCagenda notieren (für den Abgleich nach dem Import).
- [ ] Was iCagenda kann und DinkyCal bewusst nicht: Anmeldungen, Terminerfassung im Frontend,
  wiederkehrende Termine, Custom Fields und Features werden nicht übernommen (Liste in
  [installation.md](installation.md#migration-aus-icagenda)). Wird etwas davon genutzt, vorher klären.

## 2. DinkyCal installieren

- [ ] `pkg_dinkycal-<Version>.zip` über Erweiterungen → Verwalten → Hochladen & installieren.
- [ ] Plugins veröffentlichen: **Content – DinkyCal** (Tags in Artikeln), **Smart Search – DinkyCal** und
  **System – Weiterleitung** (ohne dieses greifen die späteren Weiterleitungen nicht).
- [ ] Textfilter unter System → Globale Konfiguration prüfen (siehe [installation.md](installation.md#nach-der-installation)).

## 3. Termine übernehmen

- [ ] DinkyCal → Export / Import → Reiter **iCagenda-Migration** → **Analysieren** (schreibt nichts).
- [ ] Bericht und Hinweise unter „Bitte prüfen“ lesen: Termine mit mehreren Daten, Lücken im Zeitraum,
  verworfene Adressen und Links, Termine ohne Datum.
- [ ] **Jetzt importieren.** Der Import lässt sich wiederholen, falls in iCagenda noch Termine dazukommen.
- [ ] Stichproben im Backend und im Frontend: Anzahl gegen die Bestandsaufnahme, Datum und Uhrzeit, Orte
  (Veranstaltungsort oder Freitext), Hinweis-Badges (abgesagt/ausverkauft), Bilder.
- [ ] Kategorien nachbearbeiten (Reihenfolge, Texte); Touren mit unterschiedlichen Orten je Termin
  nacharbeiten (die Termine teilen sich zunächst Ort und Beschreibung).

## 4. Menüpunkte und Module

- [ ] **Menüpunkt für die Terminliste** anlegen („Terminliste“ oder „nach Kategorie“); Archiv-Menüpunkt,
  Suchformular und Monatsgruppierung nach Bedarf einstellen.
- [ ] Soll der neue Menüpunkt den **gleichen Pfad** wie der alte bekommen (`kalender`), den iCagenda-Menüpunkt
  vorher umbenennen oder auf den Menüpunkttyp DinkyCal umstellen: Joomla erlaubt den Alias nur einmal.
  Der alte Pfad ist ohnehin in der Bestandsaufnahme notiert.
- [ ] Startseite: **Modul „DinkyCal Termine“** statt des iCagenda-Moduls einrichten (Position, Kategorie,
  Anzahl, Anstehend/Archiv); das alte Modul unveröffentlichen.
- [ ] Artikel, die Termine einbinden: `{dinkycal …}`-Tags statt der alten Einbindung
  (siehe [installation.md](installation.md#content-plugin-tags)).
- [ ] **Template** an das neue Markup anpassen (Klassen `dinkycal-…` statt `ic-…`, `body.com_dinkycal`).

## 5. Suche

- [ ] iCagenda-Smart-Search-Plugin deaktivieren, danach den Index neu aufbauen
  (Smart Search → Index → Löschen, dann Indizieren; oder `php cli/joomla.php finder:index`). Das räumt auch
  Treffer auf alte iCagenda-Adressen weg.
- [ ] Eine Suche nach einem Terminnamen: der Treffer muss auf die neue Adresse zeigen.

## 6. Weiterleitungen der alten Adressen

- [ ] Plugin **System – Weiterleitung** ist aktiv (Warnung im Abschnitt beachten).
- [ ] Abschnitt **Weiterleitungen der alten iCagenda-Adressen** im Reiter iCagenda-Migration:
  - Menüpfade der alten Adressen prüfen, `/` ergänzen, wenn Termin-Adressen direkt hinter der Domain standen.
  - Optional ein Listenziel für den alten Menüpfad wählen (nur nötig, wenn er nicht schon von DinkyCal bedient wird).
  - **Weiterleitungen analysieren**, dann **erzeugen**.
- [ ] Stichprobe mit den Beispiel-Adressen aus der Bestandsaufnahme (Termin, Termin mit Datum, Tour ohne Datum):
  jeweils 301 auf die richtige neue Seite. Eine Adresse, die es nie gab, muss 404 liefern.
- [ ] Änderten sich später die Menüpunkte (andere Pfade), den Schritt wiederholen: die Einträge werden angepasst.

## 7. Abschlusskontrolle vor dem Go-live

- [ ] Liste, Detailseite, Tourseite („Weitere Termine dieser Tour“), Filter und Blättern, Karte.
- [ ] Startseite und Seitenleiste zeigen die nächsten Termine.
- [ ] Suche (siehe oben) und – falls genutzt – der iCal-Export aus DinkyCal (Export / Import → Kalenderdatei).
- [ ] Die Termin-Adressen sind die schönen (`/kalender/<ID>-<Name>`), die Seite setzt den Canonical-Link.
- [ ] Datenschutzerklärung: DinkyCal bindet eine OpenStreetMap-Karte ein und fragt Adressen bei Nominatim ab
  (siehe [installation.md](installation.md#datenschutz-karte)).
- [ ] Vor dem Löschen von iCagenda noch einmal eine **DinkyCal-Sicherung**: Export / Import → Archiv
  (JSON, ggf. mit Bildern).

## 8. iCagenda entfernen

- [ ] Erst jetzt iCagenda deinstallieren. Das löscht dessen Tabellen: Analyse, Import und das Erzeugen der
  Weiterleitungen sind danach nicht mehr möglich. Die schon angelegten Weiterleitungen bleiben bestehen (sie
  liegen in der Joomla-Komponente „Weiterleitungen“).
- [ ] Reste aufräumen: unveröffentlichte iCagenda-Module und -Menüpunkte, alte CSS-Regeln im Template.

## 9. Nach dem Go-live

- [ ] In den ersten Tagen die **Weiterleitungen** ansehen (Komponenten → Weiterleitungen): das Plugin sammelt
  dort die aufgerufenen, aber unbekannten Adressen ohne Ziel. Fehlt für eine echte alte Adresse ein Eintrag,
  das Ziel dort von Hand eintragen und veröffentlichen.
- [ ] Search Console/Webmaster-Werkzeuge: neue Adressen einreichen, Fehlerberichte (404) beobachten.
- [ ] Die Weiterleitungen mindestens ein Jahr stehen lassen, danach nach Aufrufen (Spalte „Treffer“) entscheiden.

## Konkreter Ablauf für empulsiv.de (Probe vom 2026-10-11)

**Stand 2026-10-12:** Umstieg auf der Live-Seite durchgeführt (DinkyCal 1.3.0: 530 Termine importiert, 2.199 Weiterleitungen,
Suche neu indiziert; beim Indizieren im Backend gab der Hoster ein 504, gelöst per SSH `finder:index`). Offen: **iCagenda
deinstallieren** (Nutzer, nach ein paar Tagen Beobachtung; vorher DinkyCal-Archiv exportieren, Akeeba-Backup, gesammelte 404 unter
Komponenten → Weiterleitungen ansehen) und das Aufräumen der alten iCagenda-Reste im Template.

Aus der Probe mit einer wiederhergestellten Kopie der Live-Seite (Akeeba-Backup vom 10.10.2026, Joomla 6.1.4,
DinkyCal 1.3.0; Aufbau siehe [../.docker/rehearsal/README.md](../.docker/rehearsal/README.md)). Zahlen und
Menüpunkt-Nummern ändern sich mit dem Stand der Live-Seite; sie stehen hier zum Abgleich, nicht zum Abtippen.

**Ausgangslage:** Menüpunkte `startseite` (Startseite, `/`) und `kalender` (`/kalender`), beide „iCagenda Terminliste“ im
Hauptmenü; alte Termin-Adressen `/<ID>-<Alias>` und `/kalender/<ID>-<Alias>`, jeweils auch mit `/<JJJJ-MM-TT-HH-MM>`.
Modul „Kommende Events“ (iCagenda, Position `left`, nur auf einzelnen Seiten zugewiesen). Smart-Search-Plugin von iCagenda
aktiv. Keine Artikel mit iCagenda-Einbindung. URL-Rewrite ist an (Adressen ohne `index.php`).

**Zeitplan:** Alles bis einschließlich Analyse und Import (Schritt 1–3) läuft unsichtbar neben iCagenda und kann jederzeit
stattfinden. Die Umschaltung (Menüpunkte, Modul, Suche, Weiterleitungen) in einem Rutsch erledigen, am besten in einem
ruhigen Zeitfenster; in dieser Zeit die Seite auf „Offline“ stellen (System → Globale Konfiguration → Site → Offline), damit
niemand und kein Suchmaschinen-Roboter halb umgestellte Adressen sieht (der angemeldete Admin sieht die Seite trotzdem).

### Vor dem Fenster (online)

- [ ] **Akeeba-Backup** der Live-Seite (Dateien und Datenbank); Datei an einen sicheren Ort.
- [ ] **Template** auf die Version mit den DinkyCal-Klassen aktualisieren (in der Probe 0.6.0) und prüfen, dass die Seite
  mit iCagenda weiter normal aussieht. Cache leeren.
- [ ] `pkg_dinkycal-<aktuelle Version>.zip` installieren (System → Erweiterungen → Installieren; in der Probe 1.3.0).
- [ ] Plugins veröffentlichen: **Content – DinkyCal**, **Smart Search – DinkyCal**, **System – Weiterleitung**.
- [ ] Komponenten → DinkyCal → Export / Import → **iCagenda-Migration** → **Analysieren** und die Hinweise lesen. In der Probe:
  407 iCagenda-Termine → 530 DinkyCal-Termine (124 aus zusätzlichen Einzeldaten, 19 Touren mit zusammen 142 Terminen),
  9 Kategorien, 267 Orte, 37 Termine nur mit Freitext-Ort, 16/2/1 Hinweise (abgesagt/ausverkauft/Programmänderung),
  0 übersprungen. Hinweise: 9× „Youtube“ ohne Adresse (gewollt), 19× mehrere Daten (Orte der Tourtermine prüfen),
  1× Endzeit verworfen (GALAXOS: iCagenda kennt nur **eine** Endzeit je Termin).
- [ ] **Jetzt importieren.** Danach die Stichproben: 530 Termine (525 veröffentlicht, 4 unveröffentlicht, 1 Papierkorb), Madis Live
  Tour = 12 Termine mit „Tour (12)“, Hinweise, ein Termin mit Bild, die Youtube-Termine ohne Karte.
- [ ] Touren über mehrere Städte: den Ort der einzelnen Termine nachziehen (alle Daten haben zunächst den Ort des
  iCagenda-Termins); die Endzeit von GALAXOS (Circumpolar und Surround 12.1, 06.09.) nachtragen, falls es eine gibt.

### Im Wartungsfenster (Seite offline)

- [ ] **Menüpunkt `kalender`** (Menüs → Hauptmenü): Menüpunkt-Typ → DinkyCal → Terminliste. Alias und Seiten-CSS-Klasse `kalender`
  bleiben. Optionen: anstehend, Suchformular **ja**, Nach Monat gruppieren **ja**, Termine pro Seite 0 (Systemstandard),
  Seitenblätterung **ja**, Details-Link **ja**, Bild nach Template-Bedarf.
- [ ] **Menüpunkt `startseite`:** ebenso Terminliste; Termine pro Seite **10**, Seitenblätterung **nein**, Suchformular **nein**,
  „Seitenüberschrift anzeigen“ **nein** (ab DinkyCal 1.2.1 wirksam), Details-Link **ja**. Startseite und CSS-Klasse nicht ändern.
- [ ] **Modul:** neues Modul „DinkyCal Termine“ (Titel „Kommende Events“, Position `left`, Anzahl 10, anstehend) mit **denselben**
  Seiten-Zuweisungen wie das iCagenda-Modul; das alte Modul unveröffentlichen. Das zweite Modul „Kommende Events“
  (Artikelmodul, Position `right`) prüfen. Übriggebliebenes leeres Modul „DinkyCal Termine“ löschen.
- [ ] **Suche:** Plugin „Smart Search – iCagenda“ deaktivieren, Intelligente Suche → Index → **Index leeren** → **Indizieren**
  (2.509 Einträge in der Probe, dauert einige Minuten). Probe: „Madis“, „Stromspiesser“ – Treffer müssen auf
  `/kalender/<ID>-<Alias>` zeigen.
- [ ] **Weiterleitungen:** Abschnitt „Weiterleitungen der alten iCagenda-Adressen“. Menüpfade **von Hand** eintragen (die Menüpunkte sind
  jetzt DinkyCal und werden nicht mehr erkannt), zwei Zeilen:

  ```
  /
  kalender
  ```

  Ziel für alte Listen-Adressen: „Keine Weiterleitung für Listen“ (beide Pfade bedient DinkyCal selbst). **Analysieren**, dann
  **erzeugen**. In der Probe: 671 Adressen ohne Datum, 1.528 mit Datum, 133 „alt = neu“ (keine Zeile), 5 Termine ohne
  veröffentlichten Termin (4 unveröffentlicht, 1 Papierkorb), 2.199 neu angelegt. Alle landen auf `/kalender/<ID>-<Alias>`.
- [ ] **Kontrolle der Weiterleitungen** (Seite noch offline, als Admin angemeldet oder über einen zweiten Weg):
  `/402-madis-live-tour-2026/2026-10-13-19-15`, `/kalender/395-dub-spencer-trance-hill-im-bahnhof-langendreer/2026-10-17-20-00`
  und `/407-stromspiesser-xxi` müssen mit 301 auf eine `/kalender/…`-Adresse mit 200 führen, eine unbekannte ID wie
  `/kalender/9999-nichts` gibt 404. 135 der Weiterleitungen geben kein 301, sondern 200 (die Seite wird selbst ausgeliefert,
  weil ID und Alias zufällig übereinstimmen); das ist gewollt.
- [ ] **Cache leeren** (Joomla und ggf. Server-/CDN-Cache), Abschlusskontrolle aus Schritt 7, dann die Seite wieder **online** schalten.

### Danach

- [ ] Die Seite eine Weile beobachten: Komponenten → Weiterleitungen (gesammelte 404-Adressen ohne Ziel), Search Console.
- [ ] Wenn alles passt: **DinkyCal-Archiv exportieren**, noch ein Akeeba-Backup, dann **iCagenda deinstallieren** (Paket „iCagenda“ samt
  Sprachpaket). In der Probe zusätzlich aufgeräumt: unveröffentlichte iCagenda-Module, alte iCagenda-CSS im Template.
- [ ] Update-Server: DinkyCal meldet sich bei `https://www.the-loom.de/extensions/dinkycal/update.xml`; neue Versionen
  über „Erweiterungen → Aktualisieren“.

## Zurück zum alten Stand

Solange iCagenda installiert ist, lässt sich der Umstieg ohne Datenverlust zurücknehmen: DinkyCal-Menüpunkte
und -Module deaktivieren, die iCagenda-Menüpunkte und -Module wieder veröffentlichen, die erzeugten
Weiterleitungen in der Joomla-Weiterleitung deaktivieren. Nach der Deinstallation von iCagenda hilft nur noch
die Sicherung aus Schritt 1.
