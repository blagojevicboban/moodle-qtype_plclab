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
 * Strings for component 'qtype_plclab', language 'sr_cr'.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['checks'] = 'Провере (JSON)';
$string['checks_help'] = 'JSON низ пондерисаних провера које сервер извршава над послатим програмом. Типови провера стижу са скен машином; за сада низ мора бити празан ([]).';
$string['error_answer_size'] = 'Одговор је превелик.';
$string['error_checks'] = 'Провере нису исправне: {$a}';
$string['error_program'] = 'Програм није исправан: {$a}';
$string['noresponse'] = 'Програм није послат';
$string['plclabheader'] = 'PLCLab програм';
$string['pleasewriteprogram'] = 'Напишите програм.';
$string['pluginname'] = 'PLCLab програм';
$string['pluginname_help'] = 'Ученик пише, допуњује или поправља лествичасти програм за програмабилни логички контролер. Сервер извршава програм и оцењује га проверама.';
$string['pluginnameadding'] = 'Додавање PLCLab питања са програмом';
$string['pluginnameediting'] = 'Измена PLCLab питања са програмом';
$string['pluginnamesummary'] = 'Питање из програмирања PLC-а у лествицама које сервер оцењује извршавањем послатог програма. Рана алфа верзија: још не оцењује.';
$string['privacy:metadata'] = 'PLCLab тип питања не чува личне податке осим оних у Moodle језгру питања.';
$string['rungs_used'] = 'Степеница у програму: {$a}.';
$string['showmonitor'] = 'Прикажи монитор и временски дијаграм';
$string['showmonitor_help'] = 'Ученици виде монитор тагова и временски дијаграм док раде.';
$string['startprogram'] = 'Почетни програм (JSON)';
$string['startprogram_help'] = 'plclab-v1 програм од ког ученик почиње. Користи се за делимичан програм или за закључавање делова.';
$string['summary'] = '{$a->rungs} степеница, оцена {$a->percent}%';
