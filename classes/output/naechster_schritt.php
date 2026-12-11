<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Der gemeinsame Baustein "Nächster Schritt".
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

use html_writer;
use local_berufsbildung\nachweis\faelligkeit;
use moodle_url;

/**
 * Was als Naechstes ansteht, in allen Plugins gleich gezeigt (ab 2.3.0):
 * weisser Kasten, farbige Zeile ueber dem Titel (blau, bei Ueberfaelligem
 * rot), darunter Frist oder Erklaerung, Schaltflaechen rechts - in schmalen
 * Spalten darunter. Drei Zustaende:
 *
 * - Etwas steht an: render() mit Titel.
 * - Etwas ist ueberfaellig: render() mit $ueberfaellig, weitere
 *   ueberfaellige Aufgaben kompakt darunter ($weitere).
 * - Nichts zu tun: ruhig(), eine Zeile mit Haekchen.
 *
 * fuer_faelligkeiten() baut den Schritt aus den Faelligkeiten der Quellen,
 * so wie "Meine Lehre" und der Dashboard-Block ihn zeigen. Plugins mit
 * eigener Logik, etwa die Lerndokumentation, rufen render() mit ihren
 * Texten auf.
 */
final class naechster_schritt {
    /**
     * Der Kasten mit einem Schritt.
     *
     * @param string $titelzeile Kleine Zeile ueber dem Titel, etwa "Dein nächster Schritt" oder "Überfällig · 2"
     * @param string $titel Was zu tun ist
     * @param string $zeile Frist oder kurze Erklaerung, leer ohne
     * @param string $kontext Kleine graue Zeile, etwa der laufende Einsatz, leer ohne
     * @param string $aktionen Fertiges HTML der Schaltflaechen, leer ohne
     * @param bool $ueberfaellig Titelzeile und Frist rot
     * @param array $weitere Weitere ueberfaellige Aufgaben, je [text, zeile, aktionen (HTML)]
     * @return string HTML
     */
    public static function render(
        string $titelzeile,
        string $titel,
        string $zeile = '',
        string $kontext = '',
        string $aktionen = '',
        bool $ueberfaellig = false,
        array $weitere = []
    ): string {
        global $OUTPUT;

        return $OUTPUT->render_from_template('local_berufsbildung/naechster_schritt', [
            'ruhig' => false,
            'ueberfaellig' => $ueberfaellig,
            'titelzeile' => $titelzeile,
            'titel' => $titel,
            'haszeile' => $zeile !== '',
            'zeile' => $zeile,
            'haskontext' => $kontext !== '',
            'kontext' => $kontext,
            'hasaktionen' => $aktionen !== '',
            'aktionen' => $aktionen,
            'hasweitere' => !empty($weitere),
            'weitere' => array_values(array_map(static fn (array $w): array => [
                'text' => (string) ($w['text'] ?? ''),
                'zeile' => (string) ($w['zeile'] ?? ''),
                'aktionen' => (string) ($w['aktionen'] ?? ''),
            ], $weitere)),
        ]);
    }

    /**
     * Der Kasten, wenn nichts ansteht: eine Zeile mit Haekchen.
     *
     * @param string $text Etwa "Gerade ist nichts fällig."
     * @param string $kontext Kleine graue Zeile, leer ohne
     * @param string $aktionen Fertiges HTML, etwa "Neuen Eintrag erfassen", leer ohne
     * @return string HTML
     */
    public static function ruhig(string $text, string $kontext = '', string $aktionen = ''): string {
        global $OUTPUT;

        return $OUTPUT->render_from_template('local_berufsbildung/naechster_schritt', [
            'ruhig' => true,
            'ueberfaellig' => false,
            'titel' => $text,
            'haskontext' => $kontext !== '',
            'kontext' => $kontext,
            'hasaktionen' => $aktionen !== '',
            'aktionen' => $aktionen,
            'hasweitere' => false,
            'weitere' => [],
        ]);
    }

    /**
     * Der Schritt aus eigenen Faelligkeiten: alles Ueberfaellige (das
     * aelteste gross, die weiteren kompakt), sonst die naechste kommende
     * Aufgabe, sonst ruhig.
     *
     * @param faelligkeit[] $eigene Die eigenen Aufgaben (faelligkeit::im_kalender_von()), nach Frist sortiert
     * @param int $jetzt
     * @param string $nebenaktionen Fertiges HTML weiterer Schaltflaechen, etwa umrandete Erfassen-Links
     * @param string $kontext Kleine graue Zeile, leer ohne
     * @return string HTML
     */
    public static function fuer_faelligkeiten(array $eigene, int $jetzt, string $nebenaktionen = '', string $kontext = ''): string {
        $ueberfaellig = array_values(array_filter($eigene, static fn (faelligkeit $f): bool => $f->ist_ueberfaellig($jetzt)));
        $kommend = array_values(array_filter($eigene, static fn (faelligkeit $f): bool => !$f->ist_ueberfaellig($jetzt)));

        if (!empty($ueberfaellig)) {
            $erste = array_shift($ueberfaellig);
            $weitere = array_map(static fn (faelligkeit $f): array => [
                'text' => $f->eigene_bezeichnung,
                'zeile' => self::wann($f->datum, $jetzt),
                'aktionen' => self::knopf($f, 'btn-outline-primary btn-sm'),
            ], $ueberfaellig);

            return self::render(
                get_string('schritt:ueberfaellig', 'local_berufsbildung', count($weitere) + 1),
                $erste->eigene_bezeichnung,
                self::wann($erste->datum, $jetzt),
                $kontext,
                self::knopf($erste, 'btn-primary') . $nebenaktionen,
                true,
                $weitere
            );
        }
        if (!empty($kommend)) {
            return self::render(
                get_string('schritt:dein', 'local_berufsbildung'),
                $kommend[0]->eigene_bezeichnung,
                self::wann($kommend[0]->datum, $jetzt),
                $kontext,
                self::knopf($kommend[0], 'btn-primary') . $nebenaktionen
            );
        }

        return self::ruhig(get_string('schritt:nichts', 'local_berufsbildung'), $kontext, $nebenaktionen);
    }

    /**
     * Die Schaltflaeche zu einer Faelligkeit, beschriftet mit ihrer Handlung.
     *
     * @param faelligkeit $faelligkeit
     * @param string $klassen Etwa "btn-primary"
     * @return string HTML
     */
    private static function knopf(faelligkeit $faelligkeit, string $klassen): string {
        return html_writer::link(
            new moodle_url($faelligkeit->url),
            $faelligkeit->aktion ?? get_string('schritt:oeffnen', 'local_berufsbildung'),
            ['class' => 'btn ' . $klassen]
        );
    }

    /**
     * Frist als kurzer Text: "heute", "morgen", "in 5 Tagen", "seit 3
     * Tagen überfällig", mit Datum ("Fr., 31.07.").
     *
     * @param int $datum
     * @param int $jetzt
     * @return string
     */
    public static function wann(int $datum, int $jetzt): string {
        $tage = (int) round((usergetmidnight($datum) - usergetmidnight($jetzt)) / DAYSECS);
        // Ohne fixday: Moodle striche sonst die Null nur beim Tag ("3.01.").
        $a = (object) [
            'tage' => abs($tage),
            'datum' => userdate($datum, get_string('schritt:strftime', 'local_berufsbildung'), 99, false),
        ];
        if ($tage < 0) {
            return get_string($tage === -1 ? 'schritt:wann_seit_gestern' : 'schritt:wann_seit_tagen', 'local_berufsbildung', $a);
        }

        return get_string(match ($tage) {
            0 => 'schritt:wann_heute',
            1 => 'schritt:wann_morgen',
            default => 'schritt:wann_in_tagen',
        }, 'local_berufsbildung', $a);
    }
}
