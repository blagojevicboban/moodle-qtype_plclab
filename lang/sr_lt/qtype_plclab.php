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
 * Strings for component 'qtype_plclab', language 'sr_lt'.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab Tutor nagoveštaji';
$string['aihints_desc'] = 'Dozvoli učenicima da traže postepene nagoveštaje od Lab Tutora na ovom pitanju';
$string['aihints_help'] = 'Kada je uključeno i opcioni plugin Lab Tutor (local_labtutor) je aktivan na sajtu, učenici mogu tražiti postepene nagoveštaje bez gotovog rešenja.';
$string['builder_addcheck'] = 'Dodaj proveru';
$string['builder_checktype'] = 'Tip provere';
$string['builder_label'] = 'Oznaka';
$string['builder_nochecks'] = 'Još nema definisanih provera.';
$string['builder_remove'] = 'Ukloni';
$string['builder_testchecks'] = 'Testiraj provere na trenutnom programu';
$string['builder_title'] = 'Vizuelni uređivač programa i provera';
$string['builder_weight'] = 'Težina';
$string['check_closed_loop'] = 'Provera zatvorene petlje procesa';
$string['check_counter_value'] = 'Vrednosti brojača u vremenu';
$string['check_output_at'] = 'Vrednosti izlaza u vremenu';
$string['check_panel_binding'] = 'Provera povezanosti HMI panela';
$string['check_register_value'] = 'Vrednosti registara u vremenu';
$string['check_scenario'] = 'Provera scenarija';
$string['check_timing'] = 'Vremenski trenutak promene izlaza';
$string['check_wiring'] = 'Provera povezivanja hardvera';
$string['checks'] = 'Provere (JSON)';
$string['checks_help'] = 'JSON niz ponderisanih provera koje server izvršava nad poslatim programom. Provera output_at je {"type": "output_at", "label": "Startuje", "weight": 1, "scenario": {"events": [{"t": 100, "set": {"START": 1}}], "duration": 500}, "expect": [{"t": 100, "tag": "MOTOR", "value": 1}]}. Scenario postavlja ulazne tagove u trenucima izraženim u milisekundama virtuelnog vremena; svako očekivanje je vrednost taga (ili izlaza tajmera ili brojača, odnosno NAME.ET za proteklo vreme i NAME.CV za stanje brojača) posle skena koji počinje u trenutku t. Provera timing je {"type": "timing", "scenario": {...}, "tag": "MOTOR", "value": 1, "at": 3100, "tolerance": 10}: tag mora da dobije vrednost u trenutku at, uz toleranciju u milisekundama (jedan sken kada nije navedena). Provera counter_value ima očekivanja {"t": 300, "counter": "C1", "value": 2}. Ocena je zbir težina uspešnih provera podeljen zbirom svih težina. Provera register_value ima očekivanja {"t": 300, "tag": "R", "value": -7} i čita celobrojnu vrednost taga tipa reč, ili NAME.ET i NAME.CV; scenario može da postavi analogni ulaz (IW) na vrednost od 0 do 4095.';
$string['error_answer_size'] = 'Odgovor je prevelik.';
$string['error_checks'] = 'Provere nisu ispravne: {$a}';
$string['error_constraint'] = 'Program krši pravilo vežbe: {$a}';
$string['error_program'] = 'Program nije ispravan: {$a}';
$string['noresponse'] = 'Program nije poslat';
$string['plclabheader'] = 'PLCLab program';
$string['pleasewriteprogram'] = 'Napišite program.';
$string['pluginname'] = 'PLCLab tip pitanja';
$string['pluginname_help'] = 'Učenik piše, dopunjuje ili popravlja lestvičasti program za programabilni logički kontroler. Server izvršava program i ocenjuje ga proverama.';
$string['pluginnameadding'] = 'Dodavanje PLCLab pitanja sa programom';
$string['pluginnameediting'] = 'Izmena PLCLab pitanja sa programom';
$string['pluginnamesummary'] = 'Pitanje iz programiranja PLC-a u lestvicama koje server ocenjuje izvršavanjem poslatog programa nad vremenskim skriptama ulaza i poređenjem izlaza.';
$string['privacy:metadata'] = 'PLCLab tip pitanja ne čuva lične podatke osim onih u Moodle jezgru pitanja.';
$string['result_detail'] = 'U trenutku {$a->t} ms tag {$a->tag} treba da bude {$a->expected}, a jeste {$a->actual}.';
$string['result_failed'] = 'Nije prošlo';
$string['result_passed'] = 'Prošlo';
$string['result_reason'] = 'Provera nije mogla da se izvrši: {$a}';
$string['results'] = 'Provere';
$string['rungs_used'] = 'Stepenica u programu: {$a}.';
$string['showmonitor'] = 'Prikaži monitor i vremenski dijagram';
$string['showmonitor_help'] = 'Učenici vide monitor tagova i vremenski dijagram dok rade.';
$string['startprogram'] = 'Početni program (JSON)';
$string['startprogram_help'] = 'Plclab-v1 program od koga učenik polazi. Koristite ga da date delimičan program ili da zaključate delove. Opciona pravila "constraints" sprovodi server: "allowed" je spisak instrukcija koje učenik sme da koristi, "maxRungs" najveći broj stepenica, "locked" indeksi stepenica (od nule) koje moraju ostati kakve jesu.';
$string['summary'] = '{$a->rungs} stepenica, ocena {$a->percent}%';
