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
 * Geplante Aufgabe: vor der Loeschung der Ausbildungsdaten warnen.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\task;

use core\task\scheduled_task;
use local_berufsbildung\service\loeschwarnung_service;

/**
 * Geplante Aufgabe: vor der Loeschung der Ausbildungsdaten warnen.
 */
class warne_vor_loeschung extends scheduled_task {
    /**
     * Anzeigename der geplanten Aufgabe.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task:warne_vor_loeschung', 'local_berufsbildung');
    }

    /**
     * Fuehrt die geplante Aufgabe aus.
     *
     */
    public function execute(): void {
        $ergebnis = (new loeschwarnung_service())->warne();

        mtrace(sprintf(
            'local_berufsbildung: %d Warnung(en) vor der Loeschung verschickt, %d gescheitert.',
            $ergebnis['gesendet'],
            $ergebnis['gescheitert']
        ));
    }
}
