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
 * Datumsformate fuer alle Plugins der Berufsbildung.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

/**
 * Vier Formate, ueberall gleich (ab 2.3.0):
 *
 * - zahl(): "01.08.26" - in Tabellen, Karten und Zeitraeumen.
 * - zeitraum(): "01.08.26 – 31.01.27".
 * - kurz(): "Fr., 31.07." - Fristen in der Naehe, meist mit "in 5 Tagen"
 *   (naechster_schritt::wann()).
 * - lang(): "31. Juli 2026" - im Fliesstext und in Kopfangaben.
 *
 * Ohne fixday: Moodle striche sonst nur beim Tag die fuehrende Null
 * ("1.08.26" neben "31.01.27").
 */
final class datum {
    /**
     * Zahlendatum, etwa "01.08.26".
     *
     * @param int $zeitpunkt
     * @return string
     */
    public static function zahl(int $zeitpunkt): string {
        return userdate($zeitpunkt, get_string('strftimedatefullshort', 'langconfig'), 99, false);
    }

    /**
     * Zeitraum, etwa "01.08.26 – 31.01.27".
     *
     * @param int $von
     * @param int $bis
     * @return string
     */
    public static function zeitraum(int $von, int $bis): string {
        return self::zahl($von) . ' – ' . self::zahl($bis);
    }

    /**
     * Kurz mit Wochentag, etwa "Fr., 31.07.".
     *
     * @param int $zeitpunkt
     * @return string
     */
    public static function kurz(int $zeitpunkt): string {
        return userdate($zeitpunkt, get_string('schritt:strftime', 'local_berufsbildung'), 99, false);
    }

    /**
     * Ausgeschrieben, etwa "31. Juli 2026".
     *
     * @param int $zeitpunkt
     * @return string
     */
    public static function lang(int $zeitpunkt): string {
        return userdate($zeitpunkt, get_string('strftimedate', 'langconfig'));
    }

    /**
     * Zeitraum lang: "1. August 2026 – 31. Januar 2027", fuer Kopfangaben.
     *
     * @param int $von
     * @param int $bis
     * @return string
     */
    public static function zeitraum_lang(int $von, int $bis): string {
        return self::lang($von) . ' – ' . self::lang($bis);
    }
}
