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
 * Tests fuer die gemeinsamen Bausteine "Seitenkopf" und "Kopfangaben".
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_berufsbildung\output;

use advanced_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_berufsbildung\output\seitenkopf::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_berufsbildung\output\kopfangaben::class)]
/**
 * Titel je Sicht, Lehre-Zeile, Zurueck-Link und Kopfangaben.
 *
 * @covers \local_berufsbildung\output\seitenkopf
 * @covers \local_berufsbildung\output\kopfangaben
 */
final class seitenkopf_test extends advanced_testcase {
    public function test_titel_je_nach_sicht(): void {
        global $PAGE;
        $this->resetAfterTest();
        $lernende = $this->getDataGenerator()->create_user();
        $andere = $this->getDataGenerator()->create_user();

        $this->setUser($lernende);
        $this->assertSame('Meine Berichte', seitenkopf::setzen((int) $lernende->id, 'Meine Berichte', 'Berichte von X'));
        $this->assertSame('Meine Berichte', $PAGE->heading);

        $PAGE = new \moodle_page();
        $this->setUser($andere);
        $this->assertSame(
            'Berichte von X',
            seitenkopf::setzen((int) $lernende->id, 'Meine Berichte', 'Berichte von X', 'Bericht 1')
        );
        $this->assertSame('Berichte von X', $PAGE->heading);
        $this->assertStringStartsWith('Bericht 1 – Berichte von X', $PAGE->title);
    }

    public function test_lehre_nur_waehrend_der_lehre(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung');
        $lernende = $generator->create_lernende(['jahrgang' => (string) ((int) date('Y') - 1)]);
        $ohne = $this->getDataGenerator()->create_user();

        $this->assertStringStartsWith('AU_EFZ · ', seitenkopf::lehre((int) $lernende->id));
        $this->assertSame('', seitenkopf::lehre((int) $ohne->id));

        $kontext = seitenkopf::kontext((int) $lernende->id, ['lehre' => false]);
        $this->assertFalse($kontext['haslehre']);
    }

    public function test_zurueck_titel_und_angaben(): void {
        $this->resetAfterTest();
        $ohne = $this->getDataGenerator()->create_user();

        $html = seitenkopf::render((int) $ohne->id, [
            'zurueck' => [new \core\url('/local/berufsbildung/meine_lehre.php'), 'Alle Berichte'],
            'titel' => 'Bericht <1>',
            'angaben' => [
                kopfangaben::angabe(kopfangaben::ZEITRAUM, '1. August 2026 – 31. Januar 2027'),
                kopfangaben::angabe(kopfangaben::FASSUNG, ''),
            ],
            'aktionen' => ['<a class="btn btn-outline-primary" href="#">PDF</a>'],
        ]);

        $this->assertStringContainsString('Alle Berichte', $html);
        $this->assertStringContainsString('meine_lehre.php', $html);
        $this->assertStringContainsString('Bericht &lt;1&gt;', $html);
        $this->assertStringContainsString('fa-calendar', $html);
        // Leere Angaben fallen weg.
        $this->assertStringNotContainsString(kopfangaben::FASSUNG, $html);
        $this->assertStringContainsString('>PDF</a>', $html);
    }

    public function test_ohne_inhalt_keine_kopfangaben(): void {
        $this->assertSame('', kopfangaben::render([kopfangaben::angabe(kopfangaben::FRIST, ' ')]));

        $kontext = kopfangaben::kontext([], ['', '<a href="#">X</a>']);
        $this->assertCount(1, $kontext['aktionen']);
        $this->assertFalse($kontext['hasangaben']);
    }
}
