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
use qtype_plclab\local\verifier;

/**
 * Unit tests for the program model and the verifier of qtype_plclab.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_plclab\local\program
 * @covers     \qtype_plclab\local\verifier
 */
final class verifier_test extends \advanced_testcase {
    /**
     * A small valid program.
     *
     * @return array
     */
    private function sample(): array {
        return [
            'schema' => 'plclab-v1',
            'tags' => [
                ['name' => 'A', 'addr' => 'I0.0', 'type' => 'BOOL'],
                ['name' => 'Q', 'addr' => 'Q0.0', 'type' => 'BOOL'],
            ],
            'rungs' => [['logic' => ['series' => [['no' => 'A'], ['coil' => 'Q']]]]],
        ];
    }

    /**
     * A valid program passes and an empty one is valid.
     */
    public function test_valid_programs(): void {
        $this->assertNull(program::validate($this->sample()));
        $empty = ['schema' => 'plclab-v1', 'tags' => [], 'rungs' => []];
        $this->assertNull(program::validate($empty));
    }

    /**
     * The problems the JavaScript model reports are reported here with the same text.
     */
    public function test_invalid_programs(): void {
        $this->assertSame('schema', program::validate(null));
        $this->assertSame('structure', program::validate(['schema' => 'plclab-v1']));
        $bad = $this->sample();
        $bad['rungs'][0]['logic']['series'][0] = ['no' => 'ZZZ'];
        $this->assertSame('rung 1: unknown tag ZZZ', program::validate($bad));
        $bad = $this->sample();
        $bad['rungs'][0]['logic']['series'][0] = ['foo' => 'A'];
        $this->assertSame('rung 1: unknown instruction foo', program::validate($bad));
        $bad = $this->sample();
        $bad['tags'][1]['addr'] = 'I0.0';
        $this->assertSame('duplicate address I0.0', program::validate($bad));
    }

    /**
     * A start-stop question: one scenario with expected outputs.
     *
     * @return array [start program, checks]
     */
    private function question(): array {
        $program = [
            'schema' => 'plclab-v1',
            'tags' => [
                ['name' => 'START', 'addr' => 'I0.0', 'type' => 'BOOL'],
                ['name' => 'STOP', 'addr' => 'I0.1', 'type' => 'BOOL'],
                ['name' => 'MOTOR', 'addr' => 'Q0.0', 'type' => 'BOOL'],
            ],
            'rungs' => [],
            'constraints' => ['allowed' => ['no', 'nc', 'coil'], 'maxRungs' => 2],
        ];
        $scenario = [
            'events' => [
                ['t' => 100, 'set' => ['START' => 1]],
                ['t' => 150, 'set' => ['START' => 0]],
                ['t' => 300, 'set' => ['STOP' => 1]],
            ],
            'duration' => 400,
        ];
        $checks = [
            ['type' => 'output_at', 'label' => 'Starts', 'weight' => 1, 'scenario' => $scenario, 'expect' => [
                ['t' => 90, 'tag' => 'MOTOR', 'value' => 0], ['t' => 100, 'tag' => 'MOTOR', 'value' => 1],
            ]],
            ['type' => 'output_at', 'label' => 'Latches', 'weight' => 3, 'scenario' => $scenario, 'expect' => [
                ['t' => 200, 'tag' => 'MOTOR', 'value' => 1],
            ]],
            ['type' => 'output_at', 'label' => 'Stops', 'weight' => 1, 'scenario' => $scenario, 'expect' => [
                ['t' => 300, 'tag' => 'MOTOR', 'value' => 0],
            ]],
        ];
        return [$program, $checks];
    }

    /**
     * A program in the question's tags with the given rungs.
     *
     * @param array $start the start program
     * @param array $rungs logic trees
     * @return string program JSON
     */
    private function answer(array $start, array $rungs): string {
        $start['rungs'] = array_map(fn($logic) => ['logic' => $logic], $rungs);
        return json_encode($start);
    }

    /**
     * A valid answer is reported with its rung count; a bad one is an error.
     */
    public function test_grade_reports_rungs_and_error(): void {
        $report = verifier::grade([], [], json_encode($this->sample()));
        $this->assertNull($report['error']);
        $this->assertSame(1, $report['rungs']);
        $this->assertSame(0.0, $report['fraction']);
        $report = verifier::grade([], [], '{"schema":"x"}');
        $this->assertSame('error_program', $report['error']['key']);
        $report = verifier::grade([], [], str_repeat('x', program::MAX_BYTES + 1));
        $this->assertSame('error_answer_size', $report['error']['key']);
    }

    /**
     * The correct program scores 1, a program without the latch scores by the weights.
     */
    public function test_grade_by_weights(): void {
        [$start, $checks] = $this->question();
        $good = $this->answer($start, [['series' => [
            ['parallel' => [['no' => 'START'], ['no' => 'MOTOR']]], ['nc' => 'STOP'], ['coil' => 'MOTOR'],
        ]]]);
        $report = verifier::grade($start, $checks, $good);
        $this->assertNull($report['error']);
        $this->assertSame(1.0, $report['fraction']);
        $this->assertCount(3, $report['results']);
        // Without the latch the motor starts and stops, but does not hold: weights 1 + 3 + 1, only "Latches" fails.
        $nolatch = $this->answer($start, [['series' => [['no' => 'START'], ['nc' => 'STOP'], ['coil' => 'MOTOR']]]]);
        $report = verifier::grade($start, $checks, $nolatch);
        $this->assertEqualsWithDelta(0.4, $report['fraction'], 0.0001);
        $this->assertFalse($report['results'][1]['passed']);
        $this->assertSame(['t' => 200, 'tag' => 'MOTOR', 'expected' => 1, 'actual' => 0], $report['results'][1]['detail']);
        $this->assertSame('Latches', $report['results'][1]['label']);
        $empty = verifier::grade($start, $checks, $this->answer($start, []));
        $this->assertSame(0.2, $empty['fraction']);
    }

    /**
     * The constraints of the start program are enforced by the server.
     */
    public function test_constraints_enforced(): void {
        [$start, $checks] = $this->question();
        $set = $this->answer($start, [['series' => [['no' => 'START'], ['set' => 'MOTOR']]]]);
        $report = verifier::grade($start, $checks, $set);
        $this->assertSame('error_constraint', $report['error']['key']);
        $this->assertSame('rung 1: instruction set is not allowed', $report['error']['a']);
        $three = $this->answer($start, array_fill(0, 3, ['series' => [['no' => 'START'], ['coil' => 'MOTOR']]]));
        $this->assertSame('more than 2 rungs', verifier::grade($start, $checks, $three)['error']['a']);
        // A student cannot lift the constraints by editing them in the answer.
        $answer = json_decode($three, true);
        unset($answer['constraints']);
        $this->assertSame('more than 2 rungs', verifier::grade($start, $checks, json_encode($answer))['error']['a']);
        // Locked rungs must stay as they were.
        $start['rungs'] = [['logic' => ['series' => [['no' => 'START'], ['coil' => 'MOTOR']]]]];
        $start['constraints']['locked'] = [0];
        $changed = $this->answer($start, [['series' => [['nc' => 'START'], ['coil' => 'MOTOR']]]]);
        $this->assertSame('rung 1 is locked', verifier::grade($start, $checks, $changed)['error']['a']);
        $kept = $this->answer($start, [$start['rungs'][0]['logic'], ['series' => [['nc' => 'STOP'], ['coil' => 'MOTOR']]]]);
        $this->assertNull(verifier::grade($start, $checks, $kept)['error']);
    }

    /**
     * Checks are validated against the start program.
     */
    public function test_validate_checks(): void {
        [$start, $checks] = $this->question();
        $this->assertNull(verifier::validate_checks([]));
        $this->assertNull(verifier::validate_checks($checks, $start));
        $this->assertNotNull(verifier::validate_checks('x'));
        $this->assertSame('check 1: type', verifier::validate_checks([['type' => 'nope']])['a']);
        $bad = $checks;
        $bad[0]['expect'][0]['tag'] = 'NOPE';
        $this->assertSame('check 1: expect tag NOPE', verifier::validate_checks($bad, $start)['a']);
        $bad = $checks;
        $bad[1]['scenario']['events'][0]['set'] = ['MOTOR' => 1];
        $this->assertSame('check 2: scenario tag MOTOR', verifier::validate_checks($bad, $start)['a']);
        $bad = $checks;
        $bad[2]['weight'] = 0;
        $this->assertSame('check 3: weight', verifier::validate_checks($bad, $start)['a']);
        $bad = $checks;
        $bad[0]['expect'] = [];
        $this->assertSame('check 1: expect', verifier::validate_checks($bad, $start)['a']);
    }

    /**
     * A program with an on-delay timer of 3 seconds and an up counter.
     *
     * @return array
     */
    private function timed(): array {
        return [
            'schema' => 'plclab-v1',
            'meta' => ['scanMs' => 10],
            'tags' => [
                ['name' => 'START', 'addr' => 'I0.0', 'type' => 'BOOL'],
                ['name' => 'BTN', 'addr' => 'I0.1', 'type' => 'BOOL'],
                ['name' => 'Q', 'addr' => 'Q0.0', 'type' => 'BOOL'],
            ],
            'blocks' => [['name' => 'T1', 'type' => 'TON', 'pt' => 3000], ['name' => 'C1', 'type' => 'CTU', 'pt' => 2]],
            'rungs' => [
                ['logic' => ['series' => [['no' => 'START'], ['ton' => 'T1']]]],
                ['logic' => ['series' => [['no' => 'T1'], ['coil' => 'Q']]]],
                ['logic' => ['series' => [['p' => 'BTN'], ['ctu' => 'C1']]]],
            ],
        ];
    }

    /**
     * Function blocks are validated like in JavaScript.
     */
    public function test_blocks_validation(): void {
        $program = $this->timed();
        $this->assertNull(program::validate($program));
        $bad = $program;
        $bad['blocks'][0]['pt'] = -1;
        $this->assertSame('block preset T1', program::validate($bad));
        $bad = $program;
        $bad['blocks'][] = ['name' => 'START', 'type' => 'TON', 'pt' => 10];
        $this->assertSame('duplicate tag START', program::validate($bad));
        $bad = $program;
        $bad['blocks'][0]['type'] = 'XYZ';
        $this->assertSame('block T1', program::validate($bad));
        $bad = $program;
        $bad['rungs'][0]['logic']['series'][1] = ['tof' => 'T1'];
        $this->assertSame('rung 1: wrong block T1', program::validate($bad));
        $bad = $program;
        $bad['rungs'][0]['logic']['series'][1] = ['ton' => 'NOPE'];
        $this->assertSame('rung 1: unknown block NOPE', program::validate($bad));
        $bad = $program;
        $bad['rungs'][] = ['logic' => ['series' => [['no' => 'START'], ['ton' => 'T1']]]];
        $this->assertSame('rung 4: block used twice T1', program::validate($bad));
        $bad = $program;
        $bad['rungs'][1]['logic']['series'][1] = ['coil' => 'T1'];
        $this->assertSame('rung 2: unknown tag T1', program::validate($bad));
        $bad = $program;
        $bad['blocks'][] = ['name' => 'B1', 'type' => 'BLINK', 'pt' => 0, 'pt2' => 10];
        $this->assertSame('block preset B1', program::validate($bad));
    }

    /**
     * The timing and counter_value checks grade a program over a time script.
     */
    public function test_timing_and_counter_checks(): void {
        $start = $this->timed();
        $scenario = ['events' => [['t' => 100, 'set' => ['START' => 1]]], 'duration' => 4000];
        $counts = ['events' => [
            ['t' => 100, 'set' => ['BTN' => 1]], ['t' => 120, 'set' => ['BTN' => 0]],
            ['t' => 200, 'set' => ['BTN' => 1]],
        ], 'duration' => 300];
        $checks = [
            ['type' => 'timing', 'label' => 'On-delay', 'scenario' => $scenario, 'tag' => 'Q', 'value' => 1, 'at' => 3100],
            ['type' => 'timing', 'scenario' => $scenario, 'tag' => 'Q', 'value' => 1, 'at' => 3100, 'tolerance' => 0],
            ['type' => 'counter_value', 'scenario' => $counts, 'expect' => [
                ['t' => 100, 'counter' => 'C1', 'value' => 1], ['t' => 300, 'counter' => 'C1', 'value' => 2],
            ]],
            ['type' => 'output_at', 'scenario' => $scenario, 'expect' => [
                ['t' => 3090, 'tag' => 'T1', 'value' => 0], ['t' => 3100, 'tag' => 'T1', 'value' => 1],
            ]],
        ];
        $this->assertNull(verifier::validate_checks($checks, $start));
        $report = verifier::grade($start, $checks, json_encode($start));
        $this->assertNull($report['error']);
        $this->assertSame(1.0, $report['fraction']);
        // A delay of 2 seconds fails the timing check, because Q already rises before the window.
        $fast = $start;
        $fast['blocks'][0]['pt'] = 2000;
        $report = verifier::grade($start, $checks, json_encode($fast));
        $this->assertFalse($report['results'][0]['passed']);
        $this->assertSame(3080, $report['results'][0]['detail']['t']);
        $this->assertSame(1, $report['results'][0]['detail']['actual']);
        $this->assertSame(0.25, $report['fraction']);
        // A delay of 4 seconds is too late.
        $slow = $start;
        $slow['blocks'][0]['pt'] = 4000;
        $report = verifier::grade($start, $checks, json_encode($slow));
        $this->assertFalse($report['results'][0]['passed']);
        $this->assertSame(0, $report['results'][0]['detail']['actual']);
        // Check definitions are validated.
        $bad = $checks;
        $bad[0]['at'] = -5;
        $this->assertSame('check 1: at', verifier::validate_checks($bad, $start)['a']);
        $bad = $checks;
        $bad[0]['tag'] = 'NOPE';
        $this->assertSame('check 1: tag NOPE', verifier::validate_checks($bad, $start)['a']);
        $bad = $checks;
        $bad[2]['expect'][0]['counter'] = 'T1';
        $this->assertSame('check 3: expect counter T1', verifier::validate_checks($bad, $start)['a']);
        $bad = $checks;
        $bad[3]['expect'][0]['tag'] = 'T1.ET';
        $this->assertNull(verifier::validate_checks($bad, $start));
    }

    /**
     * The register_value check grades the integer value of a word tag, and word operands are validated.
     */
    public function test_register_value_check(): void {
        $start = [
            'schema' => 'plclab-v1',
            'tags' => [
                ['name' => 'SENSOR', 'addr' => 'IW0', 'type' => 'INT'],
                ['name' => 'PERCENT', 'addr' => 'MW0', 'type' => 'INT'],
            ],
            'rungs' => [['logic' => ['series' => [['scale' => ['SENSOR', 'PERCENT', 0, 4095, 0, 100]]]]]],
        ];
        $scenario = ['events' => [['t' => 0, 'set' => ['SENSOR' => 2048]], ['t' => 100, 'set' => ['SENSOR' => 4095]]],
            'duration' => 200];
        $checks = [['type' => 'register_value', 'label' => 'Percent', 'scenario' => $scenario, 'expect' => [
            ['t' => 0, 'tag' => 'PERCENT', 'value' => 50], ['t' => 100, 'tag' => 'PERCENT', 'value' => 100],
        ]]];
        $this->assertNull(program::validate($start));
        $this->assertNull(verifier::validate_checks($checks, $start));
        $report = verifier::grade($start, $checks, json_encode($start));
        $this->assertNull($report['error']);
        $this->assertSame(1.0, $report['fraction']);
        // A wrong output range fails with the first wrong value in the detail.
        $wrong = $start;
        $wrong['rungs'][0]['logic']['series'][0] = ['scale' => ['SENSOR', 'PERCENT', 0, 4095, 0, 200]];
        $report = verifier::grade($start, $checks, json_encode($wrong));
        $this->assertSame(0.0, $report['fraction']);
        $this->assertSame(['t' => 0, 'tag' => 'PERCENT', 'expected' => 50, 'actual' => 100], $report['results'][0]['detail']);
        // A student program that writes an input word, or uses a bad operand, is refused with the JavaScript text.
        $bad = $start;
        $bad['rungs'][0]['logic']['series'][0] = ['mov' => [5, 'SENSOR']];
        $report = verifier::grade($start, $checks, json_encode($bad));
        $this->assertSame('rung 1: cannot write SENSOR', $report['error']['a']);
        $bad['rungs'][0]['logic']['series'][0] = ['add' => ['SENSOR', 1]];
        $this->assertSame('rung 1: operands add', program::validate($bad));
        $bad['rungs'][0]['logic']['series'][0] = ['gt' => ['NOPE', 1]];
        $this->assertSame('rung 1: unknown operand NOPE', program::validate($bad));
        $bad['rungs'][0]['logic']['series'][0] = ['no' => 'SENSOR'];
        $this->assertSame('rung 1: not a bit tag SENSOR', program::validate($bad));
        // The check definition is validated: integer values only, known tags only, analogue input in range.
        $bad = $checks;
        $bad[0]['expect'][0]['value'] = 1.5;
        $this->assertSame('check 1: expect 1', verifier::validate_checks($bad, $start)['a']);
        $bad = $checks;
        $bad[0]['expect'][1]['tag'] = 'NOPE';
        $this->assertSame('check 1: expect tag NOPE', verifier::validate_checks($bad, $start)['a']);
        $bad = $checks;
        $bad[0]['scenario']['events'][0]['set']['SENSOR'] = 4096;
        $this->assertSame('check 1: scenario value SENSOR', verifier::validate_checks($bad, $start)['a']);
        // The analogue input is limited to 0..4095 by the engine too.
        $compiled = engine::compile($start);
        $state = engine::create_state($compiled);
        engine::scan($compiled, $state, ['SENSOR' => 9000]);
        $this->assertSame(4095, engine::snapshot($compiled, $state)['SENSOR']);
    }
}
