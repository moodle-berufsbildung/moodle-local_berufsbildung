# Modernisierung: Plan für die ganze Sammlung

Stand: 13. Dezember 2026, geprüft gegen Moodle 5.3.2+ (Build 20261208),
PHP 8.4, PHPUnit 11.5 und moodle-plugin-ci 4.5.

Dieser Plan bringt alle fünf Plugins der Sammlung auf die heute von Moodle
empfohlenen Wege. Er gilt für die ganze Sammlung. Was nur ein Plugin
betrifft, steht in dessen eigenem `docs/modernisierung.md`:

| Plugin | Plan |
|---|---|
| local_berufsbildung | dieser Plan, Abschnitt [local_berufsbildung](#local_berufsbildung) |
| local_lerndokumentation | `docs/modernisierung.md` im Repo |
| local_bildungsbericht | `docs/modernisierung.md` im Repo |
| local_uekkn | `docs/modernisierung.md` im Repo |
| block_berufsbildung | `docs/modernisierung.md` im Repo |

## Ausgangslage

Die Plugins nutzen bereits die Moodle-APIs, die für ihre Aufgabe vorgesehen
sind: Persistent-Klassen, Datenschutz-API, Webservices über `core_external`,
geplante Aufgaben, Events, Mustache-Templates mit Beispielkontext,
ES-Module ohne jQuery, Bootstrap-5-Klassen, Hooks für die Hauptnavigation und
`core_competency`. Veraltete Funktionen (`print_error`, `notify`,
`add_to_log`, `$CFG->wwwroot`-URLs) kommen nicht vor. Kein Plugin
implementiert einen `lib.php`-Callback, den Moodle 5.3 durch einen Hook
ersetzt hat.

Ein Lauf aller Testsuiten mit `--display-deprecations
--display-phpunit-deprecations --display-notices` am 13. Dezember 2026
(alle grün: berufsbildung 654, lerndoku 329, bildungsbericht 300, üK 323,
Block 16 Tests) meldet keine veraltete Moodle-Funktion. Die einzigen
Meldungen sind PHPUnit-Deprecations wegen Metadaten in Docblocks (siehe M2).

Abweichungen gibt es an sieben Stellen. Sie sind unten als Massnahmen M1 bis
M7 beschrieben, nach Dringlichkeit geordnet.

## Massnahmen

### M1 – Erweiterungspunkte als Hooks (Priorität 1)

**Befund.** Die Anschlussstellen zwischen den Plugins laufen über
`get_plugins_with_function()` und Funktionen in der `lib.php` der
aufsetzenden Plugins:

| Callback | Liefern | Zweck |
|---|---|---|
| `berufsbildung_nachweis_provider` | Lerndoku, Bildungsbericht, üK | Nachweisquellen für den Collector |
| `berufsbildung_hilfe` | Lerndoku, Bildungsbericht, üK, Block | Abschnitte der Hilfeseite |
| `berufsbildung_navigation` | Bildungsbericht, üK | Menüpunkte |
| `berufsbildung_dashboard` | Bildungsbericht | Teile des Dashboards |
| `berufsbildung_leitung_capabilities` | Bildungsbericht, üK | Rechte der Rolle Leitung Berufsbildung |
| `berufsbildung_fachvorgesetzt_capabilities` | Bildungsbericht | Rechte der Rolle Fachvorgesetzte |

Seit Moodle 4.3 sind für neue Erweiterungspunkte Hooks vorgesehen: Hook-
Klassen, an die sich Plugins in `db/hooks.php` anhängen. Moodle stellt seine
eigenen `lib.php`-Callbacks laufend auf Hooks um.

**Ziel.** Sechs Sammel-Hooks in `local_berufsbildung\hook`:

| Hook | Ersetzt | Inhalt |
|---|---|---|
| `nachweisquellen_sammeln` | `berufsbildung_nachweis_provider` | `hinzufuegen(string $komponente, provider $provider)` |
| `hilfe_sammeln` | `berufsbildung_hilfe` | `hinzufuegen(string $komponente, callable $abschnitte)` |
| `menuepunkte_sammeln` | `berufsbildung_navigation` | `hinzufuegen(string $komponente, callable $menuepunkte)` |
| `dashboard_sammeln` | `berufsbildung_dashboard` | `$userid`; `hinzufuegen(string $komponente, callable $teile)` |
| `leitungsrechte_sammeln` | `berufsbildung_leitung_capabilities` | `hinzufuegen(string $komponente, array $capabilities)` |
| `fachvorgesetztenrechte_sammeln` | `berufsbildung_fachvorgesetzt_capabilities` | `hinzufuegen(string $komponente, array $capabilities)` |

Jede Hook-Klasse ist `final`, trägt `#[\core\attribute\label]`,
`#[\core\attribute\tags('local_berufsbildung')]` und
`#[\core\attribute\hook\replaces_callbacks(...)]` mit dem alten Callback.
Damit erscheinen sie unter *Website-Administration ▸ Entwicklung ▸ Hooks*,
und Moodle meldet Plugins, die noch den alten Callback haben.

**Fehlerisolation bleibt erhalten.** Moodles `hook\manager::dispatch()`
fängt Fehler einzelner Callbacks nicht ab; heute fehlen bei einem Fehler nur
die Punkte des betroffenen Plugins. Darum melden die Hook-Callbacks nur an
(ein Objekt oder eine Closure), und local_berufsbildung ruft das Angemeldete
danach je Komponente in `try/catch` auf, wie heute. Nur die beiden
Rechte-Hooks nehmen reine Daten entgegen.

**Übergang.** Bis alle Plugins umgestellt sind, ruft local_berufsbildung
neben dem Hook weiter `get_plugins_with_function()` auf. Moodle erledigt den
Rest selbst, weil die Hooks `replaces_callbacks` tragen: Hat ein Plugin den
Hook, überspringt Moodle seinen alten Callback; hat es ihn nicht, ruft Moodle
den alten Callback auf und meldet ihn als veraltet. So verschwinden bei
einem halben Update (Basis neu, üK noch alt) keine Menüpunkte oder
Nachweise. Die Abhängigkeitsprüfung von Moodle würde diesen Fall nicht
verhindern, weil das alte Plugin die neue Basis nicht verlangt.

**Tests.** Für die Hooks in den aufsetzenden Plugins: Callback aufrufen,
Anmeldung prüfen. In local_berufsbildung ersetzt
`\core\di::get(\core\hook\manager::class)->phpunit_redirect_hook()`
die heutigen Fixtures in `lib.php`: Ein Test meldet damit gezielt Quellen,
Menüpunkte oder einen fehlerhaften Callback an. Bestehende
Tests für Collector, Hilfe, Navigation, Dashboard und Rollenabgleich bleiben
und müssen unverändert grün sein.

**Version.** local_berufsbildung 3.0.0 (öffentliche Schnittstelle geändert).

**Stand 14.12.2026.** Umgesetzt wie beschrieben: local_berufsbildung 3.0.0
mit den sechs Hooks und `local\hooks` (Auslösen, alte Callbacks,
Fehlerisolation je Beitrag). Die vier anderen Plugins melden sich nur noch
über `db/hooks.php` an und verlangen 3.0.0: lerndokumentation 2.7.0 (mit L1),
bildungsbericht 1.7.0, üK 2.3.0, Block 0.6.0, dessen `lib.php` ganz wegfällt.
Die anderen Plugins verlangen danach 3.0.0.

### M2 – PHPUnit-Metadaten als Attribute (Priorität 1)

**Befund.** Die Tests geben Metadaten zum Teil als Docblock-Annotationen an
(`@covers`, `@dataProvider`). PHPUnit 11 meldet das als veraltet, PHPUnit 12
liest sie nicht mehr. Moodle selbst nutzt nur noch Attribute
(`#[CoversClass]`, `#[DataProvider]`).

| Plugin | `@covers` | `@dataProvider` | Attribute schon da | Meldungen im Testlauf |
|---|---|---|---|---|
| local_berufsbildung | 78 | 10 | 69 `CoversClass`, 8 `DataProvider` (65 Dateien doppelt) | 5 |
| local_lerndokumentation | 58 | 0 | 2 | 44 |
| local_bildungsbericht | 74 | 0 | 18 | 33 |
| local_uekkn | 40 | 2 | 0 | 32 |
| block_berufsbildung | 3 | 0 | 3 (doppelt) | 0 |

Wo Attribut und Annotation zugleich da sind, liest PHPUnit das Attribut und
meldet nichts; die Annotation ist dann nur noch Ballast.

**Ziel.** Nur noch Attribute aus `PHPUnit\Framework\Attributes`, mit
`use`-Anweisung. `@covers ::methode` wird zu `#[CoversMethod]` oder
entfällt zugunsten von `#[CoversClass]` auf der Testklasse. Dataprovider
sind bereits `static`.

**Vorgehen.** Ein Skript je Plugin, danach Lauf der Testsuite mit
`--display-phpunit-deprecations` ohne Meldung. Kein Verhalten ändert sich.

**Stand 14.12.2026.** Umgestellt in allen fünf Plugins mit einem Skript:
258 `@covers` und 12 `@dataProvider`; die 106 vorhandenen, vollqualifizierten
Attribute stehen jetzt in derselben Form mit `use`. Alle `@covers` standen
an der Testklasse; `Klasse::methode` wurde zu `#[CoversMethod]`, ausser die
ganze Klasse ist abgedeckt, `::funktion` zu `#[CoversFunction]`. Die
Testsuiten laufen ohne PHPUnit-Deprecation (berufsbildung 661, lerndoku 344,
bildungsbericht 302, üK 323, Block 16 Tests).

### M3 – Eine gemeinsame CI (Priorität 1)

**Befund.** Die fünf Workflows sind auseinandergelaufen:

| | berufsbildung | lerndoku | bildungsbericht | uekkn | block |
|---|---|---|---|---|---|
| moodle-plugin-ci | `4.5.11` | `^4` | `^4` | `^4` | `^4` |
| codechecker | `--max-warnings 0` | ohne | ohne | `phpcs --max-warnings 0` | ohne |
| phpdoc | ohne | ohne | ohne | `--max-warnings 0` | ohne |
| eigener AMD-Workflow | nein | nein | nein | `build-amd.yml` | nein |

**Ziel.** Ein wiederverwendbarer Workflow (`on: workflow_call`) im
Organisations-Repo `moodle-berufsbildung/.github`, z. B.
`.github/workflows/moodle-plugin.yml`, mit Eingaben für die Abhängigkeiten
(`requires-berufsbildung: true`) und dem Release-Job. Jedes Plugin ruft ihn
mit wenigen Zeilen auf. Überall gelten `codechecker --max-warnings 0` und
`phpdoc --max-warnings 0`; moodle-plugin-ci auf eine Version festgelegt und
von Dependabot nachgeführt. `build-amd.yml` in local_uekkn entfällt.

**Voraussetzung.** Workflows aus einem öffentlichen Repo dürfen alle Repos
aufrufen, auch die privaten. `.github` ist öffentlich; eine Freigabe ist
nicht nötig.

**Vorgehen.** Erst den gemeinsamen Workflow mit local_berufsbildung als
erstem Nutzer, dann die übrigen vier. Vor der Umstellung die neuen Warnungen
(codechecker, phpdoc) im jeweiligen Plugin beheben.

**Stand 14.12.2026.** Der gemeinsame Workflow liegt auf main von
`moodle-berufsbildung/.github`. Er liest
Komponente, Verzeichnis und ZIP-Namen aus `version.php`. Ausser
`requires-berufsbildung` braucht er nur die Eingabe `release`, die
standardmässig eingeschaltet ist. moodle-plugin-ci steht fest auf 4.5.13,
in `moodle-plugin-ci/composer.json` des Repos (Dependabot, `composer`).
In 4.5.13 ist der Grunt-Fehler behoben, wegen dem local_berufsbildung auf
4.5.11 stand. Neu für alle: JIT aus, alle Prüfungen laufen auch nach einem
Fehler weiter, Behat mit `--dump`, und das Artefakt `amd-build` ersetzt
`build-amd.yml`. Alle fünf Plugins rufen ihn auf, die CI ist überall grün.
Vorher behoben: 58 Warnungen des Code-Checkers in local_lerndokumentation und
16 in local_bildungsbericht; der PHPDoc-Checker meldete nirgends etwas.
local_bildungsbericht behält den Job `vorpruefung` und `amd.yml`. In
local_uekkn entfallen das Abbrechen laufender Läufe (`concurrency`) und die
Sortierung `utf8mb4_bin` von MariaDB; die Tests laufen auch ohne.

### M4 – Zeit über `\core\clock` (Priorität 2)

**Befund.** Fristen, Semestergrenzen, Erinnerungen und Aufbewahrung rechnen
mit `time()` (berufsbildung 37, lerndoku 37, bildungsbericht 53, üK 33,
Block 4 Stellen). Seit Moodle 4.4 ist für testbare Zeit `\core\clock` über
`\core\di` vorgesehen; Tests können dann mit `$this->mock_clock_with_frozen()`
die Zeit festhalten und vorspulen.

**Ziel.** In Klassen `\core\di::get(\core\clock::class)->time()`; in Tests
`mock_clock_with_frozen()` statt Zeitstempeln, die an `time()` hängen.
Zuerst dort, wo Tests heute Zeiten berechnen oder um Grenzen herum
tricksen: Semesterabschluss, Fälligkeiten, Erinnerungen, Aufbewahrung.

**Stand 16.12.2026.** In allen fünf Plugins umgesetzt: Block 0.7.0,
local_lerndokumentation 2.8.0, local_bildungsbericht 1.10.0,
local_uekkn 2.7.0, local_berufsbildung 3.3.0. `db/` und die Behat-Kontexte
bleiben bei `time()`.

### M5 – Namespaced Kernklassen (Priorität 3)

**Befund.** Der Code nutzt die alten globalen Namen `moodle_url`,
`context_system` und Co., `html_writer`, `moodle_exception` (zusammen über
2000 Stellen). Moodle hat sie nach `\core\url`, `\core\context\system`,
`\core\output\html_writer`, `\core\exception\moodle_exception` verschoben.
Die alten Namen sind heute Aliase ohne Warnung, Moodle stellt seinen eigenen
Code aber laufend um.

**Ziel.** Neue Namen mit `use`-Anweisung. Rein mechanisch, per Skript je
Plugin in einem eigenen Commit, danach volle Testsuite und codechecker.
Nicht mit inhaltlichen Änderungen mischen.

**Stand 16.12.2026.** In allen fünf Plugins umgesetzt mit
`scripts/klassennamen.sh` der Entwicklungsumgebung: Block 0.8.0,
local_lerndokumentation 2.9.0, local_bildungsbericht 1.12.0,
local_uekkn 2.8.0, local_berufsbildung 3.4.0. `db/` und `tests/behat/`
bleiben bei den alten Namen, weil `behat_base` `moodle_url` erwartet.

### M6 – Markup in Templates statt `html_writer` (Priorität 3)

**Befund.** Vor allem local_bildungsbericht (453 Aufrufe in 42 Dateien) und
local_uekkn (394 in 14) bauen HTML mit `html_writer` in Seiten und
Ausgabeklassen. Moodle empfiehlt Renderables mit Mustache-Templates: Markup
an einer Stelle, von Themes überschreibbar, im Template-Browser sichtbar.

**Ziel.** Kein Grossumbau. Wenn eine Seite ohnehin geändert wird, kommt ihr
Markup in ein Template. Neue Seiten nur noch mit Templates.

### M7 – Listen mit dem Report Builder (optional)

**Befund.** Listen nutzen `flexible_table`/`html_table`
(berufsbildung 9, bildungsbericht 14, üK 6 Seiten). Nur die
Zuordnungsübersicht nutzt den Report Builder.

**Ziel.** Wo Leitung Berufsbildung filtern, sortieren und exportieren will
(Berichte, Durchführungen, Aufbewahrung), Systemberichte
(`core_reportbuilder\local\report\base`) und eigene Entitäten, die dann
auch in eigenen Berichten nutzbar sind. Pro Liste entscheiden; kein Muss.

## Reihenfolge

1. ~~**Vorher:** Die offenen Feature-Branches mergen
   (`feature/dokumentation` in local_berufsbildung und
   local_lerndokumentation, `feature/hk-matrix` in local_bildungsbericht).
   Sie ändern Collector und Nachweise und würden sonst mit M1 kollidieren.~~
   Erledigt am 14.12.2026: local_berufsbildung 2.5.0,
   local_lerndokumentation 2.5.0, local_bildungsbericht 1.5.0.
2. ~~**M3** gemeinsame CI. Sie prüft alle folgenden Schritte gleich streng.~~
   Erledigt am 14.12.2026.
3. ~~**M2** PHPUnit-Attribute in allen fünf Plugins. Mechanisch, kein Risiko,
   und Voraussetzung für saubere Testläufe.~~ Erledigt am 14.12.2026.
4. ~~**M1** Hooks: zuerst local_berufsbildung 3.0.0, dann die vier anderen.~~
   Umgesetzt am 14.12.2026.
5. ~~**Plugin-eigene Punkte** (siehe deren Pläne), vor allem der Umbau von
   local_uekkn.~~ Erledigt am 16.12.2026. Offen bleiben bewusst Schritt 3
   von R2 in local_bildungsbericht (bei der nächsten inhaltlichen Änderung)
   und B1 im Block (frühestens nach einem Semester im Betrieb).
6. ~~**M4** Uhr, je Plugin.~~ Erledigt am 16.12.2026.
7. ~~**M5** Klassennamen, je Plugin in einem eigenen Commit.~~ Erledigt am
   16.12.2026.
8. **M6/M7** laufend, bei Änderungen an den betroffenen Seiten.

Jeder Schritt ist ein eigener Branch je Plugin mit grüner CI vor dem Merge.

## Aufwand

| Massnahme | Aufwand |
|---|---|
| M3 gemeinsame CI | ½ Tag + Warnungen beheben |
| M2 PHPUnit-Attribute | ½ Tag für alle |
| M1 Hooks | 2 Tage |
| M4 Uhr | 1–2 Tage |
| M5 Klassennamen | ½ Tag für alle |
| M6, M7 | laufend |
| Plugin-eigene Punkte | siehe Pläne der Plugins |

## local_berufsbildung

Neben M1 bis M5:

- **Hooks definieren (M1):** die sechs Hook-Klassen; `nachweis\collector`,
  `hilfe\sammlung`, `dashboard\teil`, `hook_callbacks::primary_extend`,
  `service\leitungsrolle_service` und `service\fachvorgesetztenrolle_service`
  lösen sie aus statt `get_plugins_with_function()`. `docs/konzept.md`
  Abschnitt 6, README (Abschnitt für Plugin-Entwickler) und CHANGELOG
  beschreiben den neuen Weg; der alte wird als veraltet markiert und in
  einer späteren Version (3.1 oder 4.0) entfernt.
- **Doppelte Testmetadaten (M2):** 65 Testdateien haben Annotation und
  Attribut; die Annotation fällt weg.
- **Listen (M7):** Aufbewahrung, Auflösungen und Verlauf der
  Versetzungspläne sind Kandidaten für Systemberichte.
