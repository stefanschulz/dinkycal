# Umstieg von iCagenda auf DinkyCal – Checkliste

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

## Zurück zum alten Stand

Solange iCagenda installiert ist, lässt sich der Umstieg ohne Datenverlust zurücknehmen: DinkyCal-Menüpunkte
und -Module deaktivieren, die iCagenda-Menüpunkte und -Module wieder veröffentlichen, die erzeugten
Weiterleitungen in der Joomla-Weiterleitung deaktivieren. Nach der Deinstallation von iCagenda hilft nur noch
die Sicherung aus Schritt 1.
