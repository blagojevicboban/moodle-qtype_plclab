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
 * The server-side verifier of PLCLab questions. Phase 0: it validates the program and the checks but runs no scan
 * engine yet, so every program scores 0. The scan engine and the first check types arrive in phase A.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab\local;

/**
 * Grades a submitted program against the checks of a question.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class verifier {
    /**
     * Validate the checks of a question.
     *
     * @param mixed $checks decoded JSON
     * @param array|null $start the decoded start program
     * @return array|null null when valid, otherwise ['key' => lang string key, 'a' => placeholder]
     */
    public static function validate_checks($checks, ?array $start = null): ?array {
        if (!is_array($checks)) {
            return ['key' => 'error_checks', 'a' => 'json'];
        }
        if (count($checks) > 0) {
            return ['key' => 'error_checks', 'a' => 'no check types yet'];
        }
        return null;
    }

    /**
     * Grade a submitted program.
     *
     * @param array $template the decoded start program
     * @param array $checks the checks of the question
     * @param string $answer the submitted program JSON
     * @return array report: error (null or ['key', 'a']), rungs, results, fraction
     */
    public static function grade(array $template, array $checks, string $answer): array {
        $report = ['error' => null, 'rungs' => 0, 'results' => [], 'fraction' => 0.0];
        if (strlen($answer) > program::MAX_BYTES) {
            $report['error'] = ['key' => 'error_answer_size', 'a' => ''];
            return $report;
        }
        $program = json_decode($answer, true);
        $problem = program::validate($program);
        if ($problem !== null) {
            $report['error'] = ['key' => 'error_program', 'a' => $problem];
            return $report;
        }
        $report['rungs'] = count($program['rungs']);
        return $report;
    }
}
