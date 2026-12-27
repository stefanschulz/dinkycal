# Plan 1.8.0: Kartenbild statt eingebetteter Karte

Behebt zwei Funde der Prüfung von 1.7.4: die Adresssuche gegen die Nominatim-Regeln und die Karte, die ohne Einwilligung lud. Stand: umgesetzt für 1.8.0. Das Austauschformat bleibt darin unverändert.

## Ziel

- Besucher lösen keine Anfrage an Dritte aus: Sie sehen ein gespeichertes Bild von der eigenen Website.
- Keine Suche beim Tippen und keine automatische Abfrage mehr.
- Der Suchdienst lässt sich ohne Update abschalten oder wechseln.

## Ablauf im Backend (am Ort)

1. Adresse eingeben, Knopf „Adresse suchen“ (Nominatim, eine Anfrage je Klick). Ungefähre Angaben genügen; bei mehreren Treffern
   auswählen.
2. Karte schieben und zoomen; ein Klick in die Karte setzt den Marker. So geht es auch ohne passenden Treffer.
3. Knopf „Als Kartenbild übernehmen“: Der Browser setzt das Bild aus den gerade angezeigten Kacheln zusammen (mit Marker und
   „© OpenStreetMap“). Bild, Position und Zoomstufe werden am Ort gespeichert; beim erneuten Öffnen wird nicht wieder gesucht.

## Ablage der Bilder

- `images/dinkycal/maps/venue-<ID>-<kurzer Prüfwert>.jpg`; in der Datenbank steht nur der Pfad. Unter `images/` bleiben die Bilder bei
  Updates erhalten und sind im Medien-Manager sichtbar.
- Ein neues Bild bekommt einen neuen Namen, das alte wird gelöscht. Wird der Ort gelöscht, verschwindet auch sein Bild; beim
  Zusammenführen bleibt das Bild des behaltenen Ortes. Beim Deinstallieren bleiben die Bilder liegen.
- Fehlt die Datei (etwa im Medien-Manager gelöscht oder umbenannt), zeigt die Website nur den Link.

## Website

- Kartenbild mit „© OpenStreetMap“, verlinkt auf <https://www.openstreetmap.org/copyright>.
- Ein Klick auf das Bild führt zu openstreetmap.org an die Position des Markers (mit Hinweis). Die Karte wird nicht eingebettet.
- Ohne Bild (auch bei freier Adresse am Termin): nur der Link, der dort nach der Adresse sucht.

## Entfällt

Leaflet und OpenStreetMap im Frontend, `event-map.js`, die Vorschlagsliste beim Tippen, die Abfrage beim Öffnen der Formulare.
Photon und eine Einstellung zum Laden der Karte werden nicht gebraucht.

## Schritte (je ein Commit, erst ein fehlschlagender Test; JavaScript im Browser prüfen)

1. **Vorab-Test (erledigt, 2026-12-26):** Der Browser darf die OSM-Kacheln in ein Bild übernehmen. In der Dev-Instanz (eingebauter
   Chromium) wurden 6 Kacheln mit `crossOrigin: 'anonymous'` geladen und als JPEG (600 × 300, rund 58 KB) exportiert. Die Kachelebene
   braucht diese Option von Anfang an; aus ohne sie geladenen Kacheln lässt sich nichts exportieren.
2. **Datenbank:** Kartenbild, `lat`, `lon`, Zoom an den Orten; `install.mysql.sql` und Update-Skript.
3. **Backend:** `address-map.js` auf den Suchknopf und den Marker-Klick umbauen; Option für die Dienst-Adresse (leer = aus).
4. **Bild übernehmen:** Upload mit Token, Rechten und Prüfung von Typ und Größe; altes Bild ersetzen.
5. **Frontend:** `default_map.php` zeigt Bild und Link.
6. **Leaflet ausliefern** statt cdnjs (nur Backend, Lizenzhinweis beilegen); Kacheln von `tile.openstreetmap.org` ohne `{s}`.
7. **Texte:** Datenschutzhinweis, `installation.md`, `feature-uebersicht.md`, Changelog mit Sätzen für Anwender.

## Noch offen (beim Umsetzen klären)

- **Austauschformat:** Position und Kartenbild als freiwillige Felder am Ort? Vorschlag: ja, mit DinkyCal WP abstimmen.
- **Termine mit freier Adresse:** vorerst nur der Link; wer ein Bild will, legt einen Ort an.
- **Vorhandene Orte:** Bild je Ort einmal mit dem Knopf erzeugen; bis dahin steht dort der Link.

## Einschätzung zu den Richtlinien

Die [Kachel-Richtlinie](https://operations.osmfoundation.org/policies/tiles/) verbietet vorsorgliches Laden von Kacheln, die niemand
ansieht. Deshalb wird nichts automatisch oder über einen ferngesteuerten Browser erzeugt, sondern nur aus der angesehenen Karte.
Den Fall „angesehene Karte als Bild speichern“ regelt sie nicht ausdrücklich; das ist unsere Auslegung, keine Rechtsberatung.
