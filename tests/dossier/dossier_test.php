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
 * Tests fuer das Gesamtdossier.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\dossier;

use advanced_testcase;
use core\context;
use core\exception\moodle_exception;
use local_berufsbildung\api;
use local_berufsbildung\event\dossier_heruntergeladen;
use local_berufsbildung\hook\dossier_sammeln;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Wer das Dossier oeffnen darf, was bei einem scheiternden Plugin geschieht
 * und was im ZIP steht.
 */
#[CoversClass(sammlung::class)]
#[CoversClass(archiv::class)]
#[CoversClass(dokument::class)]
#[CoversClass(dossier_sammeln::class)]
#[CoversClass(dossier_heruntergeladen::class)]
final class dossier_test extends advanced_testcase {
    /**
     * Eine lernende Person, deren Lehre am 31. Juli 2014 endete.
     *
     * @return \stdClass
     */
    private function lernende(): \stdClass {
        return $this->getDataGenerator()->get_plugin_generator('local_berufsbildung')->create_lernende(['jahrgang' => '2010']);
    }

    /**
     * Ordnet eine neue ausbildende Person zu.
     *
     * @param \stdClass $lernende
     * @param int $von
     * @param int|null $bis
     * @return \stdClass
     */
    private function zustaendig(\stdClass $lernende, int $von, ?int $bis): \stdClass {
        $person = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_berufsbildung')->create_zuordnung([
            'berufsbildnerid' => (int) $person->id,
            'lernendeid' => (int) $lernende->id,
            'gueltig_von' => $von,
            'gueltig_bis' => $bis,
        ]);

        return $person;
    }

    /**
     * Legt eine Testdatei ab.
     *
     * @param \stdClass $person
     * @param string $name
     * @param int $itemid
     * @return \stored_file
     */
    private function datei(\stdClass $person, string $name, int $itemid = 0): \stored_file {
        return get_file_storage()->create_file_from_string([
            'contextid' => context\user::instance((int) $person->id)->id,
            'component' => 'local_berufsbildung',
            'filearea' => 'test',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $name,
        ], 'Inhalt ' . $itemid);
    }

    public function test_darf_sehen(): void {
        $this->resetAfterTest();
        $lernende = $this->lernende();
        $id = (int) $lernende->id;
        $ende = api::get_ausbildungsende($id);
        $vorher = $ende - YEARSECS;
        $laufend = $this->zustaendig($lernende, $vorher, null);
        $zuletzt = $this->zustaendig($lernende, $vorher, $ende + DAYSECS);
        $frueher = $this->zustaendig($lernende, $vorher, $ende - DAYSECS);
        $fremd = $this->getDataGenerator()->create_user();

        // Ein halbes Jahr nach der Lehre: auch wer am letzten Tag zustaendig war.
        $this->mock_clock_with_frozen($ende + 180 * DAYSECS);
        $erwartet = [[$lernende, true], [$laufend, true], [$zuletzt, true], [$frueher, false], [$fremd, false]];
        foreach ($erwartet as [$person, $darf]) {
            $this->setUser($person);
            $this->assertSame($darf, sammlung::darf_sehen($id));
        }

        // Auch die Administration nicht: Zustaendigkeit ist keine Capability.
        $this->setAdminUser();
        $this->assertFalse(sammlung::darf_sehen($id));
        $this->setGuestUser();
        $this->assertFalse(sammlung::darf_sehen($id));
        $this->setUser(null);
        $this->assertFalse(sammlung::darf_sehen($id));
    }

    public function test_kuenftige_zustaendigkeit_berechtigt_noch_nicht(): void {
        $this->resetAfterTest();
        $lernende = $this->lernende();
        $ende = api::get_ausbildungsende((int) $lernende->id);
        $kuenftig = $this->zustaendig($lernende, $ende - 30 * DAYSECS, null);

        $this->mock_clock_with_frozen($ende - YEARSECS);
        $this->setUser($kuenftig);
        $this->assertFalse(sammlung::darf_sehen((int) $lernende->id));
    }

    public function test_scheiterndes_plugin_wird_genannt_und_haelt_die_uebrigen_nicht_auf(): void {
        $this->resetAfterTest();
        $person = $this->getDataGenerator()->create_user();
        $datei = $this->datei($person, 'a.pdf');
        $this->redirectHook(dossier_sammeln::class, static function (dossier_sammeln $hook) use ($datei): void {
            $hook->hinzufuegen('local_bildungsbericht', static fn (int $id): array => throw new \RuntimeException('kaputt'));
            // Falscher Typ: auch das ist ein Fehler, kein leerer Beitrag.
            $hook->hinzufuegen('local_lerndokumentation', static fn (int $id): array => ['kein Dokument']);
            $hook->hinzufuegen('local_uekkn', static fn (int $id): array => [
                dokument::vorhanden('Eins', 'A', $datei),
                dokument::fehlt('Zwei', 'B', 'Noch kein PDF.'),
            ]);
        });

        $sammlung = sammlung::fuer((int) $person->id);

        $this->assertDebuggingCalledCount(2);
        $this->assertSame(['local_bildungsbericht', 'local_lerndokumentation'], $sammlung->gescheitert);
        $this->assertCount(2, $sammlung->dokumente);
        $this->assertSame(['Eins', 'Zwei'], array_keys($sammlung->je_bereich()));
        $this->assertCount(1, $sammlung->mit_datei());
    }

    public function test_zip_mit_ordnern_und_eindeutigen_namen(): void {
        $this->resetAfterTest();
        $person = $this->getDataGenerator()->create_user();
        $pfad = archiv::erstellen([
            dokument::vorhanden('üK-Nachweise', 'A', $this->datei($person, 'bericht.pdf', 1)),
            dokument::vorhanden('üK-Nachweise', 'B', $this->datei($person, 'Bericht.pdf', 2)),
            dokument::vorhanden('Anderes', 'C', $this->datei($person, 'bericht.pdf', 3)),
            dokument::fehlt('Anderes', 'D', 'Noch kein PDF.'),
        ]);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($pfad));
        $inhalt = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $inhalt[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }
        $zip->close();

        $this->assertSame([
            'üK-Nachweise/bericht.pdf' => 'Inhalt 1',
            'üK-Nachweise/Bericht_2.pdf' => 'Inhalt 2',
            'Anderes/bericht.pdf' => 'Inhalt 3',
        ], $inhalt);
    }

    public function test_ohne_dateien_kein_zip(): void {
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('dossier:keine_dokumente', 'local_berufsbildung'));
        archiv::erstellen([dokument::fehlt('Eins', 'A', 'Noch kein PDF.')]);
    }

    /**
     * Fehlt eine Datei im Dateispeicher, entsteht kein unvollstaendiges ZIP.
     */
    public function test_unlesbare_datei_verhindert_das_zip(): void {
        $this->resetAfterTest();
        $person = $this->getDataGenerator()->create_user();
        $gut = $this->datei($person, 'gut.pdf', 1);
        $weg = $this->datei($person, 'weg.pdf', 2);
        $hash = $weg->get_contenthash();
        global $CFG;
        unlink($CFG->dataroot . '/filedir/' . substr($hash, 0, 2) . '/' . substr($hash, 2, 2) . '/' . $hash);

        $gescheitert = false;
        try {
            archiv::erstellen([dokument::vorhanden('Eins', 'A', $gut), dokument::vorhanden('Eins', 'B', $weg)]);
        } catch (\Throwable $e) {
            $gescheitert = true;
        }
        $this->resetDebugging();
        $this->assertTrue($gescheitert);
    }

    public function test_dateiname_und_event(): void {
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(mktime(12, 0, 0, 12, 25, 2026));
        $person = $this->getDataGenerator()->create_user(['lastname' => 'Muster', 'firstname' => 'Anna']);
        $this->assertSame('dossier_Muster_Anna_2026-12-25.zip', archiv::dateiname((int) $person->id));

        $this->setUser($person);
        $sink = $this->redirectEvents();
        dossier_heruntergeladen::create([
            'context' => context\user::instance((int) $person->id),
            'relateduserid' => (int) $person->id,
            'other' => ['anzahl' => 3],
        ])->trigger();
        $event = $sink->get_events()[0];
        $this->assertStringContainsString("'3' documents", $event->get_description());
        $this->assertStringContainsString('/local/berufsbildung/dossier.php', $event->get_url()->out(false));
    }
}
