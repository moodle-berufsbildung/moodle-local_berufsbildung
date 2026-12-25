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
 * Tests fuer die Vorwarnung vor der Loeschung.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\service;

use advanced_testcase;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use core\context;
use local_berufsbildung\api;
use local_berufsbildung\persistent\aufbewahrung;
use local_berufsbildung\persistent\loeschwarnung;
use local_berufsbildung\privacy\provider;
use local_berufsbildung\task\warne_vor_loeschung;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Wer wann gewarnt wird, und der Termin, der dafuer zaehlt.
 */
#[CoversClass(loeschwarnung_service::class)]
#[CoversClass(zuordnung_retention_service::class)]
#[CoversClass(loeschwarnung::class)]
#[CoversClass(warne_vor_loeschung::class)]
#[CoversClass(provider::class)]
final class loeschwarnung_service_test extends advanced_testcase {
    /** @var \stdClass Die lernende Person. */
    private \stdClass $lernende;

    /** @var \stdClass Heute zustaendig. */
    private \stdClass $berufsbildner;

    /** @var int Ende der Aufbewahrungsfrist. */
    private int $ablauf;

    /**
     * Eine lernende Person mit beendeter Lehre und laufender Zuordnung.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung');
        $this->lernende = $generator->create_lernende(['jahrgang' => '2010', 'firstname' => 'Anna', 'lastname' => 'Muster']);
        $this->berufsbildner = $this->getDataGenerator()->create_user();
        $this->ablauf = api::get_aufbewahrungsende((int) $this->lernende->id);
        $this->ordne_zu($this->berufsbildner, null);
    }

    /**
     * Ordnet eine Person ab einem Jahr vor dem Lehrende zu.
     *
     * @param \stdClass $person
     * @param int|null $bis
     */
    private function ordne_zu(\stdClass $person, ?int $bis): void {
        $this->getDataGenerator()->get_plugin_generator('local_berufsbildung')->create_zuordnung([
            'berufsbildnerid' => (int) $person->id,
            'lernendeid' => (int) $this->lernende->id,
            'gueltig_von' => api::get_ausbildungsende((int) $this->lernende->id) - YEARSECS,
            'gueltig_bis' => $bis,
        ]);
    }

    /**
     * Dokumentiert eine Aufbewahrungspflicht.
     *
     * @param int $von
     * @param int|null $bis
     */
    private function pflicht(int $von, ?int $bis): void {
        (new aufbewahrung(0, (object) [
            'lernendeid' => (int) $this->lernende->id,
            'grund' => 'Verfahren',
            'gueltig_von' => $von,
            'gueltig_bis' => $bis,
        ]))->create();
    }

    /**
     * Ein Lauf zu einem Zeitpunkt.
     *
     * @param int $zeit
     * @return \stdClass[] Die Mitteilungen, nach Empfaenger/in
     */
    private function lauf(int $zeit): array {
        $this->mock_clock_with_frozen($zeit);
        $sink = $this->redirectMessages();
        (new loeschwarnung_service())->warne();
        $nachrichten = [];
        foreach ($sink->get_messages() as $nachricht) {
            $nachrichten[(int) $nachricht->useridto] = $nachricht;
        }
        $sink->close();

        return $nachrichten;
    }

    public function test_warnt_einmal_ab_dem_vorlauf(): void {
        $this->assertCount(0, $this->lauf($this->ablauf - 30 * DAYSECS - 1));

        $nachrichten = $this->lauf($this->ablauf - 30 * DAYSECS);
        $this->assertEqualsCanonicalizing(
            [(int) $this->lernende->id, (int) $this->berufsbildner->id],
            array_keys($nachrichten)
        );
        $datum = \local_berufsbildung\output\datum::lang($this->ablauf);
        $eigene = $nachrichten[(int) $this->lernende->id];
        $this->assertStringContainsString($datum, $eigene->subject);
        $this->assertStringContainsString('dossier.php?userid=' . $this->lernende->id, $eigene->fullmessage);
        $this->assertStringNotContainsString('Muster', $eigene->subject);
        $this->assertStringContainsString('Muster', $nachrichten[(int) $this->berufsbildner->id]->subject);

        $this->assertCount(0, $this->lauf($this->ablauf - 10 * DAYSECS));
    }

    public function test_verschobener_termin_warnt_erneut(): void {
        $this->assertCount(2, $this->lauf($this->ablauf - DAYSECS));

        $this->pflicht($this->ablauf - DAYSECS, $this->ablauf + 100 * DAYSECS);
        $this->assertCount(0, $this->lauf($this->ablauf));
        $this->assertCount(2, $this->lauf($this->ablauf + 90 * DAYSECS));
        $this->assertCount(0, $this->lauf($this->ablauf + 91 * DAYSECS));
        $this->assertSame(2, loeschwarnung::count_records());
    }

    public function test_zuletzt_zustaendige_ja_fruehere_und_gesperrte_nein(): void {
        $ende = api::get_ausbildungsende((int) $this->lernende->id);
        $zuletzt = $this->getDataGenerator()->create_user();
        $frueher = $this->getDataGenerator()->create_user();
        $gesperrt = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $this->ordne_zu($zuletzt, $ende);
        $this->ordne_zu($frueher, $ende - DAYSECS);
        $this->ordne_zu($gesperrt, null);

        $this->assertEqualsCanonicalizing(
            [(int) $this->lernende->id, (int) $this->berufsbildner->id, (int) $zuletzt->id],
            array_keys($this->lauf($this->ablauf - DAYSECS))
        );
    }

    public function test_ohne_zuordnung_wird_die_lernende_person_gewarnt(): void {
        $allein = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung')->create_lernende(['jahrgang' => '2010']);

        $this->assertArrayHasKey((int) $allein->id, $this->lauf($this->ablauf - DAYSECS));
    }

    public function test_einstellung(): void {
        set_config('loeschwarnung_tage', '0', 'local_berufsbildung');
        $this->assertCount(0, $this->lauf($this->ablauf - DAYSECS));

        set_config('loeschwarnung_tage', '60', 'local_berufsbildung');
        $this->assertCount(2, $this->lauf($this->ablauf - 60 * DAYSECS));

        foreach (['' => 30, '-5' => 0, '9999' => 365] as $wert => $erwartet) {
            set_config('loeschwarnung_tage', (string) $wert, 'local_berufsbildung');
            $this->assertSame($erwartet, loeschwarnung_service::tage());
        }
        unset_config('loeschwarnung_tage', 'local_berufsbildung');
        $this->assertSame(30, loeschwarnung_service::tage());
    }

    /**
     * Der Termin stimmt mit dem ersten Moment ueberein, in dem
     * api::aufbewahrungsfrist_abgelaufen() die Loeschung freigibt.
     */
    public function test_loeschtermin(): void {
        $id = (int) $this->lernende->id;
        $service = new zuordnung_retention_service();
        $pruefe = function (int $erwartet) use ($id, $service): void {
            $this->assertSame($erwartet, $service->loeschtermin($id));
            $this->assertTrue(api::aufbewahrungsfrist_abgelaufen($id, $erwartet));
            $this->assertFalse(api::aufbewahrungsfrist_abgelaufen($id, $erwartet - 1));
        };

        $this->mock_clock_with_frozen($this->ablauf - 30 * DAYSECS);
        $pruefe($this->ablauf);

        // Vor dem Ablauf beendet, und erst danach beginnend: beides ohne Wirkung.
        $this->pflicht($this->ablauf - 20 * DAYSECS, $this->ablauf - 1);
        $this->pflicht($this->ablauf + 50 * DAYSECS, $this->ablauf + 60 * DAYSECS);
        $pruefe($this->ablauf);

        // Zwei aneinandergereihte zaehlen zusammen.
        $this->pflicht($this->ablauf - DAYSECS, $this->ablauf + 10 * DAYSECS);
        $this->pflicht($this->ablauf + 10 * DAYSECS + 1, $this->ablauf + 20 * DAYSECS);
        $pruefe($this->ablauf + 20 * DAYSECS + 1);

        // Nach dem Ablauf zaehlt, was heute gilt.
        $this->mock_clock_with_frozen($this->ablauf + 55 * DAYSECS);
        $this->assertSame($this->ablauf + 60 * DAYSECS + 1, $service->loeschtermin($id));
        $this->mock_clock_with_frozen($this->ablauf + 70 * DAYSECS);
        $this->assertSame($this->ablauf, $service->loeschtermin($id));

        $this->pflicht($this->ablauf + 65 * DAYSECS, null);
        $this->assertNull($service->loeschtermin($id));
        $this->assertNull($service->loeschtermin((int) $this->berufsbildner->id));
    }

    public function test_unbefristete_pflicht_ohne_warnung(): void {
        $this->pflicht($this->ablauf - YEARSECS, null);
        $this->assertCount(0, $this->lauf($this->ablauf - DAYSECS));
    }

    public function test_task(): void {
        $this->mock_clock_with_frozen($this->ablauf - DAYSECS);
        $sink = $this->redirectMessages();
        $this->expectOutputString("local_berufsbildung: 2 Warnung(en) vor der Loeschung verschickt, 0 gescheitert.\n");
        (new warne_vor_loeschung())->execute();
        $this->assertCount(2, $sink->get_messages());
    }

    public function test_datenschutz(): void {
        $this->lauf($this->ablauf - DAYSECS);
        $lernendeid = (int) $this->lernende->id;
        $bbid = (int) $this->berufsbildner->id;

        foreach ([[$this->lernende, 2], [$this->berufsbildner, 1]] as [$person, $anzahl]) {
            $context = context\user::instance((int) $person->id);
            $this->assertContainsEquals($context->id, provider::get_contexts_for_userid((int) $person->id)->get_contextids());
            writer::reset();
            provider::export_user_data(new approved_contextlist($person, 'local_berufsbildung', [$context->id]));
            $daten = writer::with_context($context)->get_data(
                [get_string('privacy:pfad_loeschwarnungen', 'local_berufsbildung')]
            );
            $this->assertCount($anzahl, $daten->mitteilungen);
        }

        // Das Konto der ausbildenden Person: nur ihre eigene Mitteilung.
        (new konto_bereinigung_service())->bereinige_geloeschtes_konto($bbid, null);
        $this->assertSame(1, loeschwarnung::count_records(['lernendeid' => $lernendeid]));

        (new zuordnung_retention_service())->loesche_fuer_lernende($lernendeid);
        $this->assertSame(0, loeschwarnung::count_records());
    }
}
