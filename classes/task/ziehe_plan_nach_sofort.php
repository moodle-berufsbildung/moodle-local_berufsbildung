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
 * Adhoc Task: den Versetzungsplan nach einer neuen Zuordnung nachziehen.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\task;

use core\task\adhoc_task;
use local_berufsbildung\versetzungsplan\import_service;

/**
 * Einmalige Aufgabe: Einsaetze aus der letzten Lieferung nachziehen
 * (import_service::nachziehen()), eingeplant von zuordnung_service, sobald
 * eine Zuordnung angelegt oder wieder geoeffnet wurde. Als Aufgabe statt
 * direkt, damit das Speichern der Zuordnung nicht auf den Import wartet und
 * der Kohorten-Sync bei vielen neuen Zuordnungen nur einmal nachzieht.
 *
 * Custom data: {ausgeloest_von: int} - die Person, die die Zuordnung
 * gespeichert hat; sie steht im Verlauf als ausfuehrend.
 */
class ziehe_plan_nach_sofort extends adhoc_task {
    /**
     * Plant das Nachziehen ein. Eine schon wartende Aufgabe derselben Person
     * genuegt, sie liest den Stand beim Ausfuehren.
     *
     * @param int $ausgeloestvon userid, 0 = System
     */
    public static function einplanen(int $ausgeloestvon): void {
        $task = new self();
        $task->set_custom_data(['ausgeloest_von' => $ausgeloestvon]);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Fuehrt die Aufgabe aus.
     *
     */
    public function execute(): void {
        $daten = $this->get_custom_data();
        $ergebnis = (new import_service())->nachziehen((int) ($daten->ausgeloest_von ?? 0));

        mtrace($ergebnis === null
            ? 'local_berufsbildung: Versetzungsplan, nichts nachzuziehen.'
            : sprintf(
                'local_berufsbildung: Versetzungsplan nachgezogen, %d geaenderte Einsaetze.',
                count($ergebnis['aenderungen'])
            ));
    }
}
