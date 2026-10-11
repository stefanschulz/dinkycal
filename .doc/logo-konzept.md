# DinkyCal – Logo und Marke

Stand: 2026-10-11
Status: Entschieden (Variante A), eingebunden

## Das Ergebnis

| Datei | Zweck |
|---|---|
| [`.design/logo.svg`](../.design/logo.svg) | Vollversion: Graphit-Quadrat mit Ringbuch-Kalender, Tage-Kästchen und Ereignisbalken |
| [`.design/mark.svg`](../.design/mark.svg) | Marke: nur die Silhouette (Kalenderblatt mit Kopfschlitz und zwei Ringen), einfarbig `currentColor`, für kleine Kontexte |

Die Master liegen in `.design/`; in die Extension kopiert (`extension/com_dinkycal/media/images/`):
Änderungen immer in `.design/` machen und von dort in `media/images/` übernehmen.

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

## Vergleich mit anderen Joomla-Kalender-Erweiterungen

Am 2026-09-17 in der Joomla! Extensions Directory geprüft: JEvents, EventBooking und VJ Calendar nutzen
ebenfalls das Ringbuch-Motiv (zwei Ringösen, Monatsband, Raster), allerdings bunt-illustrativ bzw. 3D. Das
flache, zweifarbige Graphit-Amber-Logo hebt sich davon ab; iCagenda nutzt ein „!C"-Lettermark, DPCalendar und
JEM haben kein eigenes Icon.
