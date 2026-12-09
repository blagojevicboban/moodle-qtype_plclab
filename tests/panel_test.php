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
 * PHPUnit tests for HMI operator panel validation and panel_binding verifier checks (phase F).
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab;

use qtype_plclab\local\panel;
use qtype_plclab\local\program;
use qtype_plclab\local\verifier;

/**
 * Golden panel cases and verifier tests for phase F.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_plclab\local\panel
 * @covers     \qtype_plclab\local\verifier
 */
final class panel_test extends \basic_testcase {
    /**
     * All golden panel cases match JS validation and panel_binding results.
     */
    public function test_golden_panel_cases(): void {
        $data = json_decode(file_get_contents(__DIR__ . '/fixtures/panel-cases.json'), true);
        $this->assertGreaterThanOrEqual(4, count($data['cases']));
        foreach ($data['cases'] as $case) {
            $this->assertNull(program::validate($case['program']), $case['id']);
            $checks = [['type' => 'panel_binding', 'label' => 'HMI', 'weight' => 1, 'require' => $case['require']]];
            $this->assertNull(verifier::validate_checks($checks, $case['program']), $case['id']);
            $report = verifier::grade($case['program'], $checks, json_encode($case['program']));
            $this->assertNull($report['error'], $case['id']);
            $this->assertSame($case['passed'], $report['results'][0]['passed'], $case['id']);
            $this->assertSame($case['passed'] ? 1.0 : 0.0, $report['fraction'], $case['id']);
        }
    }

    /**
     * Invalid HMI bindings (e.g. button on output tag, gauge on BOOL tag) are rejected by program::validate.
     */
    public function test_invalid_panel_bindings(): void {
        $data = json_decode(file_get_contents(__DIR__ . '/fixtures/panel-cases.json'), true);
        $bad = $data['cases'][0]['program'];
        $bad['panel']['elements'][0]['tag'] = 'PUMP';
        $this->assertSame('panel element tag e1', program::validate($bad));

        $bad2 = $data['cases'][0]['program'];
        $bad2['panel']['elements'][3]['min'] = 50;
        $bad2['panel']['elements'][3]['max'] = 50;
        $this->assertSame('panel element range e4', program::validate($bad2));
    }
}
