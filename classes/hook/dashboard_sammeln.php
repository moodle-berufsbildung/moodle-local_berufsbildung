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
 * Hook: die Teile des Dashboard-Blocks sammeln.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\hook;

use local_berufsbildung\local\hooks;

/**
 * Sammelt die Teile, die aufsetzende Plugins dem Dashboard-Block
 * (block_berufsbildung) beisteuern, fuer die Person in $userid. Ein Plugin
 * meldet eine Closure an, die ihre Teile liefert (meist keinen oder einen)
 * und selbst prueft, wer was sehen darf. dashboard\teil::alle() ruft sie
 * danach je Plugin auf; scheitert eine, fehlt nur der Teil dieses Plugins -
 * das Dashboard ist die Startseite.
 *
 * Ersetzt den Callback <komponente>_berufsbildung_dashboard() in lib.php.
 */
#[\core\attribute\label('Teile des Dashboard-Blocks (block_berufsbildung) für eine Person sammeln.')]
#[\core\attribute\tags('local_berufsbildung')]
#[\core\attribute\hook\replaces_callbacks('berufsbildung_dashboard')]
final class dashboard_sammeln {
    /** @var int Die Person, fuer die das Dashboard gezeigt wird. */
    public readonly int $userid;

    /** @var array<string, \Closure[]> Die angemeldeten Closures je Komponente. */
    private array $angemeldet = [];

    /**
     * Haelt fest, fuer wen gesammelt wird.
     *
     * @param int $userid Die Person, fuer die das Dashboard gezeigt wird
     */
    public function __construct(int $userid) {
        $this->userid = $userid;
    }

    /**
     * Meldet eine Closure eines Plugins an.
     *
     * @param string $komponente Das meldende Plugin, z.B. local_bildungsbericht
     * @param \Closure $closure function(int $userid): \local_berufsbildung\dashboard\teil[]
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
