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
 * Das Gesamtdossier einer lernenden Person: alle fertigen Dokumente aus den
 * aufsetzenden Plugins, als Liste und als ein ZIP. Der Weg, die Unterlagen
 * vor der Loeschung zu sichern.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
// Die Dateibibliothek braucht send_temp_file(); beim Download gibt es keine
// Theme-Ausgabe, die sie sonst laedt.
require_once($CFG->libdir . '/filelib.php');

use core\context;
use core\exception\moodle_exception;
use core\url;
use core\user;
use local_berufsbildung\api;
use local_berufsbildung\dossier\archiv;
use local_berufsbildung\dossier\sammlung;
use local_berufsbildung\event\dossier_heruntergeladen;
use local_berufsbildung\output\datum;
use local_berufsbildung\output\hilfe_link;
use local_berufsbildung\output\hinweis;
use local_berufsbildung\output\seitenkopf;
use local_berufsbildung\service\zuordnung_retention_service;

require_login();

$lernendeid = optional_param('userid', (int) $USER->id, PARAM_INT);
$aktion = optional_param('aktion', '', PARAM_ALPHA);

if (!sammlung::darf_sehen($lernendeid)) {
    throw new moodle_exception('dossier:keine_berechtigung', 'local_berufsbildung');
}
$person = user::get_user($lernendeid, '*', MUST_EXIST);

$context = context\user::instance($lernendeid);
$url = new url('/local/berufsbildung/dossier.php', ['userid' => $lernendeid]);
$PAGE->set_context($context);
$PAGE->set_url($url);

$sammlung = sammlung::fuer($lernendeid);
$dateien = $sammlung->mit_datei();

if ($aktion === 'zip') {
    core_php_time_limit::raise();
    $pfad = archiv::erstellen($dateien);
    dossier_heruntergeladen::create([
        'context' => $context,
        'relateduserid' => $lernendeid,
        'other' => ['anzahl' => count($dateien)],
    ])->trigger();
    send_temp_file($pfad, archiv::dateiname($lernendeid));
}

$eigen = $lernendeid === (int) $USER->id;
seitenkopf::setzen(
    $lernendeid,
    get_string('dossier:titel_eigen', 'local_berufsbildung'),
    get_string('dossier:titel_fremd', 'local_berufsbildung', fullname($person))
);
// Externe üK-Teilnehmende und ehemals Zustaendige haben in der Hilfe keinen
// Abschnitt zu diesen Seiten.
if ($eigen ? !api::ist_uek_extern($lernendeid) : api::is_zustaendig((int) $USER->id, $lernendeid)) {
    hilfe_link::fuer_seite($eigen ? 'berufsbildung-meine-lehre' : 'berufsbildung-meine-lernenden');
}

$hinweise = [];
if ($sammlung->gescheitert !== []) {
    $namen = array_map(static fn (string $k): string => get_string('pluginname', $k), $sammlung->gescheitert);
    $hinweise[] = hinweis::render(
        get_string('dossier:gescheitert_titel', 'local_berufsbildung'),
        s(get_string('dossier:gescheitert', 'local_berufsbildung', implode(', ', $namen)))
    );
}
if (api::ist_ausbildung_beendet($lernendeid)) {
    $loeschtermin = (new zuordnung_retention_service())->loeschtermin($lernendeid);
    if ($loeschtermin !== null) {
        $faellig = $loeschtermin <= \core\di::get(\core\clock::class)->time();
        $hinweise[] = hinweis::render(
            $faellig
                ? get_string('dossier:loeschung_faellig_titel', 'local_berufsbildung')
                : get_string('dossier:loeschung_titel', 'local_berufsbildung', datum::lang($loeschtermin)),
            s(get_string('dossier:loeschung', 'local_berufsbildung'))
        );
    }
}

$bereiche = [];
foreach ($sammlung->je_bereich() as $bereich => $dokumente) {
    $bereiche[] = [
        'titel' => $bereich,
        'dokumente' => array_map(static fn ($dokument): array => [
            'bezeichnung' => $dokument->bezeichnung,
            'stand' => $dokument->datei !== null
                ? get_string('dossier:stand', 'local_berufsbildung', datum::zahl((int) $dokument->datei->get_timecreated()))
                : '',
            'hinweis' => $dokument->hinweis,
            'url' => $dokument->url?->out(false) ?? '',
            'aktion' => $dokument->aktion,
        ], $dokumente),
    ];
}

$zurueck = null;
if ($eigen && !api::ist_uek_extern($lernendeid)) {
    $zurueck = [new url('/local/berufsbildung/meine_lehre.php'), get_string('nav:meine_lehre', 'local_berufsbildung')];
} else if (!$eigen && api::is_zustaendig((int) $USER->id, $lernendeid)) {
    $zurueck = [new url('/local/berufsbildung/meine_lernenden.php'), get_string('nav:meine_lernenden', 'local_berufsbildung')];
}

echo $OUTPUT->header();
echo seitenkopf::render($lernendeid, ['zurueck' => $zurueck]);
echo $OUTPUT->render_from_template('local_berufsbildung/dossier', [
    'einleitung' => get_string($eigen ? 'dossier:einleitung_eigen' : 'dossier:einleitung_fremd', 'local_berufsbildung'),
    'hinweise' => $hinweise,
    'hasdateien' => $dateien !== [],
    'zipurl' => (new url($url, ['aktion' => 'zip']))->out(false),
    'bereiche' => $bereiche,
    'leer' => $bereiche === [] && $sammlung->gescheitert === [],
]);
echo $OUTPUT->footer();
