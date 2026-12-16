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
 * Alle Zuordnungen als Tabelle, eine Zeile je Zuordnung, mit Filtern und
 * Export (Report-Builder). Die Arbeitsseite ist zuordnung.php.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\context;
use core\navigation\navigation_node;
use core_reportbuilder\system_report_factory;
use local_berufsbildung\output\hilfe_link;
use local_berufsbildung\reportbuilder\local\systemreports\zuordnungen;

admin_externalpage_setup('local_berufsbildung_zuordnung', '', null, new \core\url('/local/berufsbildung/zuordnung_tabelle.php'));

$context = context\system::instance();
navigation_node::override_active_url(new \core\url('/local/berufsbildung/zuordnung.php'));
$titel = get_string('zuordnung:tabelle', 'local_berufsbildung');
$PAGE->set_title($titel);
$PAGE->set_heading($titel);
$PAGE->navbar->add($titel);
hilfe_link::fuer_seite('berufsbildung-zuordnungen');

echo $OUTPUT->header();

echo \core\output\html_writer::tag('p', \core\output\html_writer::link(
    new \core\url('/local/berufsbildung/zuordnung.php'),
    '‹ ' . get_string('zuordnung:zurueck', 'local_berufsbildung')
));

$report = system_report_factory::create(zuordnungen::class, $context);
echo $report->output();

echo $OUTPUT->footer();
