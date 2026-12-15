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
 * Tests fuer die Daten der Seite "Zuordnungen".
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\service;

use advanced_testcase;
use local_berufsbildung\api;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests fuer zuordnung_uebersicht_service.
 */
#[CoversClass(\local_berufsbildung\service\zuordnung_uebersicht_service::class)]
final class zuordnung_uebersicht_service_test extends advanced_testcase {
    /** @var \local_berufsbildung_generator */
    private $generator;

    /** @var int Zeitpunkt der Tests */
    private int $jetzt;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->generator = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung');
        $this->jetzt = time();
    }

    /**
     * Legt eine Zuordnung an.
     *
     * @param int $bb
     * @param int $lernende
     * @param string $rolle
     * @param int $von
     * @param int|null $bis
     * @return int id
     */
    private function zuordnung(int $bb, int $lernende, string $rolle, int $von, ?int $bis = null): int {
        return (int) $this->generator->create_zuordnung([
            'berufsbildnerid' => $bb,
            'lernendeid' => $lernende,
            'rolle' => $rolle,
            'gueltig_von' => $von,
            'gueltig_bis' => $bis,
        ])->get('id');
    }

    public function test_status_an_den_grenzen(): void {
        $jetzt = $this->jetzt;

        $this->assertSame(zuordnung_uebersicht_service::LAUFEND, zuordnung_uebersicht_service::status($jetzt, null, $jetzt));
        $this->assertSame(zuordnung_uebersicht_service::GEPLANT, zuordnung_uebersicht_service::status($jetzt + 1, null, $jetzt));
        // Endet genau jetzt: gilt noch.
        $this->assertSame(zuordnung_uebersicht_service::LAUFEND, zuordnung_uebersicht_service::status($jetzt - 9, $jetzt, $jetzt));
        $this->assertSame(
            zuordnung_uebersicht_service::BEENDET,
            zuordnung_uebersicht_service::status($jetzt - 9, $jetzt - 1, $jetzt)
        );
    }

    public function test_nach_lernenden_buendelt_rollen_und_geplanten_wechsel(): void {
        $haupt = (int) $this->getDataGenerator()->create_user()->id;
        $stv = (int) $this->getDataGenerator()->create_user()->id;
        $neu = (int) $this->getDataGenerator()->create_user()->id;
        $lernende = (int) $this->getDataGenerator()->create_user()->id;

        $this->zuordnung($haupt, $lernende, 'hauptverantwortlich', $this->jetzt - YEARSECS, $this->jetzt + 10 * DAYSECS);
        $this->zuordnung($stv, $lernende, 'stellvertretung', $this->jetzt - YEARSECS);
        $this->zuordnung($neu, $lernende, 'hauptverantwortlich', $this->jetzt + 11 * DAYSECS);

        $service = new zuordnung_uebersicht_service($this->jetzt);
        $laufend = $service->nach_lernenden(zuordnung_uebersicht_service::LAUFEND);

        $this->assertSame([$lernende], array_keys($laufend));
        $this->assertSame($haupt, $laufend[$lernende]['hauptverantwortlich'][0]->berufsbildnerid);
        $this->assertSame($stv, $laufend[$lernende]['stellvertretung'][0]->berufsbildnerid);
        $this->assertCount(1, $laufend[$lernende]['folge']);
        $this->assertSame($neu, $laufend[$lernende]['folge'][0]->berufsbildnerid);

        $geplant = $service->nach_lernenden(zuordnung_uebersicht_service::GEPLANT);
        $this->assertSame([], $geplant[$lernende]['folge']);
        $this->assertSame(
            [
                zuordnung_uebersicht_service::LAUFEND => 1,
                zuordnung_uebersicht_service::GEPLANT => 1,
                zuordnung_uebersicht_service::BEENDET => 0,
            ],
            $service->anzahlen()
        );
    }

    public function test_ohne_hauptverantwortung(): void {
        $bb = (int) $this->getDataGenerator()->create_user()->id;
        $nurstv = (int) $this->getDataGenerator()->create_user()->id;
        $mithaupt = (int) $this->getDataGenerator()->create_user()->id;
        $hauptvorbei = (int) $this->getDataGenerator()->create_user()->id;

        $this->zuordnung($bb, $nurstv, 'stellvertretung', $this->jetzt - DAYSECS);
        $this->zuordnung($bb, $mithaupt, 'hauptverantwortlich', $this->jetzt - DAYSECS);
        // Die Hauptverantwortung endete eine Sekunde zuvor, die Stellvertretung laeuft.
        $this->zuordnung($bb, $hauptvorbei, 'hauptverantwortlich', $this->jetzt - YEARSECS, $this->jetzt - 1);
        $this->zuordnung($bb, $hauptvorbei, 'stellvertretung', $this->jetzt - YEARSECS);

        $ohne = (new zuordnung_uebersicht_service($this->jetzt))->ohne_hauptverantwortung();
        sort($ohne);
        $erwartet = [$nurstv, $hauptvorbei];
        sort($erwartet);

        $this->assertSame($erwartet, $ohne);
    }

    public function test_ohne_zuordnung_nur_in_laufender_lehre_und_nicht_extern(): void {
        $bb = (int) $this->getDataGenerator()->create_user()->id;
        $jahr = (int) date('Y', $this->jetzt) - 1;
        $ohne = (int) $this->generator->create_lernende(['jahrgang' => (string) $jahr])->id;
        $zugeordnet = (int) $this->generator->create_lernende(['jahrgang' => (string) $jahr])->id;
        $extern = (int) $this->generator->create_lernende(['jahrgang' => (string) $jahr])->id;
        $kuenftig = (int) $this->generator->create_lernende(['jahrgang' => (string) ($jahr + 3)])->id;
        $gesperrt = (int) $this->generator->create_lernende(['jahrgang' => (string) $jahr, 'suspended' => 1])->id;
        $ohneprofil = (int) $this->getDataGenerator()->create_user()->id;

        $this->zuordnung($bb, $zugeordnet, 'hauptverantwortlich', $this->jetzt - DAYSECS);
        api::set_teilnahmeart($extern, api::TEILNAHMEART_UEK_EXTERN);

        $ergebnis = (new zuordnung_uebersicht_service($this->jetzt))->ohne_zuordnung();

        $this->assertContains($ohne, $ergebnis);
        foreach ([$zugeordnet, $extern, $kuenftig, $gesperrt, $ohneprofil] as $nicht) {
            $this->assertNotContains($nicht, $ergebnis);
        }
    }

    public function test_ohne_zuordnung_zaehlt_eine_erst_geplante_nicht(): void {
        $bb = (int) $this->getDataGenerator()->create_user()->id;
        $lernende = (int) $this->generator->create_lernende(['jahrgang' => (string) ((int) date('Y', $this->jetzt) - 1)])->id;
        // Beginnt genau eine Sekunde nach dem Stichtag.
        $this->zuordnung($bb, $lernende, 'hauptverantwortlich', $this->jetzt + 1);

        $this->assertContains($lernende, (new zuordnung_uebersicht_service($this->jetzt))->ohne_zuordnung());
        $this->assertNotContains($lernende, (new zuordnung_uebersicht_service($this->jetzt + 1))->ohne_zuordnung());
    }

    public function test_endende_hauptverantwortung(): void {
        $bb = (int) $this->getDataGenerator()->create_user()->id;
        $nachfolger = (int) $this->getDataGenerator()->create_user()->id;
        $jahr = (string) ((int) date('Y', $this->jetzt) - 1);
        $bald = (int) $this->generator->create_lernende(['jahrgang' => $jahr])->id;
        $mitfolge = (int) $this->generator->create_lernende(['jahrgang' => $jahr])->id;
        $spaeter = (int) $this->generator->create_lernende(['jahrgang' => $jahr])->id;
        $grenze = (int) $this->generator->create_lernende(['jahrgang' => $jahr])->id;
        $offen = (int) $this->generator->create_lernende(['jahrgang' => $jahr])->id;

        $tage = zuordnung_uebersicht_service::VORLAUF_TAGE;
        $baldid = $this->zuordnung($bb, $bald, 'hauptverantwortlich', $this->jetzt - YEARSECS, $this->jetzt + 5 * DAYSECS);
        $this->zuordnung($bb, $mitfolge, 'hauptverantwortlich', $this->jetzt - YEARSECS, $this->jetzt + 5 * DAYSECS);
        $this->zuordnung($nachfolger, $mitfolge, 'hauptverantwortlich', $this->jetzt + 6 * DAYSECS);
        $this->zuordnung($bb, $spaeter, 'hauptverantwortlich', $this->jetzt - YEARSECS, $this->jetzt + ($tage + 1) * DAYSECS);
        // Genau an der Grenze des Vorlaufs: wird gemeldet.
        $grenzeid = $this->zuordnung($bb, $grenze, 'hauptverantwortlich', $this->jetzt - YEARSECS, $this->jetzt + $tage * DAYSECS);
        $this->zuordnung($bb, $offen, 'hauptverantwortlich', $this->jetzt - YEARSECS);

        $ids = array_map(
            static fn (\stdClass $z): int => $z->id,
            (new zuordnung_uebersicht_service($this->jetzt))->endende_hauptverantwortung()
        );

        $this->assertSame([$baldid, $grenzeid], $ids);
    }

    public function test_endende_hauptverantwortung_mit_dem_lehrende_ist_kein_befund(): void {
        $bb = (int) $this->getDataGenerator()->create_user()->id;
        // Lehrdauer 8 Semester: dieser Jahrgang schliesst bald ab.
        $lernende = (int) $this->generator->create_lernende(['jahrgang' => (string) ((int) date('Y', $this->jetzt) - 3)])->id;
        $ende = api::get_ausbildungsende($lernende);
        $this->assertNotNull($ende);

        $this->zuordnung($bb, $lernende, 'hauptverantwortlich', $this->jetzt - YEARSECS, $ende);
        $service = new zuordnung_uebersicht_service($ende - 5 * DAYSECS);

        $this->assertSame([], $service->endende_hauptverantwortung());
    }
}
