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
 * Die vier Toene fuer Status in allen Plugins der Berufsbildung.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

use core\output\html_writer;

/**
 * Eine Sprache fuer den Stand eines Dokuments, ueber alle Plugins gleich
 * (ab 2.3.0). Jeder Status gehoert zu genau einem Ton:
 *
 * - OFFEN (grau): noch nicht begonnen oder nicht fertig, etwa ein Entwurf.
 * - WARTET (blau): von dieser Seite fertig, wartet auf jemand anderen, etwa
 *   freigegeben, aber noch nicht besprochen; auch "laeuft gerade".
 * - ERLEDIGT (gruen): ganz erledigt, etwa besprochen oder visiert.
 * - UEBERFAELLIG (rot): nur fuer eine ueberschrittene Frist, zusaetzlich zum
 *   Status, nie statt ihm.
 *
 * Gezeigt werden sie als ruhige Badges (helle Flaeche, dunkle Schrift), nie
 * als kraeftige Farbflaeche. Fachliche Markierungen wie Kompetenz-Codes
 * oder die Marken im Kompetenzraster sind keine Status und bleiben eigen.
 */
final class status_ton {
    /** Grau: noch nicht fertig. */
    public const OFFEN = 'offen';
    /** Blau: wartet auf jemand anderen oder laeuft. */
    public const WARTET = 'wartet';
    /** Gruen: erledigt. */
    public const ERLEDIGT = 'erledigt';
    /** Rot: Frist ueberschritten. */
    public const UEBERFAELLIG = 'ueberfaellig';

    /** Badge-Klassen je Ton (Bootstrap 5.3, helle Flaeche, dunkle Schrift). */
    private const KLASSEN = [
        self::OFFEN => 'bg-secondary-subtle text-secondary-emphasis',
        self::WARTET => 'bg-primary-subtle text-primary-emphasis',
        self::ERLEDIGT => 'bg-success-subtle text-success-emphasis',
        self::UEBERFAELLIG => 'bg-danger-subtle text-danger-emphasis',
    ];

    /** Fuellfarbe von Balken und Leisten je Ton. */
    private const BALKEN = [
        self::OFFEN => 'bg-secondary',
        self::WARTET => 'bg-primary',
        self::ERLEDIGT => 'bg-success',
        self::UEBERFAELLIG => 'bg-danger',
    ];

    /**
     * Die Klassen eines Badges, ohne "badge" selbst - fuer Templates, die
     * das Element selbst schreiben.
     *
     * @param string $ton Eine der Konstanten
     * @return string
     */
    public static function klassen(string $ton): string {
        return self::KLASSEN[$ton] ?? self::KLASSEN[self::OFFEN];
    }

    /**
     * Ein Badge im Ton.
     *
     * @param string $text Schon fuer HTML aufbereitet
     * @param string $ton Eine der Konstanten
     * @param array $attribute Weitere Attribute; eine Klasse darin wird angehaengt
     * @return string HTML
     */
    public static function badge(string $text, string $ton, array $attribute = []): string {
        $klasse = 'badge ' . self::klassen($ton);
        if (!empty($attribute['class'])) {
            $klasse .= ' ' . $attribute['class'];
        }
        $attribute['class'] = $klasse;

        return html_writer::span($text, '', $attribute);
    }

    /**
     * Fuellfarbe eines Balkens oder einer Leiste im Ton.
     *
     * @param string $ton Eine der Konstanten
     * @return string
     */
    public static function balken(string $ton): string {
        return self::BALKEN[$ton] ?? self::BALKEN[self::OFFEN];
    }

    /**
     * Schriftfarbe fuer eine ueberschrittene Frist im Fliesstext.
     *
     * @return string
     */
    public static function text_ueberfaellig(): string {
        return 'text-danger-emphasis';
    }
}
