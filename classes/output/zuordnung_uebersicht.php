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
 * Seite "Zuordnungen": je lernende Person eine Zeile.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

use core\output\action_menu;
use core\output\action_menu\link_secondary;
use core\output\html_writer;
use core\output\pix_icon;
use core\url;
use core\user;
use core_text;
use local_berufsbildung\api;
use local_berufsbildung\service\zuordnung_uebersicht_service as service;

/**
 * Baut die Template-Daten der Seite: Hinweis "Zu klaeren", Reiter nach
 * Status, Filter und je lernende Person eine Zeile mit Haupt- und
 * Stellvertretung nebeneinander. Die Tabelle mit einer Zeile je Zuordnung
 * und dem Export bleibt der Report (zuordnung_tabelle.php).
 */
final class zuordnung_uebersicht {
    /** Zeilen je Seite. */
    public const JE_SEITE = 50;

    /** So viele Namen nennt der Hinweis je Befund, die uebrigen als Zahl. */
    private const NAMEN_IM_HINWEIS = 5;

    /** @var \stdClass[] Konten nach id, fuer Namen und Sortierung. */
    private array $konten = [];

    /** @var array|null Befunde des Hinweises, einmal berechnet. */
    private ?array $befunde = null;

    /**
     * Konstruktor.
     *
     * @param service $service
     * @param string $status Aktiver Reiter
     * @param array $filter q (Text), bb (userid), beruf (Text), lehrjahr (int)
     * @param int $seite Ab 0
     * @param bool $darfaendern managezuordnung: Aktionen zeigen
     * @param int $jetzt
     */
    public function __construct(
        /** @var service Datenquelle */
        private readonly service $service,
        /** @var string Aktiver Reiter */
        private readonly string $status,
        /** @var array Gewaehlte Filter */
        private readonly array $filter,
        /** @var int Seite ab 0 */
        private readonly int $seite,
        /** @var bool Aktionen zeigen */
        private readonly bool $darfaendern,
        /** @var int Zeitpunkt */
        private readonly int $jetzt,
    ) {
    }

    /**
     * Die Seite unter dem Kopf, als HTML.
     *
     * @return string
     */
    public function render(): string {
        global $OUTPUT;

        return $OUTPUT->render_from_template('local_berufsbildung/zuordnung_uebersicht', $this->kontext());
    }

    /**
     * Die Template-Daten.
     *
     * @return array
     */
    public function kontext(): array {
        global $OUTPUT;

        api::profile_vorhalten();

        $gruppen = $this->service->nach_lernenden($this->status);
        $this->lade_konten($gruppen);

        $zeilen = [];
        foreach ($gruppen as $lernendeid => $gruppe) {
            $zeilen[] = $this->zeile((int) $lernendeid, $gruppe);
        }
        $schluessel = array_column($zeilen, 'sortierung');
        \core_collator::asort($schluessel);
        $zeilen = array_map(static fn (int $i): array => $zeilen[$i], array_keys($schluessel));

        $optionen = $this->filteroptionen($zeilen);
        $gefiltert = array_values(array_filter($zeilen, fn (array $zeile): bool => $this->passt($zeile)));
        $anzahl = count($gefiltert);
        $seitenzeilen = array_slice($gefiltert, $this->seite * self::JE_SEITE, self::JE_SEITE);
        foreach ($seitenzeilen as &$zeile) {
            $zeile['aktionen'] = $this->darfaendern ? $this->aktionen($zeile) : '';
            unset($zeile['zuordnungen'], $zeile['sortierung'], $zeile['suchtext'], $zeile['bbids']);
        }
        unset($zeile);

        $hatfilter = $this->hat_filter();
        $leertext = $hatfilter
            ? get_string('zuordnung:leer_filter', 'local_berufsbildung')
            : get_string('zuordnung:leer_' . $this->status, 'local_berufsbildung');

        return [
            'reiter' => $this->reiter(),
            'hinweis' => $this->status === service::LAUFEND ? $this->hinweis() : '',
            'erledigt' => $this->status === service::LAUFEND && !$this->hat_befunde(),
            'filter' => [
                'url' => (new url('/local/berufsbildung/zuordnung.php'))->out(false),
                'status' => $this->status,
                'q' => (string) ($this->filter['q'] ?? ''),
                'berufsbildner' => $optionen['berufsbildner'],
                'berufe' => $optionen['berufe'],
                'lehrjahre' => $optionen['lehrjahre'],
                'hatfilter' => $hatfilter,
                'zuruecksetzen' => (new url('/local/berufsbildung/zuordnung.php', ['status' => $this->status]))->out(false),
            ],
            'anzahl' => get_string('zuordnung:anzahl_lernende', 'local_berufsbildung', $anzahl),
            'datumspalte' => get_string('zuordnung:spalte_' . $this->status, 'local_berufsbildung'),
            'zeilen' => $seitenzeilen,
            'haszeilen' => $seitenzeilen !== [],
            'leer' => leer::render($leertext),
            'darfaendern' => $this->darfaendern,
            'seiten' => $OUTPUT->paging_bar($anzahl, $this->seite, self::JE_SEITE, $this->url()),
            'tabelle' => (new url('/local/berufsbildung/zuordnung_tabelle.php'))->out(false),
        ];
    }

    /**
     * Eine Zeile je lernende Person.
     *
     * @param int $lernendeid
     * @param array $gruppe Aus service::nach_lernenden()
     * @return array
     */
    private function zeile(int $lernendeid, array $gruppe): array {
        $alle = array_merge($gruppe['hauptverantwortlich'], $gruppe['stellvertretung']);
        $stand = api::get_ausbildungsstand($lernendeid, $this->jetzt);
        $beruf = $this->beruf($alle, $stand?->beruf);
        $konto = $this->konten[$lernendeid] ?? null;
        $name = $konto !== null ? fullname($konto) : '';

        $herkunft = [];
        foreach ($alle as $zuordnung) {
            $text = $zuordnung->kohorte !== null
                ? format_string($zuordnung->kohorte)
                : get_string('zuordnung:herkunft_manuell', 'local_berufsbildung');
            $herkunft[$text] = ['text' => $text, 'manuell' => $zuordnung->kohorte === null];
        }

        $haupt = $this->personen($gruppe['hauptverantwortlich'], $this->folge($gruppe['folge'], 'hauptverantwortlich'));
        $stv = $this->personen($gruppe['stellvertretung'], $this->folge($gruppe['folge'], 'stellvertretung'));

        $bbids = array_map(static fn (\stdClass $z): int => $z->berufsbildnerid, $alle);
        $suchtext = $name;
        foreach ($bbids as $bbid) {
            $suchtext .= ' ' . (isset($this->konten[$bbid]) ? fullname($this->konten[$bbid]) : '');
        }

        return [
            'lernendeid' => $lernendeid,
            'name' => $name,
            'profil' => (new url('/user/profile.php', ['id' => $lernendeid]))->out(false),
            'lehre' => $this->lehre($beruf, $stand?->lehrjahr),
            'beruf' => $beruf,
            'lehrjahr' => $stand?->lehrjahr,
            'extern' => api::ist_uek_extern($lernendeid),
            'haupt' => $haupt,
            'hauptfehlt' => $haupt === [] && $this->status === service::LAUFEND,
            'stv' => $stv,
            'herkunft' => array_values($herkunft),
            'datum' => $this->datum($alle),
            'zuordnungen' => array_merge($alle, $gruppe['folge']),
            'teilnahmeart' => api::get_teilnahmeart($lernendeid),
            'sortierung' => ($konto->lastname ?? '') . ' ' . ($konto->firstname ?? '') . ' ' . $lernendeid,
            'suchtext' => core_text::strtolower($suchtext),
            'bbids' => $bbids,
        ];
    }

    /**
     * Die Personen einer Rolle fuer eine Zelle, mit Enddatum oder
     * Zeitraum darunter und einem geplanten Wechsel.
     *
     * @param \stdClass[] $zuordnungen
     * @param \stdClass[] $folge Geplante derselben Rolle
     * @return array
     */
    private function personen(array $zuordnungen, array $folge): array {
        $personen = [];
        foreach ($zuordnungen as $zuordnung) {
            $personen[] = [
                'name' => $this->name($zuordnung->berufsbildnerid),
                'zusatz' => $this->zusatz($zuordnung),
                'folge' => false,
            ];
        }
        foreach ($folge as $zuordnung) {
            $personen[] = [
                'name' => $this->name($zuordnung->berufsbildnerid),
                'zusatz' => '',
                'folge' => true,
                'ab' => get_string('zuordnung:ab_datum', 'local_berufsbildung', datum::zahl($zuordnung->gueltig_von)),
                'abklassen' => status_ton::klassen(status_ton::WARTET),
            ];
        }

        return $personen;
    }

    /**
     * Grau unter dem Namen: laufend das Enddatum, beendet der Zeitraum.
     *
     * @param \stdClass $zuordnung
     * @return string
     */
    private function zusatz(\stdClass $zuordnung): string {
        if ($zuordnung->gueltig_bis === null) {
            return '';
        }
        if ($this->status === service::BEENDET) {
            return datum::zeitraum($zuordnung->gueltig_von, $zuordnung->gueltig_bis);
        }

        return get_string('zuordnung:bis_datum', 'local_berufsbildung', datum::zahl($zuordnung->gueltig_bis));
    }

    /**
     * Datum der Zeile: laufend seit dem fruehesten Beginn, geplant ab dem
     * fruehesten Beginn, beendet bis zum spaetesten Ende.
     *
     * @param \stdClass[] $zuordnungen
     * @return string
     */
    private function datum(array $zuordnungen): string {
        if ($zuordnungen === []) {
            return '';
        }
        if ($this->status === service::BEENDET) {
            return datum::zahl(max(array_map(static fn (\stdClass $z): int => (int) $z->gueltig_bis, $zuordnungen)));
        }

        return datum::zahl(min(array_map(static fn (\stdClass $z): int => $z->gueltig_von, $zuordnungen)));
    }

    /**
     * Geplante Zuordnungen einer Rolle.
     *
     * @param \stdClass[] $folge
     * @param string $rolle
     * @return \stdClass[]
     */
    private function folge(array $folge, string $rolle): array {
        return array_values(array_filter(
            $folge,
            static fn (\stdClass $z): bool => ($z->rolle === 'hauptverantwortlich') === ($rolle === 'hauptverantwortlich')
        ));
    }

    /**
     * Beruf der Zeile: aus der Zuordnung, sonst aus dem Profil.
     *
     * @param \stdClass[] $zuordnungen
     * @param string|null $profilberuf
     * @return string
     */
    private function beruf(array $zuordnungen, ?string $profilberuf): string {
        foreach ($zuordnungen as $zuordnung) {
            if ($zuordnung->beruf !== '') {
                return $zuordnung->beruf;
            }
        }

        return (string) $profilberuf;
    }

    /**
     * Graue Zeile unter dem Namen: "Konstrukteur/in · 3. Lehrjahr".
     *
     * @param string $beruf
     * @param int|null $lehrjahr
     * @return string
     */
    private function lehre(string $beruf, ?int $lehrjahr): string {
        if ($lehrjahr === null) {
            return $beruf;
        }
        if ($beruf === '') {
            return get_string('zuordnung:lehrjahr_nummer', 'local_berufsbildung', $lehrjahr);
        }

        return get_string('zuordnung:lehre', 'local_berufsbildung', (object) ['beruf' => $beruf, 'lehrjahr' => $lehrjahr]);
    }

    /**
     * Passt die Zeile zu den Filtern?
     *
     * @param array $zeile
     * @return bool
     */
    private function passt(array $zeile): bool {
        $q = core_text::strtolower(trim((string) ($this->filter['q'] ?? '')));
        if ($q !== '' && !str_contains($zeile['suchtext'], $q)) {
            return false;
        }
        $bb = (int) ($this->filter['bb'] ?? 0);
        if ($bb > 0 && !in_array($bb, $zeile['bbids'], true)) {
            return false;
        }
        $beruf = (string) ($this->filter['beruf'] ?? '');
        if ($beruf !== '' && $zeile['beruf'] !== $beruf) {
            return false;
        }
        $lehrjahr = (int) ($this->filter['lehrjahr'] ?? 0);

        return $lehrjahr === 0 || $zeile['lehrjahr'] === $lehrjahr;
    }

    /**
     * Ist ein Filter gesetzt?
     *
     * @return bool
     */
    private function hat_filter(): bool {
        return trim((string) ($this->filter['q'] ?? '')) !== ''
            || (int) ($this->filter['bb'] ?? 0) > 0
            || (string) ($this->filter['beruf'] ?? '') !== ''
            || (int) ($this->filter['lehrjahr'] ?? 0) > 0;
    }

    /**
     * Auswahl der Filter aus den Zeilen des Reiters.
     *
     * @param array $zeilen
     * @return array berufsbildner, berufe, lehrjahre: je [value, label, selected]
     */
    private function filteroptionen(array $zeilen): array {
        $bbs = [];
        $berufe = [];
        $lehrjahre = [];
        foreach ($zeilen as $zeile) {
            foreach ($zeile['bbids'] as $bbid) {
                $bbs[$bbid] = $this->name($bbid);
            }
            if ($zeile['beruf'] !== '') {
                $berufe[$zeile['beruf']] = $zeile['beruf'];
            }
            if ($zeile['lehrjahr'] !== null) {
                $lehrjahre[$zeile['lehrjahr']] = get_string('zuordnung:lehrjahr_nummer', 'local_berufsbildung', $zeile['lehrjahr']);
            }
        }
        \core_collator::asort($bbs);
        \core_collator::asort($berufe);
        ksort($lehrjahre);

        return [
            'berufsbildner' => $this->optionen($bbs, (string) (int) ($this->filter['bb'] ?? 0)),
            'berufe' => $this->optionen($berufe, (string) ($this->filter['beruf'] ?? '')),
            'lehrjahre' => $this->optionen($lehrjahre, (string) (int) ($this->filter['lehrjahr'] ?? 0)),
        ];
    }

    /**
     * Optionen einer Auswahl.
     *
     * @param array $werte Wert => Beschriftung
     * @param string $gewaehlt
     * @return array
     */
    private function optionen(array $werte, string $gewaehlt): array {
        $optionen = [];
        foreach ($werte as $wert => $beschriftung) {
            $optionen[] = [
                'value' => (string) $wert,
                'label' => $beschriftung,
                'selected' => (string) $wert === $gewaehlt,
            ];
        }

        return $optionen;
    }

    /**
     * Reiter nach Status, mit der Zahl der Lernenden.
     *
     * @return string HTML
     */
    private function reiter(): string {
        global $OUTPUT;

        $anzahlen = $this->service->anzahlen();
        $reiter = [];
        foreach (service::STATUS as $status) {
            $reiter[] = new \tabobject(
                $status,
                new url('/local/berufsbildung/zuordnung.php', ['status' => $status]),
                get_string('zuordnung:reiter_' . $status, 'local_berufsbildung', $anzahlen[$status])
            );
        }

        return $OUTPUT->tabtree($reiter, $this->status);
    }

    /**
     * Gibt es etwas zu klaeren?
     *
     * @return bool
     */
    private function hat_befunde(): bool {
        return array_filter($this->befunde()) !== [];
    }

    /**
     * Die Befunde, einmal je Seite berechnet.
     *
     * @return array ohnehaupt (int[]), ohnezuordnung (int[]), endend (\stdClass[])
     */
    private function befunde(): array {
        $this->befunde ??= [
            'ohnehaupt' => $this->service->ohne_hauptverantwortung(),
            'ohnezuordnung' => $this->service->ohne_zuordnung(),
            'endend' => $this->service->endende_hauptverantwortung(),
        ];

        return $this->befunde;
    }

    /**
     * Der Hinweis "Zu klaeren", leer ohne Befund.
     *
     * @return string HTML
     */
    private function hinweis(): string {
        ['ohnehaupt' => $ohnehaupt, 'ohnezuordnung' => $ohnezuordnung, 'endend' => $endend] = $this->befunde();

        $punkte = [];
        if ($ohnehaupt !== []) {
            $punkte[] = get_string('zuordnung:befund_ohne_haupt', 'local_berufsbildung', $this->namensliste($ohnehaupt));
        }
        if ($ohnezuordnung !== []) {
            $punkte[] = get_string('zuordnung:befund_ohne_zuordnung', 'local_berufsbildung', $this->namensliste($ohnezuordnung));
        }
        if ($endend !== []) {
            $namen = [];
            foreach ($endend as $zuordnung) {
                $namen[] = get_string('zuordnung:befund_endet_person', 'local_berufsbildung', (object) [
                    'name' => $this->name($zuordnung->lernendeid),
                    'wann' => naechster_schritt::wann($zuordnung->gueltig_bis, $this->jetzt),
                ]);
            }
            $punkte[] = get_string('zuordnung:befund_endet', 'local_berufsbildung', $this->kuerzen($namen));
        }
        if ($punkte === []) {
            return '';
        }

        $personen = count(array_unique(array_merge(
            $ohnehaupt,
            $ohnezuordnung,
            array_map(static fn (\stdClass $z): int => $z->lernendeid, $endend)
        )));
        $liste = html_writer::alist(array_map('s', $punkte), ['class' => 'mb-0 ps-3']);

        return hinweis::render(get_string('zuordnung:zu_klaeren', 'local_berufsbildung', $personen), $liste);
    }

    /**
     * Namen der Personen, alphabetisch und gekuerzt.
     *
     * @param int[] $userids
     * @return string
     */
    private function namensliste(array $userids): string {
        $this->lade_konten_ids($userids);
        $namen = array_map(fn (int $id): string => $this->name($id), $userids);
        \core_collator::asort($namen);

        return $this->kuerzen(array_values($namen));
    }

    /**
     * Hoechstens NAMEN_IM_HINWEIS Namen, der Rest als Zahl.
     *
     * @param string[] $namen
     * @return string
     */
    private function kuerzen(array $namen): string {
        if (count($namen) <= self::NAMEN_IM_HINWEIS) {
            return implode(', ', $namen);
        }

        return get_string('zuordnung:befund_weitere', 'local_berufsbildung', (object) [
            'namen' => implode(', ', array_slice($namen, 0, self::NAMEN_IM_HINWEIS)),
            'anzahl' => count($namen) - self::NAMEN_IM_HINWEIS,
        ]);
    }

    /**
     * Das Aktionsmenue einer Zeile: je Zuordnung beenden (laufend und offen)
     * oder das Enddatum bearbeiten und loeschen, dazu die Teilnahmeart der
     * Person.
     *
     * @param array $zeile
     * @return string HTML
     */
    private function aktionen(array $zeile): string {
        global $OUTPUT;

        $menue = new action_menu();
        $menue->set_kebab_trigger(get_string('zuordnung:aktionen_fuer', 'local_berufsbildung', $zeile['name']));
        $menue->set_additional_classes('fields-actions');

        foreach ($zeile['zuordnungen'] as $zuordnung) {
            $bb = $this->name($zuordnung->berufsbildnerid);
            $menue->add(new link_secondary(
                new url('/local/berufsbildung/zuordnung_beenden.php', ['id' => $zuordnung->id]),
                new pix_icon('t/edit', ''),
                get_string(
                    $zuordnung->gueltig_bis === null && $zuordnung->status === service::LAUFEND
                        ? 'zuordnung:aktion_beenden'
                        : 'zuordnung:aktion_enddatum',
                    'local_berufsbildung',
                    $bb
                )
            ));
            $menue->add(new link_secondary(
                new url('/local/berufsbildung/zuordnung_loeschen.php', ['id' => $zuordnung->id]),
                new pix_icon('t/delete', ''),
                get_string('zuordnung:aktion_loeschen', 'local_berufsbildung', $bb),
                ['class' => 'text-danger']
            ));
        }

        $neueart = $zeile['teilnahmeart'] === api::TEILNAHMEART_UEK_EXTERN ? api::TEILNAHMEART_LEHRE : api::TEILNAHMEART_UEK_EXTERN;
        $menue->add(new link_secondary(
            new url('/local/berufsbildung/teilnahmeart_setzen.php', ['userid' => $zeile['lernendeid'], 'art' => $neueart]),
            new pix_icon('i/settings', ''),
            get_string(
                $neueart === api::TEILNAHMEART_UEK_EXTERN ? 'teilnahmeart:uek_extern_setzen' : 'teilnahmeart:lehre_setzen',
                'local_berufsbildung'
            )
        ));

        return $OUTPUT->render($menue);
    }

    /**
     * Die URL der Seite mit Reiter und Filtern, fuer die Seitenleiste.
     *
     * @return url
     */
    public function url(): url {
        $parameter = ['status' => $this->status];
        foreach (['q', 'bb', 'beruf', 'lehrjahr'] as $schluessel) {
            $wert = $this->filter[$schluessel] ?? '';
            if ($wert !== '' && $wert !== 0 && $wert !== '0') {
                $parameter[$schluessel] = $wert;
            }
        }

        return new url('/local/berufsbildung/zuordnung.php', $parameter);
    }

    /**
     * Konten aller Personen in den Gruppen laden.
     *
     * @param array $gruppen
     */
    private function lade_konten(array $gruppen): void {
        $ids = [];
        foreach ($gruppen as $lernendeid => $gruppe) {
            $ids[] = (int) $lernendeid;
            foreach (array_merge($gruppe['hauptverantwortlich'], $gruppe['stellvertretung'], $gruppe['folge']) as $zuordnung) {
                $ids[] = $zuordnung->berufsbildnerid;
            }
        }
        $this->lade_konten_ids($ids);
    }

    /**
     * Fehlende Konten nachladen.
     *
     * @param int[] $ids
     */
    private function lade_konten_ids(array $ids): void {
        $fehlend = array_diff(array_unique($ids), array_keys($this->konten));
        if ($fehlend === []) {
            return;
        }
        foreach (user::get_users_by_id(array_values($fehlend)) as $konto) {
            $this->konten[(int) $konto->id] = $konto;
        }
    }

    /**
     * Voller Name eines Kontos.
     *
     * @param int $userid
     * @return string
     */
    private function name(int $userid): string {
        $this->lade_konten_ids([$userid]);

        return isset($this->konten[$userid]) ? fullname($this->konten[$userid]) : '';
    }
}
