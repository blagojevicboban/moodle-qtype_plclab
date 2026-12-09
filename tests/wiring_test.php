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
 * PHPUnit tests for hardware wiring parity (16 golden cases) and the wiring verifier check.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab;

use qtype_plclab\local\verifier;
use qtype_plclab\local\wiring;

/**
 * Golden wiring cases and verifier tests for phase E.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_plclab\local\wiring
 * @covers     \qtype_plclab\local\verifier
 */
final class wiring_test extends \basic_testcase {
    /**
     * All 16 golden wiring cases produce the exact same ok flag and issue codes in PHP as in JavaScript.
     */
    public function test_golden_wiring_cases(): void {
        $data = json_decode(file_get_contents(__DIR__ . '/fixtures/wiring-cases.json'), true);
        $this->assertGreaterThanOrEqual(16, count($data['cases']));
        foreach ($data['cases'] as $case) {
            $this->assertNull(wiring::validate($case['wiring']), $case['id']);
            $res = wiring::check($case['wiring']);
            $this->assertSame($case['ok'], $res['ok'], $case['id'] . ' ok');
            $codes = array_column($res['issues'], 'code');
            $this->assertSame($case['codes'], $codes, $case['id'] . ' codes');
        }
    }

    /**
     * Verifier grades a wiring check, reports diagnostic codes on fault, and locks hardware definitions.
     */
    public function test_wiring_verifier(): void {
        $data = json_decode(file_get_contents(__DIR__ . '/fixtures/wiring-cases.json'), true);
        $good = ['schema' => 'plclab-v1', 'tags' => [], 'rungs' => [], 'wiring' => $data['cases'][0]['wiring']];
        $template = $good;
        $template['wiring']['wires'] = [];
        $checks = [['type' => 'wiring', 'label' => 'Wire 24V and buttons', 'weight' => 1]];

        $this->assertNull(verifier::validate_checks($checks, $template));
        $pass = verifier::grade($template, $checks, json_encode($good));
        $this->assertNull($pass['error']);
        $this->assertSame(1.0, $pass['fraction']);

        // Unwired submission fails with missing_plc_power.
        $fail = verifier::grade($template, $checks, json_encode($template));
        $this->assertSame(0.0, $fail['fraction']);
        $this->assertStringContainsString('missing_plc_power', $fail['results'][0]['reason']);

        // Tampering with PLC type is rejected by hardware lock.
        $tampered = $good;
        $tampered['wiring']['plc']['inputType'] = 'NPN';
        $blocked = verifier::grade($template, $checks, json_encode($tampered));
        $this->assertNotNull($blocked['error']);
        $this->assertSame('error_constraint', $blocked['error']['key']);
    }
}
