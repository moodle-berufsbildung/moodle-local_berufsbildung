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
 * Ein Dokument im Gesamtdossier.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\dossier;

use core\url;
use stored_file;

/**
 * Was ein aufsetzendes Plugin ueber hook\dossier_sammeln meldet: eine
 * abgelegte PDF-Datei oder die Angabe, dass es zu einem fertigen Dokument
 * noch keine gibt. Fehlendes wird genannt, damit niemand ein
 * unvollstaendiges ZIP fuer vollstaendig haelt.
 */
final class dokument {
    /**
     * Ueber vorhanden() und fehlt() anlegen.
     *
     * @param string $bereich Bereich und Ordner im ZIP, z.B. "Bildungsberichte"
     * @param string $bezeichnung Klartext, z.B. "3. Semester"
     * @param stored_file|null $datei
     * @param string $hinweis Klartext, leer ohne
     * @param url|null $url Wo sich das Fehlende beheben laesst
     * @param string $aktion Beschriftung des Links
     */
    private function __construct(
        /** @var string Bereich und Ordner im ZIP. */
        public readonly string $bereich,
        /** @var string Bezeichnung als Klartext. */
        public readonly string $bezeichnung,
        /** @var stored_file|null Die abgelegte Datei, null wenn sie fehlt. */
        public readonly ?stored_file $datei,
        /** @var string Hinweis als Klartext, leer ohne. */
        public readonly string $hinweis,
        /** @var url|null Wo sich das Fehlende beheben laesst. */
        public readonly ?url $url,
        /** @var string Beschriftung des Links. */
        public readonly string $aktion
    ) {
    }

    /**
     * Ein Dokument mit abgelegter Datei.
     *
     * @param string $bereich
     * @param string $bezeichnung
     * @param stored_file $datei
     * @param string $hinweis Etwa dass die Datei nicht mehr aktuell ist
     * @param url|null $url
     * @param string $aktion
     * @return self
     */
    public static function vorhanden(
        string $bereich,
        string $bezeichnung,
        stored_file $datei,
        string $hinweis = '',
        ?url $url = null,
        string $aktion = ''
    ): self {
        return new self($bereich, $bezeichnung, $datei, $hinweis, $url, $aktion);
    }

    /**
     * Ein Dokument, zu dem es noch keine Datei gibt.
     *
     * @param string $bereich
     * @param string $bezeichnung
     * @param string $hinweis Weshalb sie fehlt
     * @param url|null $url
     * @param string $aktion
     * @return self
     */
    public static function fehlt(
        string $bereich,
        string $bezeichnung,
        string $hinweis,
        ?url $url = null,
        string $aktion = ''
    ): self {
        return new self($bereich, $bezeichnung, null, $hinweis, $url, $aktion);
    }
}
