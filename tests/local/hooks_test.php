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
 * Tests fuer die Sammel-Hooks und ihre Aufrufer.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\local;

use core\exception\coding_exception;
use core\exception\moodle_exception;
use core\url;
use local_berufsbildung\dashboard\teil;
use local_berufsbildung\hilfe\abschnitt;
use local_berufsbildung\hilfe\sammlung;
use local_berufsbildung\hook\dashboard_sammeln;
use local_berufsbildung\hook\fachvorgesetztenrechte_sammeln;
use local_berufsbildung\hook\hilfe_sammeln;
use local_berufsbildung\hook\leitungsrechte_sammeln;
use local_berufsbildung\hook\menuepunkte_sammeln;
use local_berufsbildung\hook\nachweisquellen_sammeln;
use local_berufsbildung\hook_callbacks;
use local_berufsbildung\nachweis\collector;
use local_berufsbildung\nachweis\collector_test_provider;
use local_berufsbildung\navigation\menuepunkt;
use local_berufsbildung\service\fachvorgesetztenrolle_service;
use local_berufsbildung\service\leitungsrolle_service;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/collector_test_provider.php');

/**
 * Die Aufrufer bekommen, was ueber die Hooks angemeldet wird, und ein
 * scheiternder Beitrag eines Plugins nimmt die der anderen nicht mit.
 *
 * Die Hooks werden mit redirectHook() auf Test-Callbacks umgeleitet; die
 * Callbacks der installierten Plugins laufen dabei nicht.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(hooks::class)]
#[CoversClass(nachweisquellen_sammeln::class)]
#[CoversClass(hilfe_sammeln::class)]
#[CoversClass(menuepunkte_sammeln::class)]
#[CoversClass(dashboard_sammeln::class)]
#[CoversClass(leitungsrechte_sammeln::class)]
#[CoversClass(fachvorgesetztenrechte_sammeln::class)]
final class hooks_test extends \advanced_testcase {
    public function test_komponente_muss_gueltig_sein(): void {
        $this->expectException(coding_exception::class);
        (new hilfe_sammeln())->hinzufuegen('keine Komponente', static fn(): array => []);
    }

    public function test_angemeldetes_nach_komponente_sortiert(): void {
        $hook = new menuepunkte_sammeln();
        $uekkn = static fn(): array => [];
        $bericht = static fn(): array => [];
        $hook->hinzufuegen('local_uekkn', $uekkn);
        $hook->hinzufuegen('local_bildungsbericht', $bericht);

        $this->assertSame(['local_bildungsbericht', 'local_uekkn'], array_keys($hook->angemeldet()));
        $this->assertSame([$bericht], $hook->angemeldet()['local_bildungsbericht']);
    }

    public function test_collector_fragt_die_angemeldeten_quellen(): void {
        $this->resetAfterTest();
        $lernende = $this->getDataGenerator()->create_user();
        $quelle = new collector_test_provider();
        $this->redirectHook(nachweisquellen_sammeln::class, static function (nachweisquellen_sammeln $hook) use ($quelle): void {
            $hook->hinzufuegen('local_testquelle', $quelle);
        });

        (new collector())->get_nachweise((int) $lernende->id, (int) $lernende->id, 0, time());

        $this->assertTrue($quelle->wurdeaufgerufen);
    }

    public function test_hilfe_ohne_den_scheiternden_beitrag(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->redirectHook(hilfe_sammeln::class, static function (hilfe_sammeln $hook): void {
            $hook->hinzufuegen('local_kaputt', static function (): array {
                throw new moodle_exception('kaputt');
            });
            $hook->hinzufuegen('local_testhilfe', static fn(): array => [
                new abschnitt(abschnitt::LERNENDE, 'testhilfe-erste', 'Erste', 'local_berufsbildung/hilfe/meine_lehre'),
            ]);
        });

        $je = sammlung::je_zielgruppe();

        $this->assertDebuggingCalled();
        $this->assertSame(['testhilfe-erste'], array_map(
            static fn(abschnitt $a): string => $a->anker,
            $je[abschnitt::LERNENDE]
        ));
    }

    public function test_menuepunkte_ohne_den_scheiternden_beitrag(): void {
        $this->resetAfterTest();
        $punkt = new menuepunkt(menuepunkt::MEINE_LEHRE, 'Test', new url('/'), 'testpunkt');
        $this->redirectHook(menuepunkte_sammeln::class, static function (menuepunkte_sammeln $hook) use ($punkt): void {
            $hook->hinzufuegen('local_kaputt', static function (): array {
                throw new moodle_exception('kaputt');
            });
            $hook->hinzufuegen('local_testmenue', static fn(): array => [$punkt, 'kein menuepunkt']);
        });

        $je = hook_callbacks::gemeldete_menuepunkte();

        $this->assertDebuggingCalled();
        $this->assertSame([menuepunkt::MEINE_LEHRE => [$punkt]], $je);
    }

    public function test_dashboard_teile_fuer_die_person(): void {
        $this->resetAfterTest();
        $gefragt = [];
        $this->redirectHook(dashboard_sammeln::class, static function (dashboard_sammeln $hook) use (&$gefragt): void {
            $hook->hinzufuegen('local_testdashboard', static function (int $userid) use (&$gefragt): array {
                $gefragt[] = $userid;
                return [new teil('local_testdashboard_teil', 'Testteil', [])];
            });
        });

        $teile = teil::alle(42);

        $this->assertSame([42], $gefragt);
        $this->assertCount(1, $teile);
        $this->assertSame('local_testdashboard_teil', $teile[0]->schluessel);
    }

    public function test_rechte_je_rolle_ohne_doppelte(): void {
        $this->resetAfterTest();
        $this->redirectHook(leitungsrechte_sammeln::class, static function (leitungsrechte_sammeln $hook): void {
            $hook->hinzufuegen('local_beta', ['local/b:sehen', 'local/a:sehen']);
            $hook->hinzufuegen('local_alpha', ['local/a:sehen']);
        });
        $this->redirectHook(fachvorgesetztenrechte_sammeln::class, static function (fachvorgesetztenrechte_sammeln $hook): void {
            $hook->hinzufuegen('local_alpha', ['local/a:erfassen']);
        });

        $this->assertSame(['local/a:sehen', 'local/b:sehen'], (new leitungsrolle_service())->gemeldete_capabilities());
        $this->assertSame(['local/a:erfassen'], (new fachvorgesetztenrolle_service())->gemeldete_capabilities());
    }
}
