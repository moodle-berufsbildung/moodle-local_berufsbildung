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
 * Verschickte Vorwarnungen vor der Loeschung.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\persistent;

use core\persistent;

/**
 * Haelt fest, wem die bevorstehende Loeschung der Daten einer lernenden
 * Person schon gemeldet wurde, und fuer welchen Termin. Verschiebt sich der
 * Termin, wird erneut gewarnt. Verschwindet mit den Daten der Person.
 */
final class loeschwarnung extends persistent {
    /** Datenbanktabelle der Vorwarnungen. */
    const TABLE = 'local_berufsbildung_loeschwarnung';

    /**
     * Definiert die persistierten Eigenschaften.
     *
     * @return array
     */
    protected static function define_properties(): array {
        return [
            'lernendeid' => ['type' => PARAM_INT],
            'empfaengerid' => ['type' => PARAM_INT],
            'loeschung_ab' => ['type' => PARAM_INT],
            'gesendet_am' => ['type' => PARAM_INT],
        ];
    }
}
