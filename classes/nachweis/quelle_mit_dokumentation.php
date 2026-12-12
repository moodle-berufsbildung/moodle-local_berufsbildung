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
 * Optionale Zusatzschnittstelle fuer Quellen mit ausfuehrlicher Dokumentation.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\nachweis;

/**
 * Zusaetzlich zu `provider` implementierbar von Quellen, deren Nachweise
 * mehr sind als eine Zeile - etwa ein Lerndoku-Eintrag mit Taetigkeit,
 * Reflexion und Bildern. Ein Bericht kann sie damit vollstaendig
 * wiedergeben, ohne die Tabellen oder Klassen der Quelle zu kennen.
 *
 * Die Quelle liefert nur, was sie selbst als bestaetigt betrachtet (bei der
 * Lerndokumentation: visierte Eintraege), und dieselbe Auswahl wie in
 * get_nachweise(). Die Zustaendigkeit prueft der Collector, bevor er fragt
 * (Architekturregel 7).
 *
 * Getrennt von `provider` gehalten, damit eine Quelle ohne solche Inhalte
 * nichts implementieren muss.
 */
interface quelle_mit_dokumentation {
    /**
     * Die dokumentierten Nachweise im Zeitraum, aelteste zuerst.
     *
     * @param int $lernendeid
     * @param int $von Timestamp
     * @param int $bis Timestamp
     * @return dokumentation[]
     */
    public function get_dokumentation(int $lernendeid, int $von, int $bis): array;
}
