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
 * Der gemeinsame Baustein "Hinweis".
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

/**
 * Ein Hinweis auf einer Arbeitsseite, etwa "Noch nicht abgeschlossen" mit
 * einer Liste (ab 2.3.0). Sieht aus wie der naechste Schritt: weisse Karte,
 * Symbol und Titel farbig, keine farbige Flaeche. Gelb (WARNUNG) fuer
 * Handlungsbedarf, der keine ueberschrittene Frist ist; blau (INFO) fuer
 * eine Erklaerung.
 *
 * Nicht fuer kurze Meldungen nach einer Handlung (dafuer redirect() mit
 * Moodles Benachrichtigung) und nicht fuer Hinweise in Formularen oder auf
 * der Hilfeseite.
 */
final class hinweis {
    /** Gelb: Handlungsbedarf. */
    public const WARNUNG = 'warnung';
    /** Blau: Erklaerung. */
    public const INFO = 'info';

    /**
     * Der Hinweis als HTML.
     *
     * @param string $titel Kurzer Titel, leer ohne
     * @param string $inhalt Fertiges HTML
     * @param string $ton WARNUNG oder INFO
     * @return string HTML
     */
    public static function render(string $titel, string $inhalt, string $ton = self::WARNUNG): string {
        global $OUTPUT;

        return $OUTPUT->render_from_template('local_berufsbildung/hinweis', self::kontext($titel, $inhalt, $ton));
    }

    /**
     * Die Template-Daten, fuer Templates, die den Hinweis einbinden
     * ({{< local_berufsbildung/hinweis}} mit eigenem {{$inhalt}}).
     *
     * @param string $titel
     * @param string $inhalt Fertiges HTML, leer wenn das Template den Block fuellt
     * @param string $ton
     * @return array
     */
    public static function kontext(string $titel, string $inhalt = '', string $ton = self::WARNUNG): array {
        return [
            'warnung' => $ton !== self::INFO,
            'hastitel' => $titel !== '',
            'titel' => $titel,
            'inhalt' => $inhalt,
        ];
    }
}
