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
 * Der gemeinsame Baustein "Seitenkopf".
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

use core\url;
use local_berufsbildung\api;

/**
 * Der Kopf jeder Seite ueber eine Person (ab 2.4.0), in allen Plugins gleich:
 *
 * 1. Moodles Kopf mit Profilbild traegt Bereich und Person: "Bildungsberichte
 *    von Anna Muster", in der eigenen Sicht "Meine Bildungsberichte"
 *    (setzen()).
 * 2. Darunter grau die Lehre: "AU_EFZ · 1. Lehrjahr, Semester 1".
 * 3. In einem Dokument ein Link zurueck zur Uebersicht.
 * 4. Das Dokument als zweite Ueberschrift mit Status-Badge, darunter die
 *    Kopfangaben, Nebenknoepfe rechts (render()).
 */
final class seitenkopf {
    /**
     * Setzt Ueberschrift und Fenstertitel im Moodle-Kopf.
     *
     * @param int $lernendeid Die Person, um die es geht
     * @param string $eigen Titel in der eigenen Sicht ("Meine Bildungsberichte")
     * @param string $fremd Titel fuer alle anderen ("Bildungsberichte von Anna Muster")
     * @param string $dokument Das Dokument der Seite, fuer den Fenstertitel, leer ohne
     * @return string Die gesetzte Ueberschrift
     */
    public static function setzen(int $lernendeid, string $eigen, string $fremd, string $dokument = ''): string {
        global $PAGE, $USER;

        $kopf = (int) $USER->id === $lernendeid ? $eigen : $fremd;
        $PAGE->set_heading($kopf);
        $PAGE->set_title($dokument !== '' ? $dokument . ' – ' . $kopf : $kopf);

        return $kopf;
    }

    /**
     * Was unter Moodles Kopf steht: Lehre, Zurueck-Link, Dokument mit
     * Kopfangaben.
     *
     * @param int $lernendeid
     * @param array $optionen Alle freiwillig:
     *     zurueck   => [url, Text] Link zurueck zur Uebersicht
     *     titel     => Ueberschrift des Dokuments (h2), Klartext
     *     badge     => fertiges Status-Badge (status_ton::badge)
     *     angaben   => Kopfangaben aus kopfangaben::angabe()
     *     aktionen  => fertige Nebenknoepfe (knopf::neben)
     *     lehre     => false, um die Lehre-Zeile wegzulassen
     * @return string HTML
     */
    public static function render(int $lernendeid, array $optionen = []): string {
        global $OUTPUT;

        return $OUTPUT->render_from_template('local_berufsbildung/seitenkopf', self::kontext($lernendeid, $optionen));
    }

    /**
     * Die Template-Daten.
     *
     * @param int $lernendeid
     * @param array $optionen Wie bei render()
     * @return array
     */
    public static function kontext(int $lernendeid, array $optionen = []): array {
        $lehre = ($optionen['lehre'] ?? true) ? self::lehre($lernendeid) : '';
        $zurueck = $optionen['zurueck'] ?? null;
        $kopfangaben = kopfangaben::kontext(
            $optionen['angaben'] ?? [],
            $optionen['aktionen'] ?? [],
            (string) ($optionen['titel'] ?? ''),
            (string) ($optionen['badge'] ?? '')
        );
        $kopfangaben['eingebettet'] = true;

        return [
            'haslehre' => $lehre !== '',
            'lehre' => $lehre,
            'haszurueck' => $zurueck !== null,
            'zurueckurl' => $zurueck !== null ? (new url($zurueck[0]))->out(false) : '',
            'zuruecktext' => $zurueck !== null ? (string) $zurueck[1] : '',
            'haskopfangaben' => $kopfangaben['hastitel'] || $kopfangaben['hasangaben'] || $kopfangaben['hasaktionen'],
            'kopfangaben' => $kopfangaben,
        ];
    }

    /**
     * Die Lehre-Zeile, leer wenn die Lehre nicht (mehr) laeuft.
     *
     * @param int $lernendeid
     * @return string Klartext
     */
    public static function lehre(int $lernendeid): string {
        $stand = api::get_ausbildungsstand($lernendeid);
        if ($stand === null) {
            return '';
        }

        return get_string('seitenkopf:lehre', 'local_berufsbildung', (object) [
            'beruf' => $stand->beruf,
            'lehrjahr' => $stand->lehrjahr,
            'semester' => $stand->semester,
        ]);
    }
}
