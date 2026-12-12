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
 * Wertobjekt: ein beschrifteter Text einer Dokumentation.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\nachweis;

/**
 * Etwa "Taetigkeit" mit ihrem Text. Die Beschriftung kommt aus der Quelle.
 */
class dokumentation_teil {
    /**
     * Konstruktor.
     *
     * @param string $titel Beschriftung
     * @param string $text Reiner Text, Absaetze mit Zeilenumbruch
     */
    public function __construct(
        /** @var string Beschriftung. */
        public readonly string $titel,
        /** @var string Reiner Text. */
        public readonly string $text,
    ) {
    }
}
