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
 * Hook: die Dokumente des Gesamtdossiers sammeln.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\hook;

use local_berufsbildung\local\hooks;

/**
 * Sammelt die fertigen Dokumente der aufsetzenden Plugins fuer das
 * Gesamtdossier einer Person (dossier.php). Ein Plugin meldet eine Closure
 * an, die zu einer lernenden Person seine Dokumente liefert, und zwar nur
 * die, welche die angemeldete Person dort auch einzeln oeffnen darf -
 * local_berufsbildung prueft keine fremden Rechte. dossier\sammlung ruft sie
 * je Plugin abgesichert auf.
 */
#[\core\attribute\label('Fertige Dokumente für das Gesamtdossier von local_berufsbildung sammeln.')]
#[\core\attribute\tags('local_berufsbildung')]
final class dossier_sammeln {
    /** @var array<string, \Closure[]> Die angemeldeten Closures je Komponente. */
    private array $angemeldet = [];

    /**
     * Meldet eine Closure eines Plugins an.
     *
     * @param string $komponente Das meldende Plugin, z.B. local_bildungsbericht
     * @param \Closure $closure function(int $lernendeid): \local_berufsbildung\dossier\dokument[]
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
