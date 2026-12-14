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
 * Hook: die Abschnitte der Hilfeseite sammeln.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\hook;

use local_berufsbildung\local\hooks;

/**
 * Sammelt die Anleitungen der aufsetzenden Plugins fuer die Hilfeseite
 * (hilfe.php). Ein Plugin meldet eine Closure an, die seine Abschnitte liefert,
 * nur die, deren Seiten die angemeldete Person oeffnen kann. hilfe\sammlung
 * ruft sie danach je Plugin auf; scheitert eine, fehlen nur die Abschnitte
 * dieses Plugins.
 *
 * Ersetzt den Callback <komponente>_berufsbildung_hilfe() in lib.php.
 */
#[\core\attribute\label('Abschnitte der Hilfeseite von local_berufsbildung sammeln.')]
#[\core\attribute\tags('local_berufsbildung')]
#[\core\attribute\hook\replaces_callbacks('berufsbildung_hilfe')]
final class hilfe_sammeln {
    /** @var array<string, \Closure[]> Die angemeldeten Closures je Komponente. */
    private array $angemeldet = [];

    /**
     * Meldet eine Closure eines Plugins an.
     *
     * @param string $komponente Das meldende Plugin, z.B. local_bildungsbericht
     * @param \Closure $closure function(): \local_berufsbildung\hilfe\abschnitt[]
     */
    public function hinzufuegen(string $komponente, \Closure $closure): void {
        $this->angemeldet[hooks::komponente($komponente)][] = $closure;
    }

    /**
     * Die angemeldeten Closures je Komponente, nach Komponente sortiert.
     *
     * @return array<string, \Closure[]>
     */
    public function angemeldet(): array {
        $angemeldet = $this->angemeldet;
        ksort($angemeldet);
        return $angemeldet;
    }
}
