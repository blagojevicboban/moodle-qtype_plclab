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

$string['aihints'] = 'Lab Tutor hints';
$string['aihints_desc'] = 'Allow students to ask Lab Tutor for progressive hints on this question';
$string['aihints_help'] = 'When enabled and the optional Lab Tutor plugin (local_labtutor) is active on the site, students may ask for progressive hints without seeing the solution.';
$string['builder_addcheck'] = 'Add check';
$string['builder_checktype'] = 'Check type';
$string['builder_label'] = 'Label';
$string['builder_nochecks'] = 'No checks defined yet.';
$string['builder_remove'] = 'Remove';
$string['builder_testchecks'] = 'Test checks on current program';
$string['builder_title'] = 'Visual program and check builder';
$string['builder_weight'] = 'Weight';
$string['check_closed_loop'] = 'Closed-loop process check';
$string['check_counter_value'] = 'Counter values over time';
$string['check_output_at'] = 'Output values over time';
$string['check_panel_binding'] = 'HMI panel binding check';
$string['check_register_value'] = 'Register values over time';
$string['check_scenario'] = 'Scenario check';
$string['check_timing'] = 'Timing of an output';
$string['check_wiring'] = 'Hardware wiring check';
$string['checks'] = 'Checks (JSON)';
$string['checks_help'] = 'A JSON array of weighted checks that the server runs on the submitted program. An output_at check is {"type": "output_at", "label": "Starts", "weight": 1, "scenario": {"events": [{"t": 100, "set": {"START": 1}}], "duration": 500}, "expect": [{"t": 100, "tag": "MOTOR", "value": 1}]}. The scenario sets input tags at times in milliseconds of virtual time; each expectation is the value of a tag (or of a timer or counter output, or NAME.ET for the elapsed time and NAME.CV for the count) after the scan that starts at the time t. A timing check is {"type": "timing", "scenario": {...}, "tag": "MOTOR", "value": 1, "at": 3100, "tolerance": 10}: the tag must take the value at the time at, within the tolerance in milliseconds (one scan when it is missing). A counter_value check has expectations {"t": 300, "counter": "C1", "value": 2}. The score is the sum of the weights of the passed checks divided by the sum of all weights. A register_value check has expectations {"t": 300, "tag": "R", "value": -7} and reads the integer value of a word tag, or NAME.ET and NAME.CV; scenarios may set an analogue input word (IW) to 0 to 4095.';
$string['error_answer_size'] = 'The answer is too large.';
$string['error_checks'] = 'The checks are not valid: {$a}';
$string['error_constraint'] = 'The program breaks a rule of the exercise: {$a}';
$string['error_program'] = 'The program is not valid: {$a}';
$string['noresponse'] = 'No program submitted';
$string['plclabheader'] = 'PLCLab program';
$string['pleasewriteprogram'] = 'Please write a program.';
$string['pluginname'] = 'PLCLab question type';
$string['pluginname_help'] = 'The student writes, completes or repairs a ladder program for a programmable logic controller. The server runs the program and grades it by checks.';
$string['pluginnameadding'] = 'Adding a PLCLab program question';
$string['pluginnameediting'] = 'Editing a PLCLab program question';
$string['pluginnamesummary'] = 'A PLC ladder programming question that the server grades by running the submitted program over time scripts of inputs and comparing the outputs.';
$string['privacy:metadata'] = 'The PLCLab question type does not store any personal data beyond the core question engine of Moodle.';
$string['result_detail'] = 'At {$a->t} ms the tag {$a->tag} should be {$a->expected} but is {$a->actual}.';
$string['result_failed'] = 'Not passed';
$string['result_passed'] = 'Passed';
$string['result_reason'] = 'The check could not be run: {$a}';
$string['results'] = 'Checks';
$string['rungs_used'] = 'Rungs in the program: {$a}.';
$string['showmonitor'] = 'Show the monitor and the timing diagram';
$string['showmonitor_help'] = 'Students see the tag monitor and the timing diagram while they work.';
$string['startprogram'] = 'Starting program (JSON)';
$string['startprogram_help'] = 'The plclab-v1 program the student starts from. Use it to give a partial program or to lock parts. The optional "constraints" are enforced by the server: "allowed" is the list of instructions the student may use, "maxRungs" the largest number of rungs, "locked" the zero-based indexes of rungs that must stay as they are.';
$string['summary'] = '{$a->rungs} rungs, score {$a->percent}%';
