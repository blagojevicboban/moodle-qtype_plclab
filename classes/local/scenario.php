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
 * Scenarios on the server: validation and running a time script of input changes over a program. The twin of
 * amd/src/engine/scenario.js in filter_plclab.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab\local;

/**
 * A scenario is ['events' => [['t' => int, 'set' => [tag => 0|1 or 0..4095 for a word]]], 'duration' => int].
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scenario {
    /** Largest number of scans in one run. */
    public const MAX_SCANS = 20000;

    /**
     * Validate a scenario for a program.
     *
     * @param array $program a valid program
     * @param mixed $scenario the decoded scenario
     * @return string|null null when valid, otherwise a short English description
     */
    public static function validate(array $program, $scenario): ?string {
        if (!is_array($scenario) || !isset($scenario['events']) || !is_array($scenario['events'])) {
            return 'scenario';
        }
        $inputs = [];
        foreach ($program['tags'] as $tag) {
            if ($tag['addr'][0] === 'I') {
                $inputs[$tag['name']] = program::is_word_addr($tag['addr']) ? 'word' : 'bit';
            }
        }
        foreach (array_values($scenario['events']) as $i => $event) {
            if (
                !is_array($event) || !isset($event['t']) || !is_int($event['t']) || $event['t'] < 0 ||
                    !isset($event['set']) || !is_array($event['set'])
            ) {
                return 'scenario event ' . ($i + 1);
            }
            foreach ($event['set'] as $name => $value) {
                if (!isset($inputs[$name])) {
                    return 'scenario tag ' . $name;
                }
                $fits = $inputs[$name] === 'word' ?
                    is_int($value) && $value >= 0 && $value <= program::ANALOG_MAX : ($value === 0 || $value === 1);
                if (!$fits) {
                    return 'scenario value ' . $name;
                }
            }
        }
        $scanms = engine::compile($program)['scanms'];
        $duration = $scenario['duration'] ?? null;
        if (!is_int($duration) || $duration < 0 || intdiv($duration, $scanms) + 1 > self::MAX_SCANS) {
            return 'scenario duration';
        }
        return null;
    }

    /**
     * Run a program over a scenario.
     *
     * @param array $program a valid program
     * @param array $scenario a valid scenario
     * @return array ['scanms' => int, 'states' => array of name => value after each scan]
     */
    public static function run(array $program, array $scenario): array {
        $compiled = engine::compile($program);
        $state = engine::create_state($compiled);
        $events = [];
        foreach (array_values($scenario['events']) as $order => $event) {
            $events[] = ['t' => $event['t'], 'order' => $order, 'set' => $event['set']];
        }
        usort($events, fn($a, $b) => [$a['t'], $a['order']] <=> [$b['t'], $b['order']]);
        $scans = intdiv($scenario['duration'], $compiled['scanms']) + 1;
        $states = [];
        $next = 0;
        for ($k = 0; $k < $scans; $k++) {
            $time = $k * $compiled['scanms'];
            $inputs = [];
            while ($next < count($events) && $events[$next]['t'] <= $time) {
                foreach ($events[$next]['set'] as $name => $value) {
                    $inputs[$name] = $value;
                }
                $next++;
            }
            engine::scan($compiled, $state, $inputs);
            $states[] = engine::snapshot($compiled, $state);
        }
        return ['scanms' => $compiled['scanms'], 'states' => $states];
    }

    /**
     * The value of a tag after the scan that starts at time t (rounded down to a multiple of the scan time).
     *
     * @param array $result result of run()
     * @param int $t time in ms
     * @param string $tag tag name
     * @return int|null null when t is past the end of the run or the tag does not exist
     */
    public static function value_at(array $result, int $t, string $tag): ?int {
        $state = $result['states'][intdiv($t, $result['scanms'])] ?? null;
        return $state[$tag] ?? null;
    }
}
