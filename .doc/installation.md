# DinkyCal – Installation

Richtet sich an Admins, die die fertig gebauten Erweiterungs-ZIPs auf einer
echten Joomla-6-Site installieren (nicht an die Docker-Entwicklungsumgebung –
dafür siehe [../.docker/README.md](../.docker/README.md)).

## Voraussetzungen

- Joomla 6.x
- MySQL/MariaDB (die einzige aktuell unterstützte Datenbank, siehe
  `sql/install.mysql.sql`)

## Installationsreihenfolge

`mod_dinkycal` und `plg_content_dinkycal` greifen auf Modelle von
`com_dinkycal` zurück, daher zuerst die Komponente installieren:

1. **`com_dinkycal.zip`** – Erweiterungen → Verwalten → Hochladen & installieren.
   Legt die Datenbanktabellen an und richtet die Backend-Menüpunkte
   "Termine"/"Kategorien" ein.
2. **`mod_dinkycal.zip`** (optional) – nur nötig, wenn Terminlisten in
   Modulpositionen angezeigt werden sollen.
3. **`plg_content_dinkycal.zip`** (optional) – nur nötig, wenn
   `{dinkycal ...}`-Tags in Artikeln/Custom Fields verwendet werden sollen.

## Nach der Installation

- **Content-Plugin aktivieren**: Plugins werden von Joomla nach der
  Installation standardmäßig **deaktiviert** angelegt. Unter
  System → Plugins → "Content - DinkyCal" suchen und veröffentlichen –
  ohne das bleiben `{dinkycal ...}`-Tags im Artikeltext unverändert stehen.
- **Kategorien anlegen**: Unter Komponenten → DinkyCal → Kategorien
  mindestens eine Kategorie anlegen, bevor Termine erfasst werden (ein
  Termin kann auch ohne Kategorie angelegt werden).
- **Menüpunkt für die Terminliste**: Menüs → (Menü) → Neu → Menüpunkttyp
  "Terminliste" bzw. "Terminliste nach Kategorie" wählen, um die
  Frontend-Übersicht öffentlich erreichbar zu machen.

## Modul `mod_dinkycal` einrichten

Module → Neu → "DinkyCal Events" (bzw. "DinkyCal Termine" auf Deutsch).
Relevante Parameter: Kategorie-Filter, "Anzeigen" (anstehend/vergangen/
globaler Standard, siehe Archiv-Abschnitt unten), Anzahl Termine, Zeitraum
in Tagen (0 = kein Limit, nur bei "anstehend" wirksam), sowie Sichtbarkeit
von Datum/Kategorie/Ort.

## Content-Plugin-Tags

In einem Artikeltext oder einem Textarea-Custom-Field:

- `{dinkycal id=12}` – zeigt Termin mit ID 12 als kompakte Karte.
- `{dinkycal category=5 limit=3}` – zeigt bis zu 3 anstehende Termine der
  Kategorie mit ID 5 (Kategorie weglassen = alle Kategorien).
- `{dinkycal category=5 limit=3 scope=past}` – dieselbe Mini-Liste, aber aus
  dem Termin-Archiv (`scope=upcoming` explizit für anstehend, weglassen =
  globaler Standard, siehe unten).

Eine nicht gefundene oder unveröffentlichte ID sowie eine Kategorie ohne
Termine lassen den Tag stillschweigend verschwinden (kein Fehler).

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

## Datenschutz (Karte)

Die Detailansicht bindet bei gepflegter Adresse eine Leaflet/OpenStreetMap-
Karte ein und fragt die Adresse beim Nominatim-Geokodierungsdienst ab –
beide sind externe Drittanbieter-Requests, die die IP-Adresse des Besuchers
erhalten. Ein entsprechender Hinweistext wird automatisch unter der Karte
angezeigt; je nach Region kann eine Erwähnung in der Datenschutzerklärung
der Website erforderlich sein.

## Updates

Alle drei Erweiterungen deklarieren bereits einen `<updateservers>`-Eintrag
für die automatische Update-Prüfung im Erweiterungsmanager, dieser zeigt
aber aktuell auf eine Platzhalter-URL (noch kein Update-Feed gehostet) –
"Auf Updates prüfen" meldet daher vorerst nur einen Abruffehler, das
Ergebnis kann ignoriert werden. Siehe
[update-feed-template.xml](update-feed-template.xml) für das Feed-Format,
das später unter der echten URL bereitgestellt werden muss.
