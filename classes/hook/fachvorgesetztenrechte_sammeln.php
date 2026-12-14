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
 * Hook: die Capabilities der Rolle Fachvorgesetzte sammeln.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\hook;

use local_berufsbildung\local\hooks;

/**
 * Sammelt die Capabilities, die aufsetzende Plugins der Rolle 'berufsbildung_fachvorgesetzt'
 * brauchen. service\fachvorgesetztenrolle_service vergibt sie und stellt sie wieder her,
 * falls die Rolle sie verliert, etwa durch "Rolle zuruecksetzen"; so kennt
 * das Basis-Plugin keine fremde Capability beim Namen.
 *
 * Ersetzt den Callback <komponente>_berufsbildung_fachvorgesetzt_capabilities() in lib.php.
 */
#[\core\attribute\label('Capabilities der Rolle Fachvorgesetzte (berufsbildung_fachvorgesetzt) sammeln.')]
#[\core\attribute\tags('local_berufsbildung')]
#[\core\attribute\hook\replaces_callbacks('berufsbildung_fachvorgesetzt_capabilities')]
final class fachvorgesetztenrechte_sammeln {
    /** @var array<string, string[]> Die gemeldeten Capabilities je Komponente. */
    private array $capabilities = [];

    /**
     * Meldet Capabilities eines Plugins an.
     *
     * @param string $komponente Das meldende Plugin, z.B. local_bildungsbericht
     * @param string[] $capabilities Namen wie 'local/bildungsbericht:auswertung'
     */
    public function hinzufuegen(string $komponente, array $capabilities): void {
        $komponente = hooks::komponente($komponente);
        foreach ($capabilities as $capability) {
            $this->capabilities[$komponente][] = (string) $capability;
        }
    }

    /**
     * Alle gemeldeten Capabilities, ohne Doppelte.
     *
     * @return string[]
     */
    public function capabilities(): array {
        $capabilities = $this->capabilities;
        ksort($capabilities);
        return array_values(array_unique(array_merge([], ...array_values($capabilities))));
    }
}
