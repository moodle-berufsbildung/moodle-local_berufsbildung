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
 * Wertobjekt: ein ausfuehrlich dokumentierter Nachweis.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\nachweis;

/**
 * Was eine `quelle_mit_dokumentation` liefert. Texte sind reiner Text;
 * Bilder sind bereits verkleinert, damit ein Bericht sie ohne Kenntnis der
 * Quelle einbetten und festhalten kann.
 */
class dokumentation {
    /**
     * Konstruktor.
     *
     * @param string $quellekey Schluessel der liefernden Quelle
     * @param string $titel
     * @param int $datum Timestamp der dokumentierten Arbeit
     * @param string $abteilung Abteilung zum Datum, leer wenn unbekannt
     * @param int[] $competencyids Zugeordnete Kompetenzen aus core_competency
     * @param dokumentation_teil[] $teile Beschriftete Texte, z. B. Taetigkeit und Reflexion
     * @param dokumentation_bild[] $bilder
     * @param int|null $bestaetigtam Zeitpunkt der Bestaetigung (Visum)
     * @param string $bestaetigtvon Name der bestaetigenden Person
     */
    public function __construct(
        /** @var string Schluessel der liefernden Quelle. */
        public readonly string $quellekey,
        /** @var string Titel. */
        public readonly string $titel,
        /** @var int Timestamp der dokumentierten Arbeit. */
        public readonly int $datum,
        /** @var string Abteilung zum Datum, leer wenn unbekannt. */
        public readonly string $abteilung,
        /** @var int[] Zugeordnete Kompetenzen aus core_competency. */
        public readonly array $competencyids,
        /** @var dokumentation_teil[] Beschriftete Texte. */
        public readonly array $teile,
        /** @var dokumentation_bild[] Bilder. */
        public readonly array $bilder,
        /** @var int|null Zeitpunkt der Bestaetigung. */
        public readonly ?int $bestaetigtam,
        /** @var string Name der bestaetigenden Person. */
        public readonly string $bestaetigtvon,
    ) {
    }
}
