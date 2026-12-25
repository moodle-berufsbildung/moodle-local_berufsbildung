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
 * Daten der Seite "Zuordnungen": je lernende Person eine Zeile.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\service;

use local_berufsbildung\api;

/**
 * Liest alle Zuordnungen einmal und buendelt sie je lernende Person und
 * Status. Dazu die Befunde fuer den Hinweis "Zu klaeren": wer keine
 * Hauptverantwortung hat, wer in der Lehre ist und keine Zuordnung hat und
 * wessen Hauptverantwortung bald ohne Nachfolge endet.
 *
 * Der Status folgt derselben Regel wie die Tabelle im Report-Builder
 * (reportbuilder\local\entities\zuordnung): geplant, solange der Beginn in
 * der Zukunft liegt; beendet, sobald gueltig_bis vorbei ist; sonst laufend.
 */
final class zuordnung_uebersicht_service {
    /** Beginnt erst. */
    public const GEPLANT = 'geplant';
    /** Gilt jetzt. */
    public const LAUFEND = 'laufend';
    /** Vorbei. */
    public const BEENDET = 'beendet';

    /** Alle Status, in der Reihenfolge der Reiter. */
    public const STATUS = [self::LAUFEND, self::GEPLANT, self::BEENDET];

    /** So viele Tage im Voraus meldet der Hinweis eine endende Hauptverantwortung. */
    public const VORLAUF_TAGE = 30;

    /** @var \stdClass[]|null Alle Zuordnungen, nach id. */
    private ?array $zuordnungen = null;

    /**
     * Konstruktor.
     *
     * @param int $jetzt Zeitpunkt, an dem der Status gilt
     */
    public function __construct(
        /** @var int Zeitpunkt, an dem der Status gilt */
        private readonly int $jetzt,
    ) {
    }

    /**
     * Status einer Zuordnung zum Zeitpunkt.
     *
     * @param int $von gueltig_von
     * @param int|null $bis gueltig_bis, null fuer offen
     * @param int $jetzt
     * @return string GEPLANT, LAUFEND oder BEENDET
     */
    public static function status(int $von, ?int $bis, int $jetzt): string {
        if ($von > $jetzt) {
            return self::GEPLANT;
        }
        if ($bis !== null && $bis < $jetzt) {
            return self::BEENDET;
        }

        return self::LAUFEND;
    }

    /**
     * Alle Zuordnungen mit Status und Herkunft, nach id.
     *
     * Jede hat id, lernendeid, berufsbildnerid, rolle, beruf, gueltig_von,
     * gueltig_bis (int oder null), kohorte (Name der verknuepften globalen
     * Gruppe, null fuer manuell) und status.
     *
     * @return \stdClass[]
     */
    public function zuordnungen(): array {
        global $DB;

        if ($this->zuordnungen !== null) {
            return $this->zuordnungen;
        }

        $datensaetze = $DB->get_records_sql(
            'SELECT z.id, z.lernendeid, z.berufsbildnerid, z.rolle, z.beruf, z.gueltig_von, z.gueltig_bis,
                    c.name AS kohorte
               FROM {local_berufsbildung_zuordnung} z
          LEFT JOIN {local_berufsbildung_kohorten_link} kl ON kl.id = z.kohorten_link_id
          LEFT JOIN {cohort} c ON c.id = kl.cohortid
           ORDER BY z.gueltig_von, z.id'
        );

        $this->zuordnungen = [];
        foreach ($datensaetze as $datensatz) {
            $bis = $datensatz->gueltig_bis !== null ? (int) $datensatz->gueltig_bis : null;
            $this->zuordnungen[(int) $datensatz->id] = (object) [
                'id' => (int) $datensatz->id,
                'lernendeid' => (int) $datensatz->lernendeid,
                'berufsbildnerid' => (int) $datensatz->berufsbildnerid,
                'rolle' => (string) $datensatz->rolle,
                'beruf' => trim((string) $datensatz->beruf),
                'gueltig_von' => (int) $datensatz->gueltig_von,
                'gueltig_bis' => $bis,
                'kohorte' => $datensatz->kohorte !== null ? (string) $datensatz->kohorte : null,
                'status' => self::status((int) $datensatz->gueltig_von, $bis, $this->jetzt),
            ];
        }

        return $this->zuordnungen;
    }

    /**
     * Die Zuordnungen eines Status, je lernende Person und Rolle.
     *
     * Im Status LAUFEND kommen die geplanten Zuordnungen derselben Person
     * als 'folge' dazu, damit ein geplanter Wechsel in der Zeile steht.
     *
     * @param string $status GEPLANT, LAUFEND oder BEENDET
     * @return array Nach lernendeid: ['hauptverantwortlich' => \stdClass[],
     *     'stellvertretung' => \stdClass[], 'folge' => \stdClass[]], je nach gueltig_von
     */
    public function nach_lernenden(string $status): array {
        $leer = ['hauptverantwortlich' => [], 'stellvertretung' => [], 'folge' => []];

        $gruppen = [];
        foreach ($this->zuordnungen() as $zuordnung) {
            if ($zuordnung->status === $status) {
                $gruppen[$zuordnung->lernendeid] ??= $leer;
                $gruppen[$zuordnung->lernendeid][$this->rollenschluessel($zuordnung->rolle)][] = $zuordnung;
            }
        }

        if ($status === self::LAUFEND) {
            foreach ($this->zuordnungen() as $zuordnung) {
                if ($zuordnung->status === self::GEPLANT && isset($gruppen[$zuordnung->lernendeid])) {
                    $gruppen[$zuordnung->lernendeid]['folge'][] = $zuordnung;
                }
            }
        }

        return $gruppen;
    }

    /**
     * Wie viele lernende Personen je Status mindestens eine Zuordnung haben.
     *
     * @return int[] Nach Status
     */
    public function anzahlen(): array {
        $personen = array_fill_keys(self::STATUS, []);
        foreach ($this->zuordnungen() as $zuordnung) {
            $personen[$zuordnung->status][$zuordnung->lernendeid] = true;
        }

        return array_map('count', $personen);
    }

    /**
     * Personen mit laufender Zuordnung, aber ohne laufende Hauptverantwortung.
     *
     * @return int[] lernendeids
     */
    public function ohne_hauptverantwortung(): array {
        $ohne = [];
        foreach ($this->nach_lernenden(self::LAUFEND) as $lernendeid => $gruppe) {
            if ($gruppe['hauptverantwortlich'] === []) {
                $ohne[] = (int) $lernendeid;
            }
        }

        return $ohne;
    }

    /**
     * Personen, deren Lehre laeuft, die aber keine laufende Zuordnung haben.
     * Extern nur im ueK Teilnehmende zaehlen nicht: sie haben ihre
     * Berufsbildnerin oder ihren Berufsbildner ausserhalb.
     *
     * @return int[] lernendeids
     */
    public function ohne_zuordnung(): array {
        $zugeordnet = [];
        foreach ($this->zuordnungen() as $zuordnung) {
            if ($zuordnung->status === self::LAUFEND) {
                $zugeordnet[$zuordnung->lernendeid] = true;
            }
        }

        $extern = array_flip($this->uek_externe());
        $ohne = [];
        foreach (self::personen_mit_lehrdaten() as $userid) {
            if (isset($zugeordnet[$userid]) || isset($extern[$userid])) {
                continue;
            }
            if (api::get_ausbildungsstand($userid, $this->jetzt) !== null) {
                $ohne[] = $userid;
            }
        }

        return $ohne;
    }

    /**
     * Laufende Hauptverantwortungen, die innerhalb von VORLAUF_TAGE enden,
     * ohne dass eine weitere folgt. Endet die Lehre ohnehin mit ihr, ist das
     * kein Befund.
     *
     * @return \stdClass[] Die Zuordnungen, die zuerst endende zuerst
     */
    public function endende_hauptverantwortung(): array {
        $grenze = $this->jetzt + self::VORLAUF_TAGE * DAYSECS;

        $endend = [];
        foreach ($this->nach_lernenden(self::LAUFEND) as $lernendeid => $gruppe) {
            foreach ($gruppe['hauptverantwortlich'] as $zuordnung) {
                if ($zuordnung->gueltig_bis === null || $zuordnung->gueltig_bis > $grenze) {
                    continue;
                }
                if ($this->hat_folgende_hauptverantwortung($gruppe['folge'], $zuordnung->gueltig_bis)) {
                    continue;
                }
                $ende = api::get_ausbildungsende((int) $lernendeid);
                if ($ende !== null && $zuordnung->gueltig_bis >= $ende - DAYSECS) {
                    continue;
                }
                $endend[] = $zuordnung;
            }
        }

        usort($endend, static fn (\stdClass $a, \stdClass $b): int => $a->gueltig_bis <=> $b->gueltig_bis);

        return $endend;
    }

    /**
     * Personen, die extern nur im ueK teilnehmen.
     *
     * @return int[] userids
     */
    public function uek_externe(): array {
        global $DB;

        return array_map('intval', $DB->get_fieldset_select(
            'local_berufsbildung_teilnahmeprofil',
            'userid',
            'art = :art',
            ['art' => api::TEILNAHMEART_UEK_EXTERN]
        ));
    }

    /**
     * Aktive Konten mit Beruf und Jahrgang im Profil - die Kandidaten fuer
     * eine laufende Lehre. Ob sie laeuft, entscheidet get_ausbildungsstand().
     *
     * @return int[] userids
     */
    public static function personen_mit_lehrdaten(): array {
        global $DB;

        $feldberuf = get_config('local_berufsbildung', 'profilefield_beruf') ?: 'beruf';
        $feldjahrgang = get_config('local_berufsbildung', 'profilefield_jahrgang') ?: 'jahrgang';

        $leer = $DB->sql_isnotempty('user_info_data', 'd.data', false, true);

        return array_map('intval', $DB->get_fieldset_sql(
            "SELECT u.id
               FROM {user} u
               JOIN {user_info_data} d ON d.userid = u.id
               JOIN {user_info_field} f ON f.id = d.fieldid
              WHERE u.deleted = 0 AND u.suspended = 0
                AND f.shortname IN (:feldberuf, :feldjahrgang)
                AND {$leer}
           GROUP BY u.id
             HAVING COUNT(DISTINCT f.id) = 2",
            ['feldberuf' => $feldberuf, 'feldjahrgang' => $feldjahrgang]
        ));
    }

    /**
     * Folgt auf ein Ende eine geplante Hauptverantwortung?
     *
     * @param \stdClass[] $folge Geplante Zuordnungen derselben Person
     * @param int $ende gueltig_bis der endenden Zuordnung
     * @return bool
     */
    private function hat_folgende_hauptverantwortung(array $folge, int $ende): bool {
        foreach ($folge as $zuordnung) {
            if ($zuordnung->rolle === 'hauptverantwortlich' && $zuordnung->gueltig_von > $ende) {
                return true;
            }
        }

        return false;
    }

    /**
     * Rolle als Schluessel der Gruppe. Unbekannte Werte zaehlen als
     * Stellvertretung: nur 'hauptverantwortlich' macht hauptverantwortlich.
     *
     * @param string $rolle
     * @return string
     */
    private function rollenschluessel(string $rolle): string {
        return $rolle === 'hauptverantwortlich' ? 'hauptverantwortlich' : 'stellvertretung';
    }
}
