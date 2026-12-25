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
 * Die Dokumente des Gesamtdossiers einer Person.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\dossier;

use local_berufsbildung\api;
use local_berufsbildung\hook\dossier_sammeln;
use local_berufsbildung\local\hooks;

/**
 * Das Gesamtdossier: alle fertigen Dokumente einer lernenden Person aus den
 * aufsetzenden Plugins, so wie die angemeldete Person sie einzeln oeffnen
 * darf. Es wird bei jedem Aufruf neu zusammengestellt und nirgends abgelegt:
 * eine gespeicherte Kopie unterliefe die Aufbewahrungsfristen.
 */
final class sammlung {
    /**
     * Ueber fuer() anlegen.
     *
     * @param dokument[] $dokumente
     * @param string[] $gescheitert Komponenten, deren Beitrag scheiterte
     */
    private function __construct(
        /** @var dokument[] Nach Plugin geordnet. */
        public readonly array $dokumente,
        /** @var string[] Komponenten, deren Beitrag scheiterte. */
        public readonly array $gescheitert
    ) {
    }

    /**
     * Darf die angemeldete Person das Dossier oeffnen? Die lernende Person
     * das eigene, sonst wer heute zustaendig ist oder es am Ende der Lehre
     * war. Das Ausbildungsende zaehlt erst, wenn es vorbei ist - sonst
     * berechtigte eine erst kuenftig beginnende Zuordnung schon heute.
     *
     * Bewusst ohne Weg fuer die Leitung: sie erhaelt keinen gemeinsamen
     * Zugriff auf Leistungsdaten. Welche Dokumente darin stehen,
     * entscheidet jedes Plugin mit seinen eigenen Rechten.
     *
     * @param int $lernendeid
     * @return bool
     */
    public static function darf_sehen(int $lernendeid): bool {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return false;
        }
        if ((int) $USER->id === $lernendeid) {
            return true;
        }

        $stichtag = api::ist_ausbildung_beendet($lernendeid) ? api::get_ausbildungsende($lernendeid) : null;

        return api::is_zustaendig_heute_oder_am((int) $USER->id, $lernendeid, $stichtag);
    }

    /**
     * Stellt das Dossier zusammen. Die Berechtigung prueft der Aufrufer mit
     * darf_sehen(). Scheitert ein Plugin, steht es in $gescheitert, statt
     * still zu fehlen.
     *
     * @param int $lernendeid
     * @return self
     */
    public static function fuer(int $lernendeid): self {
        $dokumente = [];
        $gescheitert = [];

        foreach (hooks::ausloesen(new dossier_sammeln())->angemeldet() as $komponente => $closures) {
            foreach ($closures as $closure) {
                try {
                    $beitrag = array_map(static fn (dokument $dokument): dokument => $dokument, $closure($lernendeid));
                    $dokumente = array_merge($dokumente, array_values($beitrag));
                } catch (\Throwable $e) {
                    debugging(
                        "local_berufsbildung: Dossier-Beitrag von {$komponente} gescheitert: " . $e->getMessage(),
                        DEBUG_DEVELOPER
                    );
                    $gescheitert[$komponente] = $komponente;
                }
            }
        }

        return new self($dokumente, array_values($gescheitert));
    }

    /**
     * Die Dokumente mit Datei.
     *
     * @return dokument[]
     */
    public function mit_datei(): array {
        return array_values(array_filter($this->dokumente, static fn (dokument $d): bool => $d->datei !== null));
    }

    /**
     * Die Dokumente je Bereich, in der gemeldeten Reihenfolge.
     *
     * @return array<string, dokument[]>
     */
    public function je_bereich(): array {
        $je = [];
        foreach ($this->dokumente as $dokument) {
            $je[$dokument->bereich][] = $dokument;
        }

        return $je;
    }
}
