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
 * Der gemeinsame Baustein "Kopfangaben".
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

/**
 * Die Kopfangaben eines Dokuments (ab 2.4.0): unter der Ueberschrift eine
 * Zeile mit grauen Symbolen und grauem Text, etwa Zeitraum, Frist, Fassung.
 * Nebenknoepfe stehen rechts davon, auf dem Handy darunter in voller Breite.
 *
 * Regeln (docs/gestaltung.md, "Kopfangaben"): Daten lang
 * (datum::lang/zeitraum_lang), keine Uhrzeit, leere Angaben weglassen,
 * hoechstens fuenf. Der Status gehoert als Badge neben die Ueberschrift,
 * Knoepfe nie in die Zeile.
 */
final class kopfangaben {
    /** Symbol fuer einen Zeitraum. */
    public const ZEITRAUM = 'fa-calendar';
    /** Symbol fuer eine Frist. */
    public const FRIST = 'fa-clock';
    /** Symbol fuer eine Fassung oder Vorlage. */
    public const FASSUNG = 'fa-file-lines';
    /** Symbol fuer eine Person. */
    public const PERSON = 'fa-user';
    /** Symbol fuer einen Einsatz oder Ort. */
    public const EINSATZ = 'fa-location-dot';
    /** Symbol fuer ein Semester. */
    public const SEMESTER = 'fa-layer-group';
    /** Symbol fuer einen Kurs. */
    public const KURS = 'fa-book';
    /** Symbol fuer eine fruehere Fassung. */
    public const VERLAUF = 'fa-clock-rotate-left';
    /** Symbol fuer einen Beruf. */
    public const BERUF = 'fa-briefcase';
    /** Symbol fuer einen Betrieb. */
    public const BETRIEB = 'fa-building';

    /**
     * Eine Angabe.
     *
     * @param string $symbol Eine der Konstanten
     * @param string $html Fertiges HTML, Text mit s() maskiert
     * @return array
     */
    public static function angabe(string $symbol, string $html): array {
        return ['symbol' => $symbol, 'text' => $html];
    }

    /**
     * Die Kopfangaben als HTML, mit Ueberschrift, wenn eine gegeben ist.
     *
     * @param array $angaben Aus angabe(); leere Texte fallen weg
     * @param string[] $aktionen Fertige Knoepfe (knopf::neben), rechts
     * @param string $titel Ueberschrift (h2), Klartext, leer ohne
     * @param string $badge Fertiges Status-Badge neben der Ueberschrift
     * @return string HTML, leer wenn es nichts zu zeigen gibt
     */
    public static function render(array $angaben, array $aktionen = [], string $titel = '', string $badge = ''): string {
        global $OUTPUT;

        $kontext = self::kontext($angaben, $aktionen, $titel, $badge);
        if (!$kontext['hastitel'] && !$kontext['hasangaben'] && !$kontext['hasaktionen']) {
            return '';
        }

        return $OUTPUT->render_from_template('local_berufsbildung/kopfangaben', $kontext);
    }

    /**
     * Die Template-Daten.
     *
     * @param array $angaben
     * @param string[] $aktionen
     * @param string $titel
     * @param string $badge
     * @return array
     */
    public static function kontext(array $angaben, array $aktionen = [], string $titel = '', string $badge = ''): array {
        $angaben = array_values(array_filter(
            $angaben,
            static fn(array $angabe): bool => trim((string) ($angabe['text'] ?? '')) !== ''
        ));
        $aktionen = array_values(array_filter($aktionen, static fn(string $aktion): bool => $aktion !== ''));

        return [
            'eingebettet' => false,
            'hastitel' => $titel !== '',
            'titel' => $titel,
            'badge' => $badge,
            'hasangaben' => !empty($angaben),
            'angaben' => $angaben,
            'hasaktionen' => !empty($aktionen),
            'aktionen' => array_map(static fn(string $aktion): array => ['html' => $aktion], $aktionen),
        ];
    }
}
