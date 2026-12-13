# Gestaltung der Plugins der Berufsbildung

Gilt für `local_berufsbildung`, `local_lerndokumentation`, `local_bildungsbericht`, `local_uekkn` und `block_berufsbildung`. Ziel: Wer von einem Plugin ins andere wechselt, merkt keinen Bruch. Die Bausteine dafür liegen in `local_berufsbildung` (ab 2.3.0). Diese Datei ist massgebend; die `CLAUDE.md` der Plugins verweisen hierher.

**Vor jeder sichtbaren Änderung lesen.** Eine neue Seite oder eine grössere Umgestaltung zuerst als Canvas zeigen, im Stil von Moodle Boost.

## Grundsätze

1. **Moodle Boost, keine eigene Gestaltung.** Bootstrap-5-Klassen und die Farben des Themes (`--bs-*`), keine eigenen Hex-Farben. Ausnahme sind fachliche Skalen, etwa die Stufen im Arbeitsplatzbericht.
2. **Ruhig.** Keine grossen Farbflächen. Farbe steckt in Schrift, Symbol, schmalen Rändern und kleinen, hellen Badges, nie im Hintergrund ganzer Kästen.
3. **Farbe trägt nie allein.** Zu jeder Farbe gehört ein Wort («überfällig», «Entwurf»), WCAG 1.4.1.
4. **Gleiches sieht gleich aus.** Gibt es einen Baustein, wird er verwendet und nicht nachgebaut. Fehlt einer, den zwei Plugins brauchen, gehört er nach `local_berufsbildung`.

## Bausteine

| Zweck | Baustein in `local_berufsbildung` |
|---|---|
| Kopf einer Seite über eine Person | `output\seitenkopf`: `setzen()` vor dem Header, `render()` danach |
| Angaben unter einer Überschrift | `output\kopfangaben`: `angabe()`, `render()` |
| Status eines Dokuments | `output\status_ton`: `badge()`, `klassen()`, `balken()`, `text_ueberfaellig()` |
| Was als Nächstes ansteht | `output\naechster_schritt`: `render()`, `ruhig()`, `fuer_faelligkeiten()`, `wann()` |
| Hinweis auf einer Arbeitsseite | `output\hinweis`: `render()`; in Templates `local_berufsbildung/hinweis` mit dem Block `inhalt` |
| «Alles erledigt» | Template `local_berufsbildung/erledigt` mit dem Block `text` |
| «Es gibt noch nichts» | `output\leer::render()` |
| Schaltflächen | `output\knopf`: `haupt()`, `neben()`, `post()` |
| Datum | `output\datum`: `zahl()`, `zeitraum()`, `kurz()`, `lang()`, `zeitraum_lang()` |
| Semesterleiste | `output\semester_stepper` |
| Hilfe-Knopf oben rechts | `output\hilfe_link::fuer_seite()` |
| Reiter unter dem Titel | `output\seitennavigation` |

## Farben und Status

Akzent ist nur das Moodle-Blau (`primary`). Kein Türkis (`bg-info`), keine kräftigen Badges wie `bg-danger text-white`.

Jeder Status gehört zu genau einem von vier Tönen (`status_ton`). Badges sind hell mit dunkler Schrift (`bg-*-subtle text-*-emphasis`):

| Ton | Bedeutung | Beispiele |
|---|---|---|
| Grau `OFFEN` | noch nicht begonnen oder nicht fertig | Entwurf, Angefordert, Verzichtet, freiwillig |
| Blau `WARTET` | von dieser Seite fertig, wartet auf jemand anderen; auch «läuft gerade» | Abgeschlossen (wartet aufs Visum), Freigegeben (wartet aufs Gespräch), Semester offen, aktueller Einsatz |
| Grün `ERLEDIGT` | ganz erledigt | Visiert, Kontrolliert, Besprochen |
| Rot `UEBERFAELLIG` | nur eine überschrittene Frist, zusätzlich zum Status | überfällig |

Je Dokument:

| Dokument | Ablauf |
|---|---|
| Lerndoku-Eintrag | Entwurf → Abgeschlossen → Visiert |
| Semester (Lerndoku) | Offen → Kontrolliert |
| Bildungsbericht | Entwurf → Freigegeben → Besprochen |
| Arbeitsplatzbericht | Angefordert → Abgeschlossen → Besprochen (oder Verzichtet) |
| üK-Kompetenznachweis | Entwurf/Erfasst → Freigegeben → Besprochen |

Weitere Farben, sparsam:

- **Gelb** (`bg-warning-subtle text-warning-emphasis`, im Hinweis `WARNUNG`): Handlungsbedarf ohne Frist, etwa eine Lücke im Versetzungsplan oder eine Korrektur.
- **Rot in Schrift**: Fristen `text-danger-emphasis` (`status_ton::text_ueberfaellig()`); Formularfehler und fehlende Pflichtangaben `text-danger` wie in Moodles Formularen.
- **Grün** nur als Haken bei «erledigt», nie als Fläche.

## Zahlen

- In Überschriften als Text: «Zu erledigen · 2», «Überfällig · 1». Keine Kästchen, keine Badges daneben.
- In Listen nur Auffälliges als Badge («3 überfällig»), alles Übrige als Text («· 2 Tätigkeiten»).

## Schaltflächen

- **Höchstens eine Hauptaktion je Bereich**, gefüllt blau (`knopf::haupt()`, `single_button::BUTTON_PRIMARY`).
- **Alle übrigen Aktionen umrandet blau** (`knopf::neben()`), auch PDF, Vorschau, Verwalten, Zurück.
- **Löschen umrandet rot** (`knopf::post(..., true)`).
- **Grau nur in Formularen**: Filtern, Suchen, Abbrechen, Zwischenspeichern, deaktivierte Platzhalter.
- **Wege ohne Änderung (GET) als Link** (`knopf::*`), nicht als `single_button`. Aktionen mit `sesskey` (POST) über `single_button` und `knopf::post()`, der die graue Nebenvariante umrandet.
- **Beschriftung ist die Handlung**: «Erfassen», «Visieren», «Rückmeldung geben». «Öffnen» nur, wenn die Handlung unbekannt ist. Quellen geben sie mit `faelligkeit::$aktion` mit.
- Links unter einem Teil, die weiterführen («Alles in Meine Lehre»), fett mit Pfeil (`{{#pix}} t/right, core {{/pix}}`).

## Kästen und Hinweise

- **Nächster Schritt**: immer der Baustein. Weisse Karte; Titelzeile blau, bei Überfälligem rot; Frist oder Erklärung darunter; Knöpfe rechts, in schmalen Spalten darunter; weitere überfällige Aufgaben kompakt darunter.
- **Hinweis** auf Arbeitsseiten (Handlungsbedarf, Erklärung): der Baustein, gelb oder blau, mit kurzem Titel.
- **Moodle-Meldungen** (`notification`, `redirect()` mit Meldung): nur für die kurze Rückmeldung nach einer Handlung und für Systemhinweise.
- **`alert alert-info`** nur klein in Formularen und als Kasten auf der Hilfeseite.
- **Leere Zustände**: «Alles erledigt» als Zeile mit Haken (`erledigt`), «es gibt noch nichts» als grauer Satz (`leer::render()`), nie als farbiger Kasten oder Moodle-Meldung.
- **Bemerkungen** von Personen (etwa zum Semesterabschluss): umrandet (`border rounded p-3`), ohne Farbe.

## Seiten

- **Seiten über eine Person** im Kontext der Person (`context_user`). Moodle zeigt dann den Kopf mit Profilbild und «Mitteilung». Kein eigenes `pagelayout`, sonst wird die Seite schmal.
- **Titel**: eigene Sicht «Meine …», fremde Sicht «… von Anna Muster». Kein Doppelpunkt, nie nur der Name.
- **Seitenkopf** (`output\seitenkopf`), auf jeder Seite über eine Person gleich:
  1. Moodles Kopf mit Bild trägt Bereich und Person: «Bildungsberichte von Anna Muster» (`seitenkopf::setzen()`, im Plugin meist über eine eigene Klasse `output\kopf`).
  2. Darunter grau die Lehre: «AU_EFZ · 1. Lehrjahr, Semester 1».
  3. In einem Dokument ein Link zurück zur Übersicht («‹ Alle Bildungsberichte») statt eines Navigationspfads.
  4. Das Dokument als zweite Überschrift mit Status-Badge, darunter die Kopfangaben.
  Der Name gehört nur in den Kopf, nicht in die zweite Überschrift. Moodle zeigt das Bild auch in der eigenen Sicht.
- **Kopfangaben** (`output\kopfangaben`): eine Zeile unter der Überschrift, graue Symbole, grauer Text, Daten lang (`datum::lang()`, `datum::zeitraum_lang()`), keine Uhrzeit. Leere Angaben fallen weg, die Version erst ab der zweiten, höchstens fünf Angaben; mehr gehört in eine Karte. Der Status steht als Badge neben der Überschrift, nicht in der Zeile. Knöpfe nie in der Zeile: Nebenknöpfe rechts, auf dem Handy darunter in voller Breite. Symbole nur aus den Konstanten von `kopfangaben`.
- **Gliederung in Karten** (`card`), ein Thema je Karte, Überschrift `h5`/`h6` in der Karte.
- **Übersichten mit Dokumenten**: je Dokument eine Karte. Titel und Status-Badge in einer Zeile, darunter grau die Meta-Zeile («01.08.26 – 31.01.27 · fällig bis 31.01.27»), bei Entwürfen ein schmaler Fortschrittsbalken, der Knopf rechts. Tabellen nur für echte Vergleiche und Verwaltungslisten.
- **Kopfzeile über Karten**: die Kopfangaben des Seitenkopfs («Fassung Berufsneutral · ändern»), Nebenknöpfe rechts.
- **Text links, Aktionen rechts**, mit `flex-wrap`, damit die Aktionen in schmalen Spalten unter den Text rutschen.
- **Kursseiten** (üK) behalten Moodles Kursrahmen; innen gelten dieselben Regeln.
- **Markup in Templates**: Neue Seiten bauen ihr HTML in Mustache-Templates, nicht mit `html_writer`; eine bestehende Seite zieht um, wenn sie ohnehin geändert wird. Neuer Code nutzt die neuen Moodle-Namen (`\core\url`, `\core\output\html_writer`). Siehe `docs/modernisierung.md`, M5 und M6.

## Datum

| Format | Beispiel | Wo |
|---|---|---|
| `datum::zahl()` | 01.08.26 | Tabellen, Karten, Meta-Zeilen |
| `datum::zeitraum()` | 01.08.26 – 31.01.27 | Zeiträume |
| `datum::kurz()` | Fr., 31.07. | nahe Fristen, meist mit `naechster_schritt::wann()`: «in 5 Tagen, Fr., 31.07.», «seit 3 Tagen überfällig, …» |
| `datum::lang()` | 31. Juli 2026 | Fliesstext, Kopfangaben, Mitteilungen |

Nie `userdate()` mit einem Zahlenformat ohne `fixday = false`: Moodle striche sonst nur beim Tag die führende Null («1.08.26»).

## Sprache

- Die Oberfläche duzt; Deutsch (Schweiz), «ss» statt «ß».
- Kurze Sätze; Knöpfe sind Verben.
- Rollen geschlechtergerecht: «Berufsbildnerin oder Berufsbildner», in knappen Beschriftungen «Berufsbildner/in».

## Technische Fallen

- **Boost lädt nach dem Plugin-CSS.** Eine Regel mit nur einer Klasse verliert gegen gleich spezifische Theme-Regeln (`.list-group-item`, `.card-body`). Deshalb mit zwei Klassen schreiben: `.local-…-schritt .local-…-weitere`.
- **Bootstrap-Utilities** (`mb-3`, `d-flex`) haben `!important`, und Stylelint in der CI verbietet `!important`. Ein Baustein setzt deshalb keine Utility, die Aufrufer ändern müssten; Abstände kommen aus seinem eigenen CSS.
- **Mustache-Kommentare** enden beim ersten `}}`. In Beschreibung und Beispiel-JSON keine Tags (`{{…}}`) und kein `}}`; zwei schliessende Klammern im JSON mit Leerzeichen trennen: `} }`.
- **Lizenzkopf eines Templates** hat 16 Zeilen und endet mit einer eigenen Zeile `}}`; erst danach folgt der Kommentar mit `@template`. Beim Kopieren aus einem anderen Template nicht nach 15 Zeilen abschneiden.
- **Templates beginnen mit einem Container** (`div`, `section`), nie mit `li`: Der HTML-Validator der CI prüft jedes Template allein. Das `li` gehört ins umgebende Template.
- **Template-Blöcke** (`{{< local_berufsbildung/hinweis }}{{$inhalt}}…{{/inhalt}}{{/ local_berufsbildung/hinweis }}`) für Bausteine mit eigenem Inhalt; die Daten des Bausteins (`hinweis::kontext()`) dem Kontext beimischen.
- **Nur Bootstrap-5-Klassen** (`ms-*`, `fw-bold`, `visually-hidden`, `bg-*-subtle`); BS4-Namen markiert Moodle 5.3 auf Behat-Seiten rot.

## Prüfen

- **Bildschirmfotos** jeder geänderten Seite: am Computer (1300 px) und auf dem Handy (390 px), auf Deutsch (`?lang=de`), für jede betroffene Rolle (test_bb, test_lernende, test_fv, test_uek).
- **Sonderfälle mit Daten prüfen**: leer, ruhig, voll, überfällig, mehrere Rollen.
- **Vor dem Push**: `moodle-plugin-ci` phpcs, phpdoc und mustache; Stylelint läuft nur in der CI.
