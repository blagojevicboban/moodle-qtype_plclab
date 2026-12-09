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
 * The server-side verifier of PLCLab questions: it validates the program and the checks, runs the program over the
 * scenarios of the checks and scores by the weights of the passed checks. The grade is always computed here.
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
    /** Check types of the current phase. */
    public const CHECK_TYPES = [
        'output_at', 'timing', 'counter_value', 'register_value', 'scenario', 'closed_loop', 'wiring', 'panel_binding',
    ];

    /** Largest number of checks in one question. */
    public const MAX_CHECKS = 30;

    /**
     * Validate the checks of a question.
     *
     * @param mixed $checks decoded JSON
     * @param array|null $start the decoded start program
     * @return array|null null when valid, otherwise ['key' => lang string key, 'a' => placeholder]
     */
    public static function validate_checks($checks, ?array $start = null): ?array {
        if (!is_array($checks) || ($checks !== [] && !array_is_list($checks))) {
            return ['key' => 'error_checks', 'a' => 'json'];
        }
        if (count($checks) > self::MAX_CHECKS) {
            return ['key' => 'error_checks', 'a' => 'too many checks'];
        }
        $program = $start !== null && program::validate($start) === null ? $start : null;
        foreach ($checks as $i => $check) {
            $where = 'check ' . ($i + 1) . ': ';
            if (!is_array($check) || !in_array($check['type'] ?? null, self::CHECK_TYPES, true)) {
                return ['key' => 'error_checks', 'a' => $where . 'type'];
            }
            if (isset($check['weight']) && !(is_int($check['weight']) && $check['weight'] > 0)) {
                return ['key' => 'error_checks', 'a' => $where . 'weight'];
            }
            if (isset($check['label']) && !is_string($check['label'])) {
                return ['key' => 'error_checks', 'a' => $where . 'label'];
            }
            if ($check['type'] === 'closed_loop') {
                $problem = self::validate_closed_loop($check, $program);
            } else if ($check['type'] === 'wiring') {
                $problem = $program !== null && !isset($program['wiring']) ? 'wiring' : null;
            } else if ($check['type'] === 'panel_binding') {
                $problem = self::validate_panel_binding($check);
            } else {
                $problem = self::validate_scenario_part($check, $program);
                if ($problem === null) {
                    $problem = match ($check['type']) {
                        'output_at' => self::validate_output_at($check, $program),
                        'timing' => self::validate_timing($check, $program),
                        'register_value', 'scenario' => self::validate_register_value($check, $program),
                        default => self::validate_counter_value($check, $program),
                    };
                }
            }
            if ($problem !== null) {
                return ['key' => 'error_checks', 'a' => $where . $problem];
            }
        }
        return null;
    }

    /**
     * Validate the scenario of a check.
     *
     * @param array $check the check
     * @param array|null $program the valid start program, or null when it is not known
     * @return string|null
     */
    private static function validate_scenario_part(array $check, ?array $program): ?string {
        if ($program !== null) {
            return scenario::validate($program, $check['scenario'] ?? null);
        }
        return !isset($check['scenario']) || !is_array($check['scenario']) ? 'scenario' : null;
    }

    /**
     * The names a check may read in a program: tags, block outputs, and NAME.ET (timers) and NAME.CV (counters).
     *
     * @param array $program a valid program
     * @return array name => true
     */
    private static function readable_names(array $program): array {
        $names = array_fill_keys(array_column($program['tags'], 'name'), true);
        foreach ($program['blocks'] ?? [] as $block) {
            $names[$block['name']] = true;
            $suffix = program::BLOCK_TYPES[$block['type']] === 'timer' ? '.ET' : '.CV';
            $names[$block['name'] . $suffix] = true;
        }
        return $names;
    }

    /**
     * Validate a timing check: a tag takes a value at a time, within a tolerance.
     *
     * @param array $check the check
     * @param array|null $program the valid start program, or null when it is not known
     * @return string|null
     */
    private static function validate_timing(array $check, ?array $program): ?string {
        if (!is_string($check['tag'] ?? null) || !in_array($check['value'] ?? null, [0, 1], true)) {
            return 'tag';
        }
        if (!is_int($check['at'] ?? null) || $check['at'] < 0) {
            return 'at';
        }
        if (array_key_exists('tolerance', $check) && !(is_int($check['tolerance']) && $check['tolerance'] >= 0)) {
            return 'tolerance';
        }
        if ($program !== null && !isset(self::readable_names($program)[$check['tag']])) {
            return 'tag ' . $check['tag'];
        }
        return null;
    }

    /**
     * Validate a register_value check: integer values of word tags (or NAME.ET, NAME.CV) at given times.
     *
     * @param array $check the check
     * @param array|null $program the valid start program, or null when it is not known
     * @return string|null
     */
    private static function validate_register_value(array $check, ?array $program): ?string {
        $expected = $check['expect'] ?? null;
        if (!is_array($expected) || $expected === [] || !array_is_list($expected)) {
            return 'expect';
        }
        foreach ($expected as $j => $expect) {
            if (
                !is_array($expect) || !is_int($expect['t'] ?? null) || $expect['t'] < 0 ||
                    !is_string($expect['tag'] ?? null) || !is_int($expect['value'] ?? null) ||
                    abs($expect['value']) > program::LITERAL_MAX
            ) {
                return 'expect ' . ($j + 1);
            }
            if ($program !== null && !isset(self::readable_names($program)[$expect['tag']])) {
                return 'expect tag ' . $expect['tag'];
            }
        }
        return null;
    }

    /**
     * Validate a counter_value check: the counts of counters at given times.
     *
     * @param array $check the check
     * @param array|null $program the valid start program, or null when it is not known
     * @return string|null
     */
    private static function validate_counter_value(array $check, ?array $program): ?string {
        $expected = $check['expect'] ?? null;
        if (!is_array($expected) || $expected === [] || !array_is_list($expected)) {
            return 'expect';
        }
        $counters = [];
        foreach ($program['blocks'] ?? [] as $block) {
            if (program::BLOCK_TYPES[$block['type']] === 'counter') {
                $counters[$block['name']] = true;
            }
        }
        foreach ($expected as $j => $expect) {
            if (
                !is_array($expect) || !is_int($expect['t'] ?? null) || $expect['t'] < 0 || !is_string($expect['counter'] ?? null) ||
                    !is_int($expect['value'] ?? null) || $expect['value'] < 0 || $expect['value'] > program::MAX_COUNT
            ) {
                return 'expect ' . ($j + 1);
            }
            if ($program !== null && !isset($counters[$expect['counter']])) {
                return 'expect counter ' . $expect['counter'];
            }
        }
        return null;
    }

    /**
     * Validate an output_at check: the expected tag values at given times.
     *
     * @param array $check the check
     * @param array|null $program the valid start program, or null when it is not known
     * @return string|null
     */
    private static function validate_output_at(array $check, ?array $program): ?string {
        $expected = $check['expect'] ?? null;
        if (!is_array($expected) || $expected === [] || !array_is_list($expected)) {
            return 'expect';
        }
        foreach ($check['expect'] as $j => $expect) {
            if (
                !is_array($expect) || !is_int($expect['t'] ?? null) || $expect['t'] < 0 ||
                    !is_string($expect['tag'] ?? null) || !in_array($expect['value'] ?? null, [0, 1], true)
            ) {
                return 'expect ' . ($j + 1);
            }
            if ($program !== null && !isset(self::readable_names($program)[$expect['tag']])) {
                return 'expect tag ' . $expect['tag'];
            }
        }
        return null;
    }

    /**
     * Validate a panel_binding check: list of required HMI element bindings.
     *
     * @param array $check the check
     * @return string|null
     */
    private static function validate_panel_binding(array $check): ?string {
        $req = $check['require'] ?? null;
        if (!is_array($req) || $req === [] || !array_is_list($req)) {
            return 'require';
        }
        foreach ($req as $j => $item) {
            if (
                !is_array($item) || !in_array($item['kind'] ?? null, panel::KINDS, true) ||
                    !is_string($item['tag'] ?? null) || $item['tag'] === ''
            ) {
                return 'require ' . ($j + 1);
            }
            if (isset($item['mode']) && !in_array($item['mode'], panel::BUTTON_MODES, true)) {
                return 'require ' . ($j + 1);
            }
            if (isset($item['color']) && !in_array($item['color'], panel::LAMP_COLORS, true)) {
                return 'require ' . ($j + 1);
            }
        }
        return null;
    }

    /**
     * Validate a closed_loop check: process spec, duration/events, invariants and/or time expectations.
     *
     * @param array $check the check
     * @param array|null $program the valid start program, or null when it is not known
     * @return string|null
     */
    private static function validate_closed_loop(array $check, ?array $program): ?string {
        $spec = $check['process'] ?? ($program['process'] ?? null);
        if ($spec === null) {
            return 'process';
        }
        $procproblem = process::validate($spec);
        if ($procproblem !== null) {
            return $procproblem;
        }
        $duration = $check['duration'] ?? null;
        $scanms = $program !== null ? engine::compile($program)['scanms'] : engine::DEFAULT_SCAN_MS;
        if (!is_int($duration) || $duration < 0 || intdiv($duration, $scanms) + 1 > process::MAX_SCANS) {
            return 'duration';
        }
        if (array_key_exists('events', $check)) {
            $scen = ['events' => $check['events'], 'duration' => $duration];
            if ($program !== null) {
                $sprob = scenario::validate($program, $scen);
                if ($sprob !== null) {
                    return $sprob;
                }
            } else if (!is_array($check['events'])) {
                return 'events';
            }
        }
        $invs = $check['invariants'] ?? [];
        $exps = $check['expect'] ?? [];
        if (!is_array($invs) || !is_array($exps) || ($invs === [] && $exps === [])) {
            return 'invariants';
        }
        foreach ($invs as $j => $inv) {
            $op = $inv['op'] ?? 'eq';
            if (
                !is_array($inv) || !is_string($inv['field'] ?? null) || !in_array($op, process::OPS, true) ||
                    !is_int($inv['value'] ?? null) || abs($inv['value']) > program::LITERAL_MAX
            ) {
                return 'invariant ' . ($j + 1);
            }
            if (array_key_exists('from', $inv) && (!is_int($inv['from']) || $inv['from'] < 0)) {
                return 'invariant ' . ($j + 1);
            }
            if (array_key_exists('to', $inv) && (!is_int($inv['to']) || $inv['to'] < 0)) {
                return 'invariant ' . ($j + 1);
            }
        }
        foreach ($exps as $j => $exp) {
            $op = $exp['op'] ?? 'eq';
            if (
                !is_array($exp) || !is_int($exp['t'] ?? null) || $exp['t'] < 0 || !is_string($exp['field'] ?? null) ||
                    !in_array($op, process::OPS, true) || !is_int($exp['value'] ?? null) ||
                    abs($exp['value']) > program::LITERAL_MAX
            ) {
                return 'expect ' . ($j + 1);
            }
        }
        return null;
    }

    /**
     * Compare a submitted program with the constraints and the locked rungs of the starting program.
     *
     * @param array $template the decoded start program (may be empty)
     * @param array $program the valid submitted program
     * @return string|null a short English description of the first violation, or null
     */
    public static function constraint_violation(array $template, array $program): ?string {
        if (program::validate($template) !== null) {
            return null;
        }
        $constraints = $template['constraints'] ?? [];
        if (isset($constraints['maxRungs']) && count($program['rungs']) > $constraints['maxRungs']) {
            return 'more than ' . $constraints['maxRungs'] . ' rungs';
        }
        if (isset($constraints['allowed'])) {
            foreach ($program['rungs'] as $i => $rung) {
                $kind = self::first_disallowed($rung['logic'], $constraints['allowed']);
                if ($kind !== null) {
                    return 'rung ' . ($i + 1) . ': instruction ' . $kind . ' is not allowed';
                }
            }
        }
        foreach ($constraints['locked'] ?? [] as $index) {
            $mine = $program['rungs'][$index]['logic'] ?? null;
            if ($mine === null || $mine != ($template['rungs'][$index]['logic'] ?? null)) {
                return 'rung ' . ($index + 1) . ' is locked';
            }
        }
        if (isset($template['wiring'])) {
            if (
                !isset($program['wiring']) ||
                    ($program['wiring']['plc'] ?? null) != $template['wiring']['plc'] ||
                    ($program['wiring']['devices'] ?? null) != $template['wiring']['devices']
            ) {
                return 'wiring hardware is locked';
            }
        }
        return null;
    }

    /**
     * The first instruction in a node that is not in the allowed list.
     *
     * @param array $node series, parallel or leaf
     * @param array $allowed allowed instruction names
     * @return string|null
     */
    private static function first_disallowed(array $node, array $allowed): ?string {
        $key = (string) array_key_first($node);
        if ($key === 'series' || $key === 'parallel') {
            foreach ($node[$key] as $child) {
                $found = self::first_disallowed($child, $allowed);
                if ($found !== null) {
                    return $found;
                }
            }
            return null;
        }
        return in_array($key, $allowed, true) ? null : $key;
    }

    /**
     * Grade a submitted program.
     *
     * @param array $template the decoded start program
     * @param array $checks the checks of the question
     * @param string $answer the submitted program JSON
     * @return array report: error (null or ['key', 'a']), rungs, results, fraction. Each result has label, weight,
     *         passed and, for a failed check, the first wrong value in detail (t, tag, expected, actual) or a reason.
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
        $violation = self::constraint_violation($template, $program);
        if ($violation !== null) {
            $report['error'] = ['key' => 'error_constraint', 'a' => $violation];
            return $report;
        }
        $total = 0;
        $earned = 0;
        foreach ($checks as $check) {
            $weight = $check['weight'] ?? 1;
            $result = self::run_check($program, $check);
            $result['weight'] = $weight;
            $result['label'] = $check['label'] ?? '';
            $result['type'] = $check['type'];
            $report['results'][] = $result;
            $total += $weight;
            $earned += $result['passed'] ? $weight : 0;
        }
        $report['fraction'] = $total > 0 ? (float) ($earned / $total) : 0.0;
        return $report;
    }

    /**
     * Run a timing check: the tag has the value at the time plus the tolerance, and had not yet before the window.
     * The tolerance is one scan when the check does not give one.
     *
     * @param array $check the check
     * @param array $run result of scenario::run()
     * @param array $result the result array to fill
     * @return array the result
     */
    private static function run_timing(array $check, array $run, array $result): array {
        $tolerance = $check['tolerance'] ?? $run['scanms'];
        $late = $check['at'] + $tolerance;
        $actual = scenario::value_at($run, $late, $check['tag']);
        if ($actual !== $check['value']) {
            $result['detail'] = ['t' => $late, 'tag' => $check['tag'], 'expected' => $check['value'], 'actual' => $actual];
            return $result;
        }
        $early = $check['at'] - $tolerance - $run['scanms'];
        $before = $early >= 0 ? scenario::value_at($run, $early, $check['tag']) : null;
        if ($before === $check['value']) {
            $result['detail'] = ['t' => $early, 'tag' => $check['tag'], 'expected' => 1 - $check['value'], 'actual' => $before];
            return $result;
        }
        $result['passed'] = true;
        return $result;
    }

    /**
     * Run a closed_loop check on a valid submitted program.
     *
     * @param array $program the submitted program
     * @param array $check the check
     * @param array $result initial result array
     * @return array
     */
    private static function run_closed_loop(array $program, array $check, array $result): array {
        $spec = $check['process'] ?? ($program['process'] ?? null);
        $problem = $spec === null ? 'process' : process::validate($spec);
        if ($problem !== null) {
            $result['reason'] = $problem;
            return $result;
        }
        $events = $check['events'] ?? [];
        if ($events !== []) {
            $sprob = scenario::validate($program, ['events' => $events, 'duration' => $check['duration']]);
            if ($sprob !== null) {
                $result['reason'] = $sprob;
                return $result;
            }
        }
        $run = process::run($program, $spec, $events, $check['duration']);
        foreach ($check['invariants'] ?? [] as $inv) {
            $op = $inv['op'] ?? 'eq';
            $from = isset($inv['from']) ? intdiv($inv['from'], $run['scanms']) : 0;
            $last = count($run['states']) - 1;
            $to = isset($inv['to']) ? min(intdiv($inv['to'], $run['scanms']), $last) : $last;
            for ($k = $from; $k <= $to; $k++) {
                $actual = $run['states'][$k][$inv['field']] ?? null;
                if ($actual === null || !process::compare_op($actual, $op, $inv['value'])) {
                    $result['detail'] = [
                        't' => $k * $run['scanms'], 'tag' => $inv['field'], 'expected' => $inv['value'], 'actual' => $actual,
                    ];
                    return $result;
                }
            }
        }
        foreach ($check['expect'] ?? [] as $exp) {
            $op = $exp['op'] ?? 'eq';
            $row = $run['states'][intdiv($exp['t'], $run['scanms'])] ?? null;
            $actual = $row[$exp['field']] ?? null;
            if ($actual === null || !process::compare_op($actual, $op, $exp['value'])) {
                $result['detail'] = [
                    't' => $exp['t'], 'tag' => $exp['field'], 'expected' => $exp['value'], 'actual' => $actual,
                ];
                return $result;
            }
        }
        $result['passed'] = true;
        return $result;
    }

    /**
     * Run one check on a valid submitted program.
     *
     * @param array $program the submitted program
     * @param array $check the check
     * @return array ['passed' => bool, 'reason' => string, 'detail' => array|null]
     */
    private static function run_check(array $program, array $check): array {
        $result = ['passed' => false, 'reason' => '', 'detail' => null];
        if ($check['type'] === 'closed_loop') {
            return self::run_closed_loop($program, $check, $result);
        }
        if ($check['type'] === 'wiring') {
            if (!isset($program['wiring'])) {
                $result['reason'] = 'wiring';
                return $result;
            }
            $checked = wiring::check($program['wiring']);
            if ($checked['ok']) {
                $result['passed'] = true;
            } else {
                $first = $checked['issues'][0];
                $result['reason'] = $first['code'] . ' (' . $first['device'] . ')';
            }
            return $result;
        }
        if ($check['type'] === 'panel_binding') {
            $checked = panel::check_bindings($program['panel'] ?? null, $check['require']);
            if ($checked['passed']) {
                $result['passed'] = true;
            } else {
                $m = $checked['missing'];
                $result['reason'] = 'missing ' . $m['kind'] . ' bound to ' . $m['tag'];
            }
            return $result;
        }
        $problem = scenario::validate($program, $check['scenario'] ?? null);
        if ($problem !== null) {
            $result['reason'] = $problem;
            return $result;
        }
        $run = scenario::run($program, $check['scenario']);
        if ($check['type'] === 'timing') {
            return self::run_timing($check, $run, $result);
        }
        foreach ($check['expect'] as $expect) {
            if ($check['type'] === 'counter_value') {
                $expect['tag'] = $expect['counter'] . '.CV';
            }
            $actual = scenario::value_at($run, $expect['t'], $expect['tag']);
            if ($actual !== $expect['value']) {
                $result['detail'] = [
                    't' => $expect['t'], 'tag' => $expect['tag'], 'expected' => $expect['value'], 'actual' => $actual,
                ];
                return $result;
            }
        }
        $result['passed'] = true;
        return $result;
    }
}
