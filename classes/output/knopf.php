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
 * Schaltflaechen in einheitlicher Gestalt.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

use html_writer;
use moodle_url;

/**
 * Schaltflaechen auf den Seiten der Berufsbildung (ab 2.3.0): je Bereich
 * hoechstens eine Hauptaktion (gefuellt blau), alle uebrigen Aktionen
 * umrandet blau. Grau bleibt Formularen vorbehalten (Filtern, Suchen,
 * Abbrechen, Zwischenspeichern, deaktiviert), wie in Moodles Formularen.
 *
 * Fuer Wege ohne Aenderung (GET) ein Link statt single_button(): dessen
 * Nebenschaltflaeche ist immer grau, eine umrandete Variante kennt er nicht.
 */
final class knopf {
    /**
     * Die Hauptaktion eines Bereichs.
     *
     * @param moodle_url|string $url
     * @param string $text
     * @param array $attribute Weitere Attribute; eine Klasse wird angehaengt
     * @return string HTML
     */
    public static function haupt(moodle_url|string $url, string $text, array $attribute = []): string {
        return self::link($url, $text, 'btn btn-primary', $attribute);
    }

    /**
     * Eine Nebenaktion, etwa PDF, Vorschau oder Verwalten.
     *
     * @param moodle_url|string $url
     * @param string $text
     * @param array $attribute Weitere Attribute; eine Klasse wird angehaengt, etwa "btn-sm"
     * @return string HTML
     */
    public static function neben(moodle_url|string $url, string $text, array $attribute = []): string {
        return self::link($url, $text, 'btn btn-outline-primary', $attribute);
    }

    /**
     * Eine Aktion, die etwas aendert (POST mit sesskey), ueber Moodles
     * single_button. Dessen Nebenschaltflaeche ist grau; sie wird hier
     * umrandet blau, eine loeschende umrandet rot. Eine Hauptaktion
     * (single_button::BUTTON_PRIMARY) bleibt, wie sie ist.
     *
     * @param \core\output\single_button $knopf
     * @param bool $loeschen Entfernt etwas endgueltig
     * @return string HTML
     */
    public static function post(\core\output\single_button $knopf, bool $loeschen = false): string {
        global $OUTPUT;

        $html = $OUTPUT->render($knopf);
        if ($knopf->type !== \core\output\single_button::BUTTON_SECONDARY) {
            return $html;
        }

        return str_replace('btn btn-secondary', $loeschen ? 'btn btn-outline-danger' : 'btn btn-outline-primary', $html);
    }

    /**
     * Ein Link in Gestalt einer Schaltflaeche.
     *
     * @param moodle_url|string $url
     * @param string $text
     * @param string $klassen
     * @param array $attribute
     * @return string HTML
     */
    private static function link(moodle_url|string $url, string $text, string $klassen, array $attribute): string {
        if (!empty($attribute['class'])) {
            $klassen .= ' ' . $attribute['class'];
        }
        $attribute['class'] = $klassen;

        return html_writer::link($url, $text, $attribute);
    }
}
