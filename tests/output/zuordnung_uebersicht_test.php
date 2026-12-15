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
 * Tests fuer die Seite "Zuordnungen".
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

use advanced_testcase;
use local_berufsbildung\service\zuordnung_uebersicht_service as service;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests fuer zuordnung_uebersicht.
 */
#[CoversClass(\local_berufsbildung\output\zuordnung_uebersicht::class)]
final class zuordnung_uebersicht_test extends advanced_testcase {
    /** @var int Zeitpunkt der Tests */
    private int $jetzt;

    /** @var int[] Konten nach Kurzname */
    private array $ids = [];

    protected function setUp(): void {
        global $PAGE;

        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/local/berufsbildung/zuordnung.php');
        $this->jetzt = time();

        $generator = $this->getDataGenerator();
        $plugin = $generator->get_plugin_generator('local_berufsbildung');
        foreach (['sandra' => ['Sandra', 'Frei'], 'beat' => ['Beat', 'Keller']] as $kurz => [$vor, $nach]) {
            $this->ids[$kurz] = (int) $generator->create_user(['firstname' => $vor, 'lastname' => $nach])->id;
        }
        $jahr = (string) ((int) date('Y', $this->jetzt) - 1);
        foreach (['aline' => ['Aline', 'Bürgi'], 'noah' => ['Noah', 'Baumann']] as $kurz => [$vor, $nach]) {
            $this->ids[$kurz] = (int) $plugin->create_lernende(['firstname' => $vor, 'lastname' => $nach, 'jahrgang' => $jahr])->id;
        }

        $plugin->create_zuordnung(['berufsbildnerid' => $this->ids['sandra'], 'lernendeid' => $this->ids['aline']]);
        $plugin->create_zuordnung([
            'berufsbildnerid' => $this->ids['beat'],
            'lernendeid' => $this->ids['aline'],
            'rolle' => 'stellvertretung',
        ]);
        $plugin->create_zuordnung([
            'berufsbildnerid' => $this->ids['beat'],
            'lernendeid' => $this->ids['noah'],
            'rolle' => 'stellvertretung',
        ]);
    }

    /**
     * Die Daten der Seite.
     *
     * @param array $filter
     * @param bool $darfaendern
     * @return array
     */
    private function kontext(array $filter = [], bool $darfaendern = true): array {
        return (new zuordnung_uebersicht(
            new service($this->jetzt),
            service::LAUFEND,
            $filter,
            0,
            $darfaendern,
            $this->jetzt
        ))->kontext();
    }

    public function test_eine_zeile_je_lernende_nach_nachname(): void {
        $kontext = $this->kontext();

        $this->assertSame(['Noah Baumann', 'Aline Bürgi'], array_column($kontext['zeilen'], 'name'));
        $aline = $kontext['zeilen'][1];
        $this->assertSame(['Sandra Frei'], array_column($aline['haupt'], 'name'));
        $this->assertSame(['Beat Keller'], array_column($aline['stv'], 'name'));
        $this->assertFalse($aline['hauptfehlt']);
        $this->assertTrue($kontext['zeilen'][0]['hauptfehlt']);
        $this->assertStringContainsString('Beat Keller', $aline['aktionen']);
    }

    public function test_hinweis_nennt_fehlende_hauptverantwortung(): void {
        $kontext = $this->kontext();

        $this->assertStringContainsString('Noah Baumann', $kontext['hinweis']);
        $this->assertFalse($kontext['erledigt']);
    }

    public function test_filter_nach_name_der_berufsbildnerin(): void {
        $kontext = $this->kontext(['q' => 'frei']);
        $this->assertSame(['Aline Bürgi'], array_column($kontext['zeilen'], 'name'));

        $kontext = $this->kontext(['bb' => $this->ids['beat']]);
        $this->assertCount(2, $kontext['zeilen']);

        $kontext = $this->kontext(['q' => 'niemand']);
        $this->assertFalse($kontext['haszeilen']);
        $this->assertTrue($kontext['filter']['hatfilter']);
    }

    public function test_ohne_aenderungsrecht_keine_aktionen(): void {
        $kontext = $this->kontext([], false);

        $this->assertFalse($kontext['darfaendern']);
        $this->assertSame('', $kontext['zeilen'][0]['aktionen']);
    }
}
