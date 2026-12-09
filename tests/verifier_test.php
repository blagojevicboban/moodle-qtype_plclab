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
     * Phase 0: a valid answer is reported with its rung count and scores 0, a bad one is an error.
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
     * Only an empty list of checks is valid until the check types exist.
     */
    public function test_validate_checks(): void {
        $this->assertNull(verifier::validate_checks([]));
        $this->assertNotNull(verifier::validate_checks('x'));
        $this->assertNotNull(verifier::validate_checks([['type' => 'output_at']]));
    }
}
