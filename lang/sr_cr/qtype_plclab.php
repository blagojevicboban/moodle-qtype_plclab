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

$string['aihints'] = 'Lab Tutor наговештаји';
$string['aihints_desc'] = 'Дозволи ученицима да траже постепене наговештаје од Lab Tutor-а на овом питању';
$string['aihints_help'] = 'Када је укључено и опциони додатак Lab Tutor (local_labtutor) је активан на сајту, ученици могу тражити постепене наговештаје без готовог решења.';
$string['builder_addcheck'] = 'Додај проверу';
$string['builder_checktype'] = 'Тип провере';
$string['builder_label'] = 'Ознака';
$string['builder_nochecks'] = 'Још нема дефинисаних провера.';
$string['builder_remove'] = 'Уклони';
$string['builder_testchecks'] = 'Тестирај провере на тренутном програму';
$string['builder_title'] = 'Визуелни уређивач програма и провера';
$string['builder_weight'] = 'Тежина';
$string['check_closed_loop'] = 'Провера затворене петље процеса';
$string['check_counter_value'] = 'Вредности бројача у времену';
$string['check_output_at'] = 'Вредности излаза у времену';
$string['check_panel_binding'] = 'Провера повезаности HMI панела';
$string['check_register_value'] = 'Вредности регистара у времену';
$string['check_scenario'] = 'Провера сценарија';
$string['check_timing'] = 'Временски тренутак промене излаза';
$string['check_wiring'] = 'Провера повезивања хардвера';
$string['checks'] = 'Провере (JSON)';
$string['checks_help'] = 'JSON низ пондерисаних провера које сервер извршава над послатим програмом. Провера output_at је {"type": "output_at", "label": "Startuje", "weight": 1, "scenario": {"events": [{"t": 100, "set": {"START": 1}}], "duration": 500}, "expect": [{"t": 100, "tag": "MOTOR", "value": 1}]}. Сценарио поставља улазне тагове у тренуцима израженим у милисекундама виртуелног времена; свако очекивање је вредност тага (или излаза тајмера или бројача, односно NAME.ET за протекло време и NAME.CV за стање бројача) после скена који почиње у тренутку т. Провера timing је {"type": "timing", "scenario": {...}, "tag": "MOTOR", "value": 1, "at": 3100, "tolerance": 10}: таг мора да добије вредност у тренутку ат, уз толеранцију у милисекундама (један скен када није наведена). Провера counter_value има очекивања {"t": 300, "counter": "C1", "value": 2}. Оцена је збир тежина успешних провера подељен збиром свих тежина. Провера register_value има очекивања {"t": 300, "tag": "R", "value": -7} и чита целобројну вредност тага типа реч, или NAME.ET и NAME.CV; сценарио може да постави аналогни улаз (IW) на вредност од 0 до 4095.';
$string['error_answer_size'] = 'Одговор је превелик.';
$string['error_checks'] = 'Провере нису исправне: {$a}';
$string['error_constraint'] = 'Програм крши правило вежбе: {$a}';
$string['error_program'] = 'Програм није исправан: {$a}';
$string['noresponse'] = 'Програм није послат';
$string['plclabheader'] = 'PLCLab програм';
$string['pleasewriteprogram'] = 'Напишите програм.';
$string['pluginname'] = 'PLCLab тип питања';
$string['pluginname_help'] = 'Ученик пише, допуњује или поправља лествичасти програм за програмабилни логички контролер. Сервер извршава програм и оцењује га проверама.';
$string['pluginnameadding'] = 'Додавање PLCLab питања са програмом';
$string['pluginnameediting'] = 'Измена PLCLab питања са програмом';
$string['pluginnamesummary'] = 'Питање из програмирања ПЛЦ-а у лествицама које сервер оцењује извршавањем послатог програма над временским скриптама улаза и поређењем излаза.';
$string['privacy:metadata'] = 'PLCLab тип питања не чува личне податке осим оних у Moodle језгру питања.';
$string['result_detail'] = 'У тренутку {$a->t} ms таг {$a->tag} треба да буде {$a->expected}, а јесте {$a->actual}.';
$string['result_failed'] = 'Није прошло';
$string['result_passed'] = 'Прошло';
$string['result_reason'] = 'Провера није могла да се изврши: {$a}';
$string['results'] = 'Провере';
$string['rungs_used'] = 'Степеница у програму: {$a}.';
$string['showmonitor'] = 'Прикажи монитор и временски дијаграм';
$string['showmonitor_help'] = 'Ученици виде монитор тагова и временски дијаграм док раде.';
$string['startprogram'] = 'Почетни програм (JSON)';
$string['startprogram_help'] = 'Plclab-v1 програм од кога ученик полази. Користите га да дате делимичан програм или да закључате делове. Опциона правила "constraints" спроводи сервер: "allowed" је списак инструкција које ученик сме да користи, "maxRungs" највећи број степеница, "locked" индекси степеница (од нуле) које морају остати какве јесу.';
$string['summary'] = '{$a->rungs} степеница, оцена {$a->percent}%';
