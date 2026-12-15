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
 * Scheduled Task: den Versetzungsplan taeglich aus der letzten Lieferung nachziehen.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\task;

use core\task\scheduled_task;
use local_berufsbildung\versetzungsplan\import_service;

/**
 * Geplante Aufgabe: Einsaetze aus der letzten Lieferung nachziehen
 * (import_service::nachziehen()). Neue Zuordnungen loesen das sofort aus
 * (ziehe_plan_nach_sofort); taeglich braucht es fuer alles, was ohne
 * Aenderung an einer Zuordnung wirksam wird, vor allem eine vorgezogene
 * Zuordnung, deren Beginn erreicht ist.
 */
class ziehe_plan_nach extends scheduled_task {
    /**
     * Anzeigename der geplanten Aufgabe.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task:ziehe_plan_nach', 'local_berufsbildung');
    }

    /**
     * Fuehrt die geplante Aufgabe aus.
     *
     */
    public function execute(): void {
        $ergebnis = (new import_service())->nachziehen(0);

        mtrace($ergebnis === null
            ? 'local_berufsbildung: Versetzungsplan, nichts nachzuziehen.'
            : sprintf(
                'local_berufsbildung: Versetzungsplan nachgezogen, %d geaenderte Einsaetze.',
                count($ergebnis['aenderungen'])
            ));
    }
}
