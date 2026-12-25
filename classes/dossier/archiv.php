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
 * Das Gesamtdossier als ZIP-Datei.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\dossier;

use core\exception\moodle_exception;
use core\user;

/**
 * Packt die Dateien des Dossiers in ein ZIP, ein Ordner je Bereich. Die
 * Datei liegt im Verzeichnis der Anfrage und verschwindet mit ihr.
 */
final class archiv {
    /**
     * Erstellt das ZIP. Laesst sich eine Datei nicht lesen, entsteht keines:
     * ein stillschweigend unvollstaendiges waere schlimmer als keines.
     *
     * @param dokument[] $dokumente Dokumente mit Datei
     * @return string Pfad der ZIP-Datei
     * @throws moodle_exception
     */
    public static function erstellen(array $dokumente): string {
        $eintraege = self::eintraege($dokumente);
        if ($eintraege === []) {
            throw new moodle_exception('dossier:keine_dokumente', 'local_berufsbildung');
        }

        $pfad = make_request_directory() . '/dossier.zip';
        if (!get_file_packer('application/zip')->archive_to_pathname($eintraege, $pfad, false)) {
            throw new moodle_exception('dossier:zip_fehler', 'local_berufsbildung');
        }

        return $pfad;
    }

    /**
     * Die Pfade im ZIP mit ihren Dateien. Gleiche Namen im selben Ordner
     * erhalten einen Zaehler, auch wenn sie sich nur in der Schreibweise
     * unterscheiden: Windows ueberschriebe sonst beim Entpacken.
     *
     * @param dokument[] $dokumente
     * @return array<string, \stored_file>
     */
    public static function eintraege(array $dokumente): array {
        $eintraege = [];
        $vergeben = [];
        foreach ($dokumente as $dokument) {
            if ($dokument->datei === null) {
                continue;
            }
            $ordner = clean_filename($dokument->bereich);
            $name = $dokument->datei->get_filename();
            $basis = pathinfo($name, PATHINFO_FILENAME);
            $endung = pathinfo($name, PATHINFO_EXTENSION);
            $pfad = $ordner . '/' . $name;
            for ($zaehler = 2; isset($vergeben[\core_text::strtolower($pfad)]); $zaehler++) {
                $pfad = $ordner . '/' . $basis . '_' . $zaehler . ($endung !== '' ? '.' . $endung : '');
            }
            $vergeben[\core_text::strtolower($pfad)] = true;
            $eintraege[$pfad] = $dokument->datei;
        }

        return $eintraege;
    }

    /**
     * Dateiname fuer den Download: Name der Person und Datum.
     *
     * @param int $lernendeid
     * @return string
     */
    public static function dateiname(int $lernendeid): string {
        $person = user::get_user($lernendeid);
        $teile = array_filter([
            'dossier',
            $person ? $person->lastname : '',
            $person ? $person->firstname : '',
            date('Y-m-d', \core\di::get(\core\clock::class)->time()),
        ], static fn (string $teil): bool => $teil !== '');

        return clean_filename(implode('_', $teile)) . '.zip';
    }
}
