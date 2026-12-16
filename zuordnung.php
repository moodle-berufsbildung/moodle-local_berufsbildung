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
 * Zuordnungen: je lernende Person eine Zeile, mit Hinweis und Reitern nach Status.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\context;
use core\output\html_writer;
use core\url;
use local_berufsbildung\output\hilfe_link;
use local_berufsbildung\output\knopf;
use local_berufsbildung\output\zuordnung_uebersicht;
use local_berufsbildung\service\zuordnung_uebersicht_service;

$status = optional_param('status', zuordnung_uebersicht_service::LAUFEND, PARAM_ALPHA);
if (!in_array($status, zuordnung_uebersicht_service::STATUS, true)) {
    $status = zuordnung_uebersicht_service::LAUFEND;
}
$filter = [
    'q' => optional_param('q', '', PARAM_TEXT),
    'bb' => optional_param('bb', 0, PARAM_INT),
    'beruf' => optional_param('beruf', '', PARAM_TEXT),
    'lehrjahr' => optional_param('lehrjahr', 0, PARAM_INT),
];
$seite = optional_param('page', 0, PARAM_INT);

$jetzt = \core\di::get(\core\clock::class)->time();
$context = context\system::instance();
$uebersicht = new zuordnung_uebersicht(
    new zuordnung_uebersicht_service($jetzt),
    $status,
    $filter,
    max(0, $seite),
    has_capability('local/berufsbildung:managezuordnung', $context),
    $jetzt
);

// Ohne die Parameter des Reiters in der Seiten-URL: sonst findet Moodle den
// Eintrag der Website-Administration nicht und der Navigationspfad fehlt.
admin_externalpage_setup('local_berufsbildung_zuordnung');

$titel = get_string('zuordnung:uebersicht', 'local_berufsbildung');
$PAGE->set_heading($titel);
hilfe_link::fuer_seite('berufsbildung-zuordnungen');

echo $OUTPUT->header();

if (has_capability('local/berufsbildung:managezuordnung', $context)) {
    echo html_writer::div(
        knopf::haupt(
            new url('/local/berufsbildung/zuordnung_anlegen.php'),
            get_string('zuordnung:neue_zuordnung', 'local_berufsbildung')
        ) . knopf::neben(
            new url('/local/berufsbildung/zuordnung_import.php'),
            get_string('import:titel', 'local_berufsbildung')
        ),
        'mb-4 d-flex flex-wrap gap-2'
    );
}

echo $uebersicht->render();

echo $OUTPUT->footer();
