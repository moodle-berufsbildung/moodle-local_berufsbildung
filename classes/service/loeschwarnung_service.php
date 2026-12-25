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
 * Warnt vor der Loeschung der Ausbildungsdaten.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\service;

use core\url;
use core\user;
use local_berufsbildung\api;
use local_berufsbildung\output\datum;
use local_berufsbildung\persistent\loeschwarnung;
use local_berufsbildung\persistent\zuordnung;

/**
 * Meldet einige Tage vor dem Ende der Aufbewahrungsfrist, dass die Daten
 * einer Person geloescht werden, mit dem Link zum Gesamtdossier: der
 * lernenden Person und wer heute zustaendig ist oder es am Lehrende war.
 * Aufgerufen von task\warne_vor_loeschung.
 *
 * Die Warnung haelt die Loeschung nicht auf: ein gesperrtes Konto oder eine
 * gescheiterte Mitteilung darf nicht zu unbefristeter Aufbewahrung fuehren.
 */
class loeschwarnung_service {
    /** Name des Nachrichtentyps, siehe db/messages.php. */
    public const NACHRICHT = 'loeschwarnung';

    /** Vorlauf in Tagen ohne Einstellung. */
    public const STANDARD_TAGE = 30;

    /**
     * Vorlauf in Tagen.
     *
     * @return int 0 heisst ausgeschaltet
     */
    public static function tage(): int {
        $wert = get_config('local_berufsbildung', 'loeschwarnung_tage');
        if ($wert === false || trim((string) $wert) === '') {
            return self::STANDARD_TAGE;
        }

        return min(365, max(0, (int) $wert));
    }

    /**
     * Verschickt die faelligen Warnungen, je Empfaenger/in und Termin
     * einmal. Was sich nicht verschicken laesst, versucht der naechste Lauf
     * wieder.
     *
     * @return array{gesendet: int, gescheitert: int}
     */
    public function warne(): array {
        $ergebnis = ['gesendet' => 0, 'gescheitert' => 0];
        $tage = self::tage();
        if ($tage === 0) {
            return $ergebnis;
        }

        $jetzt = \core\di::get(\core\clock::class)->time();
        $retention = new zuordnung_retention_service();

        foreach ($this->lernende() as $lernendeid) {
            $termin = $retention->loeschtermin($lernendeid);
            if ($termin === null || $termin > $jetzt + $tage * DAYSECS) {
                continue;
            }
            foreach ($this->empfaenger($lernendeid) as $empfaenger) {
                $eintrag = loeschwarnung::get_record([
                    'lernendeid' => $lernendeid,
                    'empfaengerid' => (int) $empfaenger->id,
                ]) ?: null;
                if ($eintrag !== null && (int) $eintrag->get('loeschung_ab') === $termin) {
                    continue;
                }
                if (!$this->sende($empfaenger, $lernendeid, max($termin, $jetzt))) {
                    $ergebnis['gescheitert']++;
                    continue;
                }
                $eintrag ??= new loeschwarnung(0, (object) [
                    'lernendeid' => $lernendeid,
                    'empfaengerid' => (int) $empfaenger->id,
                ]);
                $eintrag->set('loeschung_ab', $termin);
                $eintrag->set('gesendet_am', $jetzt);
                $eintrag->save();
                $ergebnis['gesendet']++;
            }
        }

        return $ergebnis;
    }

    /**
     * Wer Ausbildungsdaten haben kann: alle je Zugeordneten und alle mit
     * Beruf und Jahrgang im Profil - eine Lerndokumentation entsteht auch
     * ohne Zuordnung.
     *
     * @return int[]
     */
    private function lernende(): array {
        global $DB;

        $zugeordnete = $DB->get_fieldset_sql('SELECT DISTINCT lernendeid FROM {' . zuordnung::TABLE . '}');

        return array_values(array_unique(array_merge(
            array_map('intval', $zugeordnete),
            zuordnung_uebersicht_service::personen_mit_lehrdaten()
        )));
    }

    /**
     * Die lernende Person und ihre heute oder am Lehrende Zustaendigen,
     * ohne geloeschte und gesperrte Konten.
     *
     * @param int $lernendeid
     * @return \stdClass[]
     */
    private function empfaenger(int $lernendeid): array {
        $ids = array_unique(array_map('intval', array_merge(
            [$lernendeid],
            api::get_berufsbildner_for($lernendeid),
            api::get_berufsbildner_for($lernendeid, api::get_ausbildungsende($lernendeid))
        )));

        return array_filter(array_map(
            static fn (int $id) => user::get_user($id),
            $ids
        ), static fn ($person): bool => $person && !$person->deleted && !$person->suspended);
    }

    /**
     * Verschickt eine Warnung.
     *
     * @param \stdClass $empfaenger
     * @param int $lernendeid
     * @param int $termin Timestamp
     * @return bool
     */
    private function sende(\stdClass $empfaenger, int $lernendeid, int $termin): bool {
        $lernende = user::get_user($lernendeid);
        $variante = (int) $empfaenger->id === $lernendeid ? 'eigen' : 'fremd';
        $url = new url('/local/berufsbildung/dossier.php', ['userid' => $lernendeid]);
        $a = (object) [
            'name' => $lernende ? fullname($lernende) : '-',
            'datum' => datum::lang($termin),
            'url' => $url->out(false),
        ];
        $betreff = get_string("loeschwarnung:betreff_{$variante}", 'local_berufsbildung', $a);

        $nachricht = new \core\message\message();
        $nachricht->component = 'local_berufsbildung';
        $nachricht->name = self::NACHRICHT;
        $nachricht->userfrom = user::get_noreply_user();
        $nachricht->userto = $empfaenger;
        $nachricht->subject = $betreff;
        $nachricht->fullmessage = get_string("loeschwarnung:text_{$variante}", 'local_berufsbildung', $a);
        $nachricht->fullmessageformat = FORMAT_PLAIN;
        $nachricht->fullmessagehtml = '';
        $nachricht->smallmessage = $betreff;
        $nachricht->notification = 1;
        $nachricht->contexturl = $url->out(false);
        $nachricht->contexturlname = get_string('loeschwarnung:link', 'local_berufsbildung');

        return message_send($nachricht) !== false;
    }
}
