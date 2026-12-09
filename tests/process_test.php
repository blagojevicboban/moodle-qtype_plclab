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
 * PHPUnit tests for the PHP process models (golden parity with JavaScript) and the scenario / closed_loop checks.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab;

use qtype_plclab\local\process;
use qtype_plclab\local\program;
use qtype_plclab\local\verifier;

/**
 * Golden closed-loop cases and verifier tests for phase D.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_plclab\local\process
 * @covers     \qtype_plclab\local\verifier
 */
final class process_test extends \basic_testcase {
    /**
     * Every golden process case produces the exact same integer states in PHP as in JavaScript.
     */
    public function test_golden_process_cases(): void {
        $data = json_decode(file_get_contents(__DIR__ . '/fixtures/process-cases.json'), true);
        $this->assertGreaterThanOrEqual(14, count($data['cases']));
        foreach ($data['cases'] as $case) {
            $this->assertNull(program::validate($case['program']), $case['id']);
            $run = process::run(
                $case['program'],
                $case['program']['process'],
                $case['events'] ?? [],
                $case['duration']
            );
            foreach ($case['expect'] as $exp) {
                $row = $run['states'][intdiv($exp['t'], $run['scanms'])] ?? null;
                $this->assertNotNull($row, $case['id'] . ' missing state at ' . $exp['t']);
                $this->assertSame(
                    $exp['value'],
                    $row[$exp['field']] ?? null,
                    $case['id'] . ' t=' . $exp['t'] . ' ' . $exp['field']
                );
            }
        }
    }

    /**
     * Process validation accepts valid specs and rejects bad types or parameters.
     */
    public function test_process_validation(): void {
        $this->assertNull(process::validate(null));
        $this->assertNull(process::validate(['type' => 'tank', 'params' => ['level0' => 5000]]));
        $this->assertSame('process type', process::validate(['type' => 'rocket']));
        $this->assertSame('process param bad', process::validate(['type' => 'tank', 'params' => ['bad' => 1]]));
        $this->assertSame('process param level0', process::validate(['type' => 'tank', 'params' => ['level0' => -5]]));
    }

    /**
     * Verifier grades closed_loop invariants and expectations, and catches violations.
     */
    public function test_closed_loop_verifier(): void {
        $data = json_decode(file_get_contents(__DIR__ . '/fixtures/process-cases.json'), true);
        $tank = $data['cases'][0]['program'];
        $checks = [[
            'type' => 'closed_loop',
            'label' => 'Tank never overflows and fills',
            'weight' => 2,
            'duration' => 7000,
            'invariants' => [
                ['field' => 'overflow', 'op' => 'eq', 'value' => 0],
                ['field' => 'level', 'op' => 'le', 'value' => 8100],
            ],
            'expect' => [
                ['t' => 6500, 'field' => 'PUMP', 'op' => 'eq', 'value' => 0],
                ['t' => 6500, 'field' => 'level', 'op' => 'ge', 'value' => 7900],
            ],
        ]];
        $this->assertNull(verifier::validate_checks($checks, $tank));
        $report = verifier::grade($tank, $checks, json_encode($tank));
        $this->assertNull($report['error']);
        $this->assertSame(1.0, $report['fraction']);
        $this->assertTrue($report['results'][0]['passed']);

        // A broken program that keeps the pump on forever fails the overflow invariant.
        $broken = $tank;
        $broken['rungs'] = [['logic' => ['series' => [['nc' => 'LOW'], ['set' => 'PUMP']]]]];
        $badreport = verifier::grade($tank, $checks, json_encode($broken));
        $this->assertSame(0.0, $badreport['fraction']);
        $this->assertFalse($badreport['results'][0]['passed']);
        $this->assertSame('level', $badreport['results'][0]['detail']['tag']);
    }

    /**
     * Verifier supports the unified scenario check type.
     */
    public function test_scenario_check(): void {
        $prog = [
            'schema' => 'plclab-v1',
            'meta' => ['scanMs' => 10],
            'tags' => [
                ['name' => 'A', 'addr' => 'I0.0', 'type' => 'BOOL'],
                ['name' => 'Q', 'addr' => 'Q0.0', 'type' => 'BOOL'],
                ['name' => 'W', 'addr' => 'MW0', 'type' => 'INT'],
            ],
            'rungs' => [
                ['logic' => ['series' => [['no' => 'A'], ['coil' => 'Q']]]],
                ['logic' => ['series' => [['no' => 'A'], ['mov' => [42, 'W']]]]],
            ],
        ];
        $checks = [[
            'type' => 'scenario',
            'label' => 'Bit and word',
            'weight' => 1,
            'scenario' => ['events' => [['t' => 20, 'set' => ['A' => 1]]], 'duration' => 50],
            'expect' => [
                ['t' => 10, 'tag' => 'Q', 'value' => 0],
                ['t' => 20, 'tag' => 'Q', 'value' => 1],
                ['t' => 20, 'tag' => 'W', 'value' => 42],
            ],
        ]];
        $this->assertNull(verifier::validate_checks($checks, $prog));
        $report = verifier::grade($prog, $checks, json_encode($prog));
        $this->assertSame(1.0, $report['fraction']);
    }
}
