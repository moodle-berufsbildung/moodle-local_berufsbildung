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
 * Leere Zustaende in einheitlicher Gestalt.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

use core\output\html_writer;

/**
 * "Es gibt noch nichts" als grauer Satz, nie als farbiger Kasten (ab
 * 2.3.1). "Alles erledigt" ist etwas anderes: dafuer das Template
 * local_berufsbildung/erledigt.
 */
final class leer {
    /**
     * Der Satz fuer eine leere Liste oder Seite.
     *
     * @param string $text Etwa "Es liegen keine Kompetenznachweise vor."
     * @return string HTML
     */
    public static function render(string $text): string {
        return html_writer::tag('p', $text, ['class' => 'text-muted local-berufsbildung-leer']);
    }
}
