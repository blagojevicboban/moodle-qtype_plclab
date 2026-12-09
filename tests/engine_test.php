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

namespace qtype_plclab;

use qtype_plclab\local\engine;
use qtype_plclab\local\program;
use qtype_plclab\local\scenario;

/**
 * Runs the golden cases of the scan engine (tests/fixtures/cases.json, the same file the JavaScript engine of
 * filter_plclab runs) through the PHP engine. The two engines must agree on every case.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_plclab\local\engine
 * @covers     \qtype_plclab\local\scenario
 */
final class engine_test extends \basic_testcase {
    /**
     * The golden cases.
     *
     * @return array
     */
    private function golden(): array {
        return json_decode(file_get_contents(__DIR__ . '/fixtures/cases.json'), true);
    }

    /**
     * There are at least 40 cases and every program is valid.
     */
    public function test_cases_exist_and_are_valid(): void {
        $golden = $this->golden();
        $this->assertGreaterThanOrEqual(40, count($golden['cases']));
        $this->assertGreaterThanOrEqual(4, count($golden['scenarios']));
        foreach (array_merge($golden['cases'], $golden['scenarios']) as $case) {
            $this->assertNull(program::validate($case['program']), $case['id']);
        }
    }

    /**
     * Every scan-by-scan case gives the expected values after every step.
     */
    public function test_golden_cases(): void {
        foreach ($this->golden()['cases'] as $case) {
            $compiled = engine::compile($case['program']);
            $state = engine::create_state($compiled);
            foreach ($case['steps'] as $i => $step) {
                engine::scan($compiled, $state, $step['in']);
                $now = engine::snapshot($compiled, $state);
                foreach ($step['out'] as $tag => $value) {
                    $this->assertSame($value, $now[$tag], $case['id'] . ' step ' . ($i + 1) . ' tag ' . $tag);
                }
            }
        }
    }

    /**
     * Every scenario case gives the expected values at the expected times.
     */
    public function test_golden_scenarios(): void {
        foreach ($this->golden()['scenarios'] as $case) {
            $this->assertNull(scenario::validate($case['program'], $case['scenario']), $case['id']);
            $run = scenario::run($case['program'], $case['scenario']);
            foreach ($case['expect'] as $check) {
                $this->assertSame(
                    $check['value'],
                    scenario::value_at($run, $check['t'], $check['tag']),
                    $case['id'] . ' t=' . $check['t'] . ' ' . $check['tag']
                );
            }
        }
    }

    /**
     * The scenario problems have the same text as in JavaScript.
     */
    public function test_scenario_validation(): void {
        $program = $this->golden()['cases'][0]['program'];
        $this->assertNull(scenario::validate($program, ['events' => [], 'duration' => 100]));
        $this->assertSame('scenario', scenario::validate($program, null));
        $event = fn($t, $set) => ['events' => [['t' => $t, 'set' => $set]], 'duration' => 10];
        $this->assertSame('scenario event 1', scenario::validate($program, $event(-1, ['START' => 1])));
        $this->assertSame('scenario tag MOTOR', scenario::validate($program, $event(0, ['MOTOR' => 1])));
        $this->assertSame('scenario tag NOPE', scenario::validate($program, $event(0, ['NOPE' => 1])));
        $this->assertSame('scenario value START', scenario::validate($program, $event(0, ['START' => 2])));
        $this->assertSame('scenario duration', scenario::validate($program, ['events' => [], 'duration' => 200000]));
        $this->assertNull(scenario::validate($program, ['events' => [], 'duration' => 199990]));
    }

    /**
     * A coil may not write an input.
     */
    public function test_cannot_write_input(): void {
        $program = $this->golden()['cases'][3]['program'];
        $program['rungs'][0]['logic']['series'][1] = ['coil' => 'A'];
        $this->assertSame('rung 1: cannot write input A', program::validate($program));
    }
}
