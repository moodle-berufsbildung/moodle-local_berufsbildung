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
 * Tests fuer den gemeinsamen Baustein "Nächster Schritt".
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_berufsbildung\output;

use advanced_testcase;
use local_berufsbildung\nachweis\faelligkeit;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_berufsbildung\output\naechster_schritt::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_berufsbildung\output\status_ton::class)]
/**
 * Ueberfaelliges, naechster Schritt oder nichts - und die Status-Toene.
 *
 * @covers \local_berufsbildung\output\naechster_schritt
 * @covers \local_berufsbildung\output\status_ton
 */
final class naechster_schritt_test extends advanced_testcase {
    /**
     * Eine eigene Aufgabe der lernenden Person.
     *
     * @param string $text
     * @param int $datum
     * @param string|null $aktion
     * @return faelligkeit
     */
    private function aufgabe(string $text, int $datum, ?string $aktion = null): faelligkeit {
        return new faelligkeit(
            'test',
            $text,
            $datum,
            'https://example.org/',
            null,
            true,
            faelligkeit::AUFGABE_LERNENDE,
            aktion: $aktion
        );
    }

    public function test_ueberfaelliges_kommt_zuerst_und_vollstaendig(): void {
        $jetzt = time();
        $html = naechster_schritt::fuer_faelligkeiten([
            $this->aufgabe('Alt', $jetzt - 20 * DAYSECS, 'Abschliessen'),
            $this->aufgabe('Auch alt', $jetzt - 5 * DAYSECS),
            $this->aufgabe('Kommt', $jetzt + 5 * DAYSECS),
        ], $jetzt);

        $this->assertStringContainsString(get_string('schritt:ueberfaellig', 'local_berufsbildung', 2), $html);
        $this->assertStringContainsString('Abschliessen', $html);
        $this->assertStringContainsString('Auch alt', $html);
        $this->assertStringNotContainsString('Kommt', $html);
    }

    public function test_sonst_die_naechste_aufgabe_sonst_ruhig(): void {
        $jetzt = time();
        $html = naechster_schritt::fuer_faelligkeiten([$this->aufgabe('Kommt', $jetzt + 5 * DAYSECS)], $jetzt, '<a>Neben</a>');
        $this->assertStringContainsString(get_string('schritt:dein', 'local_berufsbildung'), $html);
        $this->assertStringContainsString(get_string('schritt:oeffnen', 'local_berufsbildung'), $html);
        $this->assertStringContainsString('<a>Neben</a>', $html);

        $html = naechster_schritt::fuer_faelligkeiten([], $jetzt);
        $this->assertStringContainsString(get_string('schritt:nichts', 'local_berufsbildung'), $html);
    }

    public function test_status_ton_badge(): void {
        $this->assertSame(
            '<span class="badge bg-danger-subtle text-danger-emphasis ms-1">X</span>',
            status_ton::badge('X', status_ton::UEBERFAELLIG, ['class' => 'ms-1'])
        );
        $this->assertSame(status_ton::klassen(status_ton::OFFEN), status_ton::klassen('unbekannt'));
    }
}
