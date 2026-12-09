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

$string['checks'] = 'Provere (JSON)';
$string['checks_help'] = 'JSON niz ponderisanih provera koje server izvršava nad poslatim programom. Tipovi provera stižu sa scan mašinom; za sada niz mora biti prazan ([]).';
$string['error_answer_size'] = 'Odgovor je prevelik.';
$string['error_checks'] = 'Provere nisu ispravne: {$a}';
$string['error_program'] = 'Program nije ispravan: {$a}';
$string['noresponse'] = 'Program nije poslat';
$string['plclabheader'] = 'PLCLab program';
$string['pleasewriteprogram'] = 'Napišite program.';
$string['pluginname'] = 'PLCLab program';
$string['pluginname_help'] = 'Učenik piše, dopunjuje ili popravlja lestvičasti program za programabilni logički kontroler. Server izvršava program i ocenjuje ga proverama.';
$string['pluginnameadding'] = 'Dodavanje PLCLab pitanja sa programom';
$string['pluginnameediting'] = 'Izmena PLCLab pitanja sa programom';
$string['pluginnamesummary'] = 'Pitanje iz programiranja PLC-a u lestvicama koje server ocenjuje izvršavanjem poslatog programa. Rana alfa verzija: još ne ocenjuje.';
$string['privacy:metadata'] = 'PLCLab tip pitanja ne čuva lične podatke osim onih u Moodle jezgru pitanja.';
$string['rungs_used'] = 'Stepenica u programu: {$a}.';
$string['showmonitor'] = 'Prikaži monitor i vremenski dijagram';
$string['showmonitor_help'] = 'Učenici vide monitor tagova i vremenski dijagram dok rade.';
$string['startprogram'] = 'Početni program (JSON)';
$string['startprogram_help'] = 'plclab-v1 program od kog učenik počinje. Koristi se za delimičan program ili za zaključavanje delova.';
$string['summary'] = '{$a->rungs} stepenica, ocena {$a->percent}%';
