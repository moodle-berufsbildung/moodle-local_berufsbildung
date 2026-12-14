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
 * Hook: die Nachweisquellen des Nachweis-Collectors sammeln.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\hook;

use local_berufsbildung\local\hooks;
use local_berufsbildung\nachweis\provider;

/**
 * Sammelt die Nachweisquellen der aufsetzenden Plugins fuer den
 * Nachweis-Collector (nachweis\collector). Ein Plugin mit mehreren Quellen
 * meldet jede einzeln an. Die Zustaendigkeit prueft der Collector, bevor er
 * eine Quelle fragt - nie die Quelle selbst.
 *
 * Ersetzt den Callback <komponente>_berufsbildung_nachweis_provider() in
 * lib.php.
 */
#[\core\attribute\label('Nachweisquellen für den Nachweis-Collector von local_berufsbildung sammeln.')]
#[\core\attribute\tags('local_berufsbildung')]
#[\core\attribute\hook\replaces_callbacks('berufsbildung_nachweis_provider')]
final class nachweisquellen_sammeln {
    /** @var array<string, provider[]> Die gemeldeten Quellen je Komponente. */
    private array $quellen = [];

    /**
     * Meldet eine Nachweisquelle an.
     *
     * @param string $komponente Das meldende Plugin, z.B. local_lerndokumentation
     * @param provider $provider Die Quelle
     */
    public function hinzufuegen(string $komponente, provider $provider): void {
        $this->quellen[hooks::komponente($komponente)][] = $provider;
    }

    /**
     * Die gemeldeten Quellen je Komponente, nach Komponente sortiert.
     *
     * @return array<string, provider[]>
     */
    public function quellen(): array {
        $quellen = $this->quellen;
        ksort($quellen);
        return $quellen;
    }
}
