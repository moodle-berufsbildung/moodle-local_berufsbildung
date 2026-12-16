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
 * Ausloesen der Sammel-Hooks und Uebergang von den alten lib.php-Callbacks.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\local;

use core\exception\coding_exception;

/**
 * Die Sammel-Hooks unter local_berufsbildung\hook ersetzen seit 3.0.0 die
 * Callbacks <komponente>_berufsbildung_*() in lib.php (docs/konzept.md
 * Abschnitt 6).
 *
 * Fehlerisolation: Moodles Hook-Manager faengt Fehler einzelner Callbacks
 * nicht ab. Die Hook-Callbacks melden deshalb nur an (eine Quelle, eine
 * Closure oder Daten); was sie anmelden, ruft local_berufsbildung danach je
 * Plugin in try/catch auf. Scheitert trotzdem schon das Anmelden, fehlt der
 * Beitrag aller Plugins nach dem scheiternden - das meldet debugging().
 *
 * Uebergang: Ein Plugin, das noch den alten Callback hat, liefert weiter ueber
 * alte_callbacks(). Moodle ueberspringt dort den alten Callback eines Plugins,
 * das den Hook schon bedient (die Hooks tragen replaces_callbacks), und meldet
 * die uebrigen als veraltet. Entfaellt mit 4.0.
 */
final class hooks {
    /**
     * Loest einen Sammel-Hook aus. Waehrend Installation und Upgrade nicht,
     * wie get_plugins_with_function(): Plugins sind dann womoeglich erst
     * halb eingerichtet.
     *
     * @param object $hook
     * @return object Derselbe Hook, mit dem, was die Plugins angemeldet haben
     */
    public static function ausloesen(object $hook): object {
        global $CFG;

        if (during_initial_install() || isset($CFG->upgraderunning)) {
            return $hook;
        }
        try {
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
        } catch (\Throwable $e) {
            debugging('local_berufsbildung: ' . get_class($hook) . ' gescheitert: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        return $hook;
    }

    /**
     * Die alten lib.php-Callbacks der Plugins, die den ersetzenden Hook noch
     * nicht bedienen.
     *
     * @param string $callback z.B. 'berufsbildung_hilfe'
     * @return array<string, string> Funktionsname je Komponente
     */
    public static function alte_callbacks(string $callback): array {
        $je = [];
        foreach (get_plugins_with_function($callback, 'lib.php', true, true) as $typ => $funktionen) {
            foreach ($funktionen as $plugin => $funktion) {
                $je[$typ . '_' . $plugin] = $funktion;
            }
        }
        ksort($je);

        return $je;
    }

    /**
     * Ruft je Komponente auf, was beigesteuert wird: die ueber den Hook
     * angemeldeten Closures und, fuer Plugins ohne den Hook, den alten
     * Callback. Jeder Aufruf steht fuer sich in try/catch; scheitert einer,
     * fehlt nur dieser Beitrag.
     *
     * @param array $angemeldet Closures je Komponente (\Closure[]), aus dem Hook
     * @param string $callback Der ersetzte alte Callback, z.B. 'berufsbildung_hilfe'
     * @param array $argumente Argumente fuer Closures und alte Callbacks
     * @return array Alle gelieferten Elemente, nach Komponente geordnet
     */
    public static function beitraege(array $angemeldet, string $callback, array $argumente = []): array {
        $je = $angemeldet;
        foreach (self::alte_callbacks($callback) as $komponente => $funktion) {
            $je[$komponente][] = $funktion;
        }
        ksort($je);

        $beitraege = [];
        foreach ($je as $komponente => $aufrufbare) {
            foreach ($aufrufbare as $aufrufbar) {
                try {
                    $geliefert = $aufrufbar(...$argumente);
                    foreach ($geliefert as $einzel) {
                        $beitraege[] = $einzel;
                    }
                } catch (\Throwable $e) {
                    debugging(
                        "local_berufsbildung: Beitrag von {$komponente} ({$callback}) gescheitert: " . $e->getMessage(),
                        DEBUG_DEVELOPER
                    );
                }
            }
        }

        return $beitraege;
    }

    /**
     * Prueft den Namen der meldenden Komponente.
     *
     * @param string $komponente z.B. local_bildungsbericht
     * @return string Derselbe Name
     * @throws coding_exception wenn es kein gueltiger Komponentenname ist
     */
    public static function komponente(string $komponente): string {
        if ($komponente === '' || clean_param($komponente, PARAM_COMPONENT) !== $komponente) {
            throw new coding_exception('Ungueltiger Komponentenname: ' . $komponente);
        }

        return $komponente;
    }
}
