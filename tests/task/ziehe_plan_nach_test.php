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
 * Tests fuer task\ziehe_plan_nach und task\ziehe_plan_nach_sofort.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\task;

use advanced_testcase;
use local_berufsbildung\api;
use local_berufsbildung\persistent\einsatz;
use local_berufsbildung\persistent\plan_import;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;

/**
 * Was nachziehen() schreibt, prueft versetzungsplan\import_service_test.
 * Hier, dass eine neue Zuordnung es ausloest und die taegliche Aufgabe den
 * Rest auffaengt.
 */
#[CoversClass(\local_berufsbildung\task\ziehe_plan_nach::class)]
#[CoversClass(\local_berufsbildung\task\ziehe_plan_nach_sofort::class)]
final class ziehe_plan_nach_test extends advanced_testcase {
    /**
     * Liefert einen Plan mit anna@firma.ch (zugeordnet) und neu@firma.ch
     * (noch ohne Zuordnung).
     *
     * @return stdClass die Person ohne Zuordnung
     */
    private function liefere_mit_neuer_person(): stdClass {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung');
        $anna = $this->getDataGenerator()->create_user(['email' => 'anna@firma.ch']);
        $generator->create_zuordnung([
            'berufsbildnerid' => (int) $this->getDataGenerator()->create_user()->id,
            'lernendeid' => (int) $anna->id,
        ]);
        $neu = $this->getDataGenerator()->create_user(['email' => 'neu@firma.ch']);
        $generator->create_plan_lieferung([
            'emails' => ['anna@firma.ch', 'neu@firma.ch'], 'block' => '4', 'kw_von' => '2027-W15', 'kw_bis' => '2027-W16',
        ]);
        $this->assertCount(0, einsatz::get_records(['userid' => (int) $neu->id]));

        return $neu;
    }

    /**
     * Abnahmekriterium: wer eine Zuordnung anlegt, plant das Nachziehen
     * ein; mit dem naechsten Cron-Lauf hat die Person ihre Einsaetze, und
     * im Verlauf steht, wer die Zuordnung angelegt hat.
     */
    public function test_neue_zuordnung_zieht_die_einsaetze_nach(): void {
        $this->resetAfterTest();

        $neu = $this->liefere_mit_neuer_person();
        $verwaltung = $this->getDataGenerator()->create_user();
        $berufsbildner = $this->getDataGenerator()->create_user();
        $this->setUser($verwaltung);

        api::set_zuordnung((int) $berufsbildner->id, (int) $neu->id, 'AU_EFZ', time() - DAYSECS);
        // Eine zweite Zuordnung derselben Person plant nicht doppelt ein.
        api::set_zuordnung((int) $this->getDataGenerator()->create_user()->id, (int) $neu->id, 'AU_EFZ', time(), 'stellvertretung');
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(ziehe_plan_nach_sofort::class));

        $this->expectOutputRegex('/Versetzungsplan nachgezogen, 1 geaenderte Einsaetze/');
        $this->runAdhocTasks(ziehe_plan_nach_sofort::class);

        $this->assertCount(1, einsatz::get_records(['userid' => (int) $neu->id]));
        $nachtrag = plan_import::get_record(['nachtrag' => 1]);
        $this->assertSame((int) $verwaltung->id, (int) $nachtrag->get('ausgefuehrt_von'));
    }

    /**
     * Wird eine beendete Zuordnung wieder geoeffnet, zieht das ebenfalls
     * nach; ein Beenden nicht.
     */
    public function test_wieder_geoeffnete_zuordnung_plant_ein_beenden_nicht(): void {
        $this->resetAfterTest();

        $neu = $this->liefere_mit_neuer_person();
        $zuordnung = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung')->create_zuordnung([
            'berufsbildnerid' => (int) $this->getDataGenerator()->create_user()->id,
            'lernendeid' => (int) $neu->id,
            'gueltig_von' => time() - YEARSECS,
            'gueltig_bis' => time() - DAYSECS,
        ]);

        api::beende_zuordnung((int) $zuordnung->get('id'), time() - 2 * DAYSECS);
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(ziehe_plan_nach_sofort::class));

        api::beende_zuordnung((int) $zuordnung->get('id'), null);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(ziehe_plan_nach_sofort::class));
    }

    /**
     * Randfall Stichtag: eine vorgezogene Zuordnung plant nichts ein. Die
     * taegliche Aufgabe zieht nach, sobald sie begonnen hat, genau ab
     * gueltig_von.
     */
    public function test_vorgezogene_zuordnung_zieht_die_taegliche_aufgabe_nach(): void {
        $this->resetAfterTest();

        $neu = $this->liefere_mit_neuer_person();
        $this->setAdminUser();
        $zuordnung = api::set_zuordnung(
            (int) $this->getDataGenerator()->create_user()->id,
            (int) $neu->id,
            'AU_EFZ',
            time() + DAYSECS
        );
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(ziehe_plan_nach_sofort::class));

        (new ziehe_plan_nach())->execute();
        $this->assertCount(0, einsatz::get_records(['userid' => (int) $neu->id]));

        $zuordnung->set('gueltig_von', time());
        $zuordnung->update();
        (new ziehe_plan_nach())->execute();

        $this->expectOutputString(
            "local_berufsbildung: Versetzungsplan, nichts nachzuziehen.\n"
                . "local_berufsbildung: Versetzungsplan nachgezogen, 1 geaenderte Einsaetze.\n"
        );
        $this->assertCount(1, einsatz::get_records(['userid' => (int) $neu->id]));
        $this->assertSame(0, (int) plan_import::get_record(['nachtrag' => 1])->get('ausgefuehrt_von'));
    }
}
