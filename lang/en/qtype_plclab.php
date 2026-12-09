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
 * Strings for component 'qtype_plclab', language 'en'.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['checks'] = 'Checks (JSON)';
$string['checks_help'] = 'A JSON array of weighted checks that the server runs on the submitted program. The check types arrive with the scan engine; for now the array must be empty ([]).';
$string['error_answer_size'] = 'The answer is too large.';
$string['error_checks'] = 'The checks are not valid: {$a}';
$string['error_program'] = 'The program is not valid: {$a}';
$string['noresponse'] = 'No program submitted';
$string['plclabheader'] = 'PLCLab program';
$string['pleasewriteprogram'] = 'Please write a program.';
$string['pluginname'] = 'PLCLab program';
$string['pluginname_help'] = 'The student writes, completes or repairs a ladder program for a programmable logic controller. The server runs the program and grades it by checks.';
$string['pluginnameadding'] = 'Adding a PLCLab program question';
$string['pluginnameediting'] = 'Editing a PLCLab program question';
$string['pluginnamesummary'] = 'A PLC ladder programming question that the server grades by running the submitted program. Early alpha: it does not grade yet.';
$string['privacy:metadata'] = 'The PLCLab question type does not store any personal data beyond the core question engine of Moodle.';
$string['rungs_used'] = 'Rungs in the program: {$a}.';
$string['showmonitor'] = 'Show the monitor and the timing diagram';
$string['showmonitor_help'] = 'Students see the tag monitor and the timing diagram while they work.';
$string['startprogram'] = 'Starting program (JSON)';
$string['startprogram_help'] = 'The plclab-v1 program the student starts from. Use it to give a partial program or to lock parts.';
$string['summary'] = '{$a->rungs} rungs, score {$a->percent}%';
