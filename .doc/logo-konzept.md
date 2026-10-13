# DinkyCal J! – Logo und Marke

Stand: 2026-10-11
Status: Entschieden (Variante A), eingebunden

## Das Ergebnis

| Datei | Zweck |
|---|---|
| [`.design/logo.svg`](../.design/logo.svg) | Vollversion: Graphit-Quadrat mit Ringbuch-Kalender, Tage-Kästchen und Ereignisbalken |
| [`.design/mark.svg`](../.design/mark.svg) | Marke: nur die Silhouette (Kalenderblatt mit Kopfschlitz und zwei Ringen), einfarbig `currentColor`, für kleine Kontexte |

Die Master liegen in `.design/`; in die Extension kopiert (`extension/com_dinkycal/media/images/`):
Änderungen immer in `.design/` machen und von dort in `media/images/` übernehmen. Das Logo ist in Affinity
Designer nachgearbeitet ([`.design/logo.af`](../.design/logo.af) ist die Quelle, `logo.svg` der Export im
1080er-Raster mit 5 % Rand wie bei den Geschwister-Extensions); die Marke blieb unverändert so, wie sie hier gebaut wurde.

Das Logo folgt dem Stil der übrigen Dinky-Erweiterungen (Graphit `#1b232c` als Fläche, Amber `#e0a13d` als
einzige Akzentfarbe, abgerundetes Quadrat, durchgehend runde Linienenden, ein einziges Piktogramm ohne
Schriftzug). Der Rahmen um den Titelbalken ist bewusst kräftig (3 von 100 Einheiten), damit er auch bei
kleiner Darstellung nicht verschwindet. Die Marke lässt Tage und Balken weg: Bei 16 Pixel wäre davon nichts
mehr erkennbar, übrig bleiben Blatt, Kopfschlitz und Ringe (Ringe und Rand mindestens 8 von 100 Einheiten).

## Wo es eingebunden ist

- **Werkzeugleisten-Titel** aller DinkyCal-Seiten im Backend: `ToolbarHelper::title(..., 'dinkycal')` über
  `BrandTitleTrait`; die Klasse `.icon-dinkycal` (`media/css/admin.css`) nimmt `mark.svg` als Maske und färbt es
  mit der Textfarbe – richtig in Atums Hell- und Dunkelmodus.
- **Erweiterungs-Icon** (`<icon>` im Manifest): `media/com_dinkycal/images/logo.svg`.
- **Seitenmenü** des Backends: ein Font-Awesome-Symbol (`fa-calendar-days`) wie bei den Geschwister-Extensions;
  eine eigene Grafik dort bräuchte globales CSS auf jeder Backend-Seite.

## Verworfene Entwürfe

Die ersten drei Konzepte (Ringbuch mit Punkt, Mini-Monatsraster, Termin-Pin) und die zweite Runde (B D-Kalender,
C Abreißblatt, D Blätterstapel) liegen als SVG in [`logo/entwuerfe/`](logo/entwuerfe/). Gründe: Der Punkt in
Konzept 1 war nicht verständlich, das Raster von 2 wirkte wie Tic-Tac-Toe, der Termin-Pin (3) überzeugte nicht.
Von den neuen Entwürfen gewann A (Ringbuch mit Tagen und Ereignisbalken) wegen Eindeutigkeit und Skalierbarkeit.

## Vergleich mit anderen Joomla-Kalender-/Event-Erweiterungen (aktuelles Logo, Variante A)

Am 2026-10-11 in der Joomla! Extensions Directory (Kategorie „Events") und auf den Herstellerseiten per
Screenshot verglichen (die Bilder wurden nur angesehen, nicht heruntergeladen). Wo die JED-Seite kein richtiges
Logo zeigt, gilt das Bild der Herstellerseite: [jevents.net](https://www.jevents.net/),
[joomla.digital-peak.com](https://joomla.digital-peak.com/extensions),
[joomlaeventmanager.net](https://www.joomlaeventmanager.net/). Das aktuelle Logo ist der flache,
zweifarbige Ringbuch-Kalender in Graphit und Amber mit Titelbalken, sechs Tage-Kästchen und einem
Ereignisbalken.

| Extension | Was die Erweiterungsseite als Bild zeigt | Nähe zum aktuellen Logo |
|---|---|---|
| [EventBooking](https://extensions.joomla.org/extension/event-booking/) | Türkises Banner; weißer Kreis mit flachem Monolinien-Kalender (zwei Ringösen, Kopfband, Punktraster) und weißer Wortmarke | **Hoch im Motiv** – gleiche Bausteine (Ringe, Kopfband, Raster), aber Linienzeichnung, Kreis und Türkis statt gefüllter Fläche, Quadrat und Graphit/Amber |
| [JEvents](https://extensions.joomla.org/extension/jevents/) | Kein einheitliches Logo. JED-Seite: illustrierter Stapel aus drei Kalenderblättern (blau mit Raster und weißem Haken, dahinter rot und grün) mit Ringen und großer Wortmarke. jevents.net: im Kopf dasselbe Motiv klein neben der Wortmarke; die Karte „JEvents Component" zeigt stattdessen ein graues Monolinien-Symbol (Rechteck, zwei Ringe, Kopflinie) | **Mittel bis hoch** – das nächstliegende Bild, das graue Karten-Symbol, ist das nackte Ringbuch-Motiv; die Illustration ist bunt und mit Stapel/Haken |
| [VJ Calendar](https://extensions.joomla.org/extension/vj-calendar/) | Fotorealistischer 3D-Abreißkalender („12", Ringe, Raster) aus einer Kiste | **Mittel** – gleiches Grundmotiv, ganz andere Ausführung (glänzend, 3D) |
| [iCagenda](https://extensions.joomla.org/extension/icagenda/) | Rotes „!C" mit Kalender-Uhr-Symbol auf dunklem Smartphone-Rahmen, schwarz-rot gepunktet | **Gering im Motiv**, aber beide Marken sitzen auf dunklem Grund; Akzent Rot gegen Amber, Lettermark gegen Piktogramm |
| [DPCalendar](https://extensions.joomla.org/extension/dpcalendar/) | JED: nur Geräte-Screenshots. Herstellerseite: cyanblaues Linien-Symbol – Rahmen mit Kopfband und Gitter aus Zellen, **ohne Ringe**, wirkt eher wie Tabelle/Taschenrechner als Kalender | **Mittel in der Struktur** (Kopfband plus Zellraster wie das aktuelle Logo), aber Linie/Cyan/ohne Ringe gegen Fläche/Amber/mit Ringen |
| [JEM](https://extensions.joomla.org/extension/jem/) | JED: nur Screenshot. Herstellerseite: orange Wortmarke „JEM" in gesperrten, punktierten Buchstaben mit Zusatz „An Event Manager for Joomla!" – **keine Bildmarke** | Keine in der Form; **Orange** wie bei Calendar Planner |
| [JomEvents / OneCore](https://extensions.joomla.org/extension/jomevents/) | Mehrfarbiger Wirbel aus Figuren („OneCore Events"), daneben ein kleines rotes Icon | Keine |
| [Calendar Planner](https://extensions.joomla.org/extension/calendar-planner/) | Orangefarbene isometrische Blöcke zu einer abstrakten Form, kleingeschriebene Wortmarke | Keine in der Form; **ähnlicher Farbton** (Orange gegen Amber), aber kein Kalendermotiv |

**Einordnung des aktuellen Logos:**

- Das Ringbuch-Motiv (zwei Ringe, Kopfband, Raster) ist in dieser Kategorie der **Standardgriff**: EventBooking,
  JEvents und VJ Calendar nutzen es, nur illustrativ, linienhaft oder in 3D. Das ändert sich mit dem aktuellen
  Entwurf nicht – er ist motivisch kein Alleinstellungsmerkmal.
- Was **abgrenzt**: die Ausführung. Gefüllte Fläche in Amber auf Graphit mit abgerundetem Quadrat findet sich bei
  keinem der geprüften Produkte; Orange nutzen JEM (nur als Wortmarke) und Calendar Planner (abstrakte Blöcke,
  kein Kalendermotiv) – Amber auf Graphit liegt davon klar abgesetzt.
- **Die Ringe sind wichtig:** Das Symbol von DPCalendar (Kopfband plus Zellraster, ohne Ringe) liest sich laut Urteil
  als Tabelle bzw. Taschenrechner. Das aktuelle Logo hat denselben Bauplan aus Kopfband und Zellen, bleibt aber durch
  die zwei Ringe und den Ereignisbalken als Kalender erkennbar. Die Marke ist davon nicht berührt (keine Zellen).
  Zusätzlich unterscheiden der Ereignisbalken und die einzelnen Tage-Kästchen das Logo vom Punktraster von
  EventBooking (die Marke dagegen, ohne Tage und Balken, ist der nackte Standard-Kalender mit Kopfschlitz).
- **Verwechslungsgefahr** besteht mit keinem Produkt: Am nächsten kommt EventBooking im Aufbau, aber Kreis/Türkis/
  Linien gegen Quadrat/Graphit/Fläche sind auf den ersten Blick verschieden; iCagenda – das Produkt, das DinkyCal
  ablöst – bleibt durch Lettermark und Rot klar getrennt.
- Zu den verworfenen Entwürfen: Der Blätterstapel (D) ist weniger eigenständig als gedacht, denn JEvents zeigt
  ebenfalls einen Kalenderblätter-Stapel. Das D-Kalenderblatt (B) hat in keinem geprüften Produkt eine Entsprechung.
