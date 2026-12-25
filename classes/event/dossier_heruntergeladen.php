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
 * Ausgeloest, wenn jemand das Gesamtdossier einer Person herunterlaedt.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\event;

use core\exception\coding_exception;
use core\url;

/**
 * Im Benutzerkontext der lernenden Person, relateduserid ist sie selbst.
 * Das ZIP ist eine vollstaendige Kopie der Ausbildungsunterlagen; das Log
 * haelt fest, wer eine hat.
 */
class dossier_heruntergeladen extends \core\event\base {
    /**
     * Setzt die Grundeigenschaften des Events.
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Lokalisierter Eventname.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:dossier_heruntergeladen', 'local_berufsbildung');
    }

    /**
     * Beschreibung fuer den Log-Bericht.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' downloaded the dossier of the user with id '{$this->relateduserid}' " .
            "with '{$this->other['anzahl']}' documents.";
    }

    /**
     * Link zum Dossier.
     *
     * @return url
     */
    public function get_url() {
        return new url('/local/berufsbildung/dossier.php', ['userid' => $this->relateduserid]);
    }

    /**
     * Prueft die uebergebenen Daten.
     */
    protected function validate_data() {
        parent::validate_data();

        if (!isset($this->relateduserid)) {
            throw new coding_exception('The relateduserid must be set.');
        }
        if (!isset($this->other['anzahl'])) {
            throw new coding_exception('The anzahl must be set in other.');
        }
    }

    /**
     * Wird nie mit einem Kurs wiederhergestellt.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
