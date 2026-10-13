# DinkyCal J! – Plan: Bedienung im Backend (Touren, Orte, Terminliste)

Stand: 2026-10-12. Anlass: Notizen aus der Umstellung von empulsiv.de (iCagenda → DinkyCal). Dies ist ein Plan mit
Optionen und einer Empfehlung. Alle Punkte brauchen **keine Schema-Änderung**, sind also ohne Update-Skript auslieferbar.

## Umsetzungsstand (2026-10-12)

| Punkt | Stand | Version |
|---|---|---|
| **1 A/B/C** Tour-Auswahl im Termin und im Stapel, Filter „Tour“, Sortierung „Tour“ | umgesetzt | 1.4.0 |
| **1 D** Vorschläge „Passt zu Tour …“ | **offen**, bewusst zurückgestellt | – |
| **2 A** durchsuchbare Ortsauswahl im Termin-Formular | umgesetzt | 1.4.0 |
| **2 D** Zähler, Filter „Ohne Termine“ / „Mögliche Dubletten“, Zusammenführen, Warnung beim Speichern, „Als Veranstaltungsort übernehmen“ verwendet gleiche Orte wieder | umgesetzt | 1.5.0 |
| **2 B** ein Feld für Ort mit Vorschlägen und „Meinten Sie …“ | **offen**, bewusst zurückgestellt | – |
| **2 C** Dialog zur Ortswahl (Modal Select) | **verworfen**, solange 2 A reicht | – |
| **3** Ort-Spalte, Filter „Ort“, Suche über Freitext-Ort und Ortsnamen, Stapel „Ort setzen“ / „Ort entfernen“ mit Rückfrage | umgesetzt | 1.4.0 |

Entschieden wurde (Nutzer, 2026-10-12): Das Zuordnen zu einer Tour **ordnet nur zu** (übernimmt keine Daten der Tour); der Stapel
„Ort setzen“ nennt vor dem Ersetzen die **Zahl der betroffenen Termine**.

### Offen, und wann es wieder aufgegriffen wird

Der Nutzer probiert 1.4.0 und 1.5.0 erst im Alltag aus („ob das so schon reicht“). Danach neu entscheiden:

- **2 B – Ortsfeld mit Vorschlägen.** Aufgreifen, wenn trotz der durchsuchbaren Auswahl, der Warnung und des
  Wiederverwendens bei „Als Veranstaltungsort übernehmen“ weiter Dubletten entstehen oder das Wechseln zwischen Auswahl und Freitext im
  Formular stört. Eckpunkte: eigenes Formularfeld, JSON-Aufgabe `venue.suggest` (Token, nur mit Bearbeitungsrecht), Treffer
  nach Name oder Adresse, bei ähnlichem Freitext „Meinten Sie …?“ mit „Übernehmen“. Der Import bleibt streng (Name **und** Adresse).
- **1 D – Tour-Vorschläge.** Aufgreifen, wenn nach dem Aufräumen weiter viele lose Termine übrig sind (Filter „Ohne Tour“ zeigt
  das). Eckpunkte: Titel ohne Zusätze wie „#5“ vergleichen, „Zuordnen“ je Treffer.

### Bekannte Grenzen (kein Fehler, nur festgehalten)

- **Suchindex:** Stapelaktionen und das Zusammenführen führen den Smart-Search-Index nicht sofort nach (gilt schon für Kategorie und
  Tour). Danach neu indizieren (siehe `.doc/installation.md`, „Smart Search“).
- **Zusammenführen löscht** die übrigen Orte endgültig (kein Papierkorb, kein Rückgängig); die Bestätigungsseite warnt, die
  Meldung danach nennt Namen und Adressen der gelöschten Orte.
- **Dubletten** erkennt die Liste nur über gleichen Namen (ohne Groß-/Kleinschreibung und ohne angehängtes Länderkürzel „(NL)“)
  oder gleiche Adresse. Anders geschriebene Namen derselben Spielstätte findet sie nicht; das sieht man beim Durchsehen.
- **Touren haben keinen eigenen Namen:** Die Auswahl nennt eine Tour nach dem alphabetisch ersten Titel ihrer Termine, mit Zahl und Zeitraum.
- **Tour mit einem Termin gibt es nicht:** bleibt nur einer übrig, wird er freigegeben (nach Stapelaktion und Speichern).
- Die Orte-Liste lässt sich nicht nach der Zahl der Termine sortieren (nur filtern); die Terminliste nicht nach Ort.

## Wo wir stehen

- **Touren:** Ein Termin gehört zu einer Tour über den gemeinsamen Schlüssel `tour`. Zuordnen geht heute nur so: in der
  Terminliste mehrere Termine markieren → Stapelverarbeitung „Tour: gruppieren“ (das legt eine **neue** Tour an) oder
  „aus Tour lösen“; im Termin „Als Tour-Kopie speichern“ und im Reiter „Tour“ „Aus der Tour entfernen“. Einen Termin
  einer **bestehenden** Tour hinzufügen, ohne alle ihre Termine mit zu markieren, geht nicht.
- **Orte:** Ein Termin hat entweder einen Veranstaltungsort (`venue_id`, Auswahlliste mit allen Orten, alphabetisch) oder
  Freitext (Ort und Adresse, nur sichtbar ohne `venue_id`). Der Import legt nur bei gleichem Namen **und** gleicher
  Adresse einen gemeinsamen Ort an. Bei empulsiv gibt es jetzt 306 Orte, davon 13 mit gleichem Namen mehrfach und einer
  ohne Termin. Die Orte-Liste kann nach Titel suchen; sie zeigt weder, wie viele Termine ein Ort hat, noch erkennt sie
  Dubletten.
- **Terminliste (Backend):** Filter Suche (nur Titel), Status, Kategorie, Datum von/bis. Es gibt keine Spalte und keinen
  Filter für den Ort; die Stapelverarbeitung kann Kategorie und Tour, aber keinen Ort setzen.

## 1. Lose Termine einer Tour zuordnen

**Ziel:** Einen oder mehrere Termine mit wenigen Klicks einer vorhandenen Tour hinzufügen und finden, welche Termine noch
ohne Tour sind.

| Option | Was | Bewertung |
|---|---|---|
| **A. Tour-Auswahl im Termin** (Reiter „Tour“) | Feld „Zu einer Tour hinzufügen“: durchsuchbare Auswahl der vorhandenen Touren, beschriftet z. B. „Madis Live Tour 2026 – 12 Termine, 07.10.–18.11.2026“. Speichern setzt den Tour-Schlüssel. | Naheliegend, schnell; für einzelne Termine ideal. |
| **B. Stapel: „Zu bestehender Tour hinzufügen“** | In der Stapelverarbeitung dieselbe Auswahl; wirkt auf alle markierten Termine. | Ideal, wenn mehrere lose Termine zu *einer* Tour gehören (z. B. nach dem Import). |
| **C. Filter „Tour“ in der Terminliste** | Auswahl Alle / In einer Tour / **Ohne Tour**, dazu Sortierung nach Tour. | Macht lose Termine überhaupt erst auffindbar; fast gratis. |
| **D. Vorschläge** (später) | Hinweis „Passt zu Tour …“ bei losen Terminen, deren Titel (ohne Zusätze wie „#5“) einer Tour oder einem anderen losen Termin gleicht, mit „Zuordnen“ je Treffer. | Spart Handarbeit bei Altbestand, kostet Pflege der Titelregel. |

**Empfehlung:** **A + B + C** zusammen, D nur, wenn nach dem Aufräumen noch viele lose Termine übrig sind.

**Technik:** Die Tour-Liste ist eine Gruppierung über `#__dinkycal_events` (`tour`, Anzahl, kleinstes/größtes Datum, Titel des
frühesten Termins). Kein neues Feld. Der Auswahl-Eintrag trägt den Tour-Schlüssel, der Speicher-/Stapelcode setzt
`tour` und räumt Alleinstehende auf (eine Tour mit nur einem Termin löst sich wie bisher auf). Aufwand: klein bis mittel.

**Offene Fragen:** Soll ein Termin, der einer Tour zugeordnet wird, **Daten vom Tour-Termin übernehmen** (Titel, Kategorie,
Beschreibung, Ort), oder nur zugeordnet werden? Vorschlag: nur zuordnen, das Übernehmen bleibt bei „Tour-Kopie“.

## 2. Veranstaltungsort wählen und abgleichen

**Probleme:** (a) Die Auswahlliste mit 306 Einträgen lässt sich schlecht durchsuchen; (b) bei freier Eingabe weiß der
Nutzer nicht, ob es den Ort schon gibt (so entstehen Dubletten); (c) vorhandene Dubletten lassen sich nicht bereinigen.

| Option | Was | Bewertung |
|---|---|---|
| **A. Durchsuchbare Auswahl** | Das Ortsfeld wird zu einer Auswahl mit Tippsuche (Joomlas „fancy select“, wie bei Kategorien in Beiträgen). Beschriftung mit Adresse: „Makroscope – Mülheim a. d. Ruhr“, damit gleichnamige Orte unterscheidbar sind. | Kleine Änderung, großer Effekt; löst (a). |
| **B. Ein Feld für beides** | Ein Eingabefeld „Ort“ mit Vorschlägen aus den vorhandenen Orten: Beim Tippen erscheinen Treffer (Name oder Adresse); Auswahl setzt den Ort, eine freie Eingabe bleibt Freitext. Bei einem **ähnlichen** Freitext erscheint „Meinten Sie: Makroscope, Mülheim? [Übernehmen]“. | Beste Bedienung, löst (a) und (b). Braucht eigenes Feld, JavaScript und eine kleine JSON-Abfrage. |
| **C. Auswahl über Dialog** (Joomlas „Modal Select“) | Schaltfläche „Ort wählen“ öffnet die Orte-Liste in einem Fenster mit Suche und Seiten, dort auch „Neuen Ort anlegen“. | Joomla-üblich, gut für sehr viele Orte, aber mehr Klicks als A/B. |
| **D. Dubletten-Werkzeug** (Orte-Liste) | Spalte „Termine“ je Ort, Filter „ohne Termine“ und „Dubletten“ (gleicher Name), Aktion **Zusammenführen** (markierte Orte → einen behalten, Termine umhängen, übrige löschen). Warnung beim Speichern eines Ortes, den es mit Name oder Adresse schon gibt. | Löst (c) und verhindert neue Dubletten; unabhängig von A/B/C. |

**Empfehlung, in zwei Stufen:**
1. **Stufe 1: A + D.** Schnell, risikoarm; macht das Tagesgeschäft und das Aufräumen deutlich leichter.
2. **Stufe 2: B**, wenn nach Stufe 1 die freie Eingabe weiter Dubletten erzeugt. C ist nur nötig, wenn A bei sehr langen Listen
   an Grenzen stößt.

**Technik:** A: nur Formular-/Layout-Änderung. D: Zählung per `LEFT JOIN`/Unterabfrage, Dubletten über normalisierten Namen
(Kleinschreibung, ohne Länderkürzel wie „(NL)“, ohne Anführungszeichen), Zusammenführen in einer Transaktion. B: Eigenes
Formularfeld, JSON-Aufgabe `venue.suggest` (mit Token, nur angemeldete Nutzer mit Bearbeitungsrecht), Ähnlichkeit zunächst
einfach (Teilzeichenkette, Groß-/Kleinschreibung ignoriert, ggf. Levenshtein bei kurzen Namen).
Aufwand: A klein, D mittel, B mittel bis groß.

**Offene Fragen:**
- Soll das Zusammenführen die **Adresse** des behaltenen Ortes übernehmen oder den Nutzer wählen lassen? Vorschlag: behaltener
  Ort bleibt unverändert, die Adressen der anderen werden im Abschlussbericht gezeigt.
- Soll die Abgleichslogik in B auch den **Import** nutzen (ähnliche Namen zusammenlegen)? Vorschlag: nein, der Import bleibt streng
  (Name **und** Adresse), weil er automatisch läuft.

## 3. Terminliste im Backend: nach Ort filtern, Ort per Stapel setzen

| Baustein | Was |
|---|---|
| **Filter „Ort“** | Auswahl mit Tippsuche: ein bestimmter Ort, **„Alle mit Ort“** und **„ohne Ort (nur Freitext)“**. Dazu die Suche auch über den Freitext-Ort (bisher nur Titel). |
| **Spalte „Ort“** | Zeigt den Veranstaltungsort oder, falls keiner gesetzt ist, den Freitext in Kursivschrift; macht ohne Filter sichtbar, wo noch „(siehe Beschreibung)“ steht. |
| **Stapel: „Ort setzen“** | Auswahl eines Ortes → setzt `venue_id` für alle markierten Termine. Freitext-Ort und -Adresse der Termine werden dabei **geleert** (der Ort ersetzt sie). |
| **Stapel: „Ort entfernen“** | Löst den Ort, übernimmt aber Namen und Adresse des Ortes in den Freitext des Termins, damit nichts verloren geht. |

**Empfehlung:** alles umsetzen; es ist aus 1 und 2 heraus ohnehin gebraucht (Filter „Ohne Tour“, Aufräumen nach dem
Import) und besteht aus kleinen, voneinander unabhängigen Teilen.

**Technik:** `filter_events.xml` um die Felder `venue_id` und optional `tour` erweitern, `EventsModel` um die Bedingungen und
den Spaltenjoin, `default_batch_body.php`/`EventModel::batchVenue()` für die Stapelaktion (analog zu `batchCategory`).
Aufwand: klein bis mittel.

**Offene Fragen:** Soll der Stapel „Ort setzen“ vorher **nachfragen**, wenn dadurch vorhandene Freitext-Orte überschrieben werden
(Hinweis „37 Termine haben Freitext, der ersetzt wird“)? Vorschlag: ja, mit Zahl im Bestätigungsdialog.

## Reihenfolge und Versionen

| Version | Inhalt | Warum zuerst |
|---|---|---|
| **1.4.0** | **3** (Filter, Spalte, Stapel Ort) + **1** (Tour-Auswahl im Termin und im Stapel, Filter „Tour“) + **2A** (durchsuchbare Ortsauswahl) | Gemeinsam die größte Wirkung beim Aufräumen nach der Umstellung; alles klein bis mittel. |
| **1.5.0** | **2D** (Dubletten, Zusammenführen, Zähler an den Orten) | Braucht die Filter und Spalten aus 1.4.0, um sinnvoll zu bedienen zu sein. |
| **später** | **2B** (ein Feld mit Vorschlägen und „Meinten Sie“), **1D** (Tour-Vorschläge) | Erst entscheiden, wenn die ersten beiden Stufen im Alltag getestet sind. |

Jede Stufe wird, wie bisher, auf der Dev-Instanz getestet (Backend-Seiten, Filter, Stapel, Smoke-Test) und mit Changelog und
Doku ausgeliefert. Da DinkyCal jetzt live läuft, bleiben Änderungen **abwärtskompatibel**: keine Schemaänderung, keine
geänderten Adressen, neue Optionen standardmäßig so, dass sich das Bestehende nicht verändert.
