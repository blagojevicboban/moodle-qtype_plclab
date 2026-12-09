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
}
