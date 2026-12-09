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
 * The PLCLab scan engine on the server: the twin of amd/src/engine/scan.js in filter_plclab. Both follow
 * docs/SEMANTICS.md of filter_plclab and both run the golden cases in tests/fixtures/cases.json.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab\local;

/**
 * Compiles a valid program and runs scan cycles over it. State is a plain array that is changed in place.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class engine {
    /** Default scan time in milliseconds of virtual time. */
    public const DEFAULT_SCAN_MS = 10;

    /**
     * Compile a valid program.
     *
     * @param array $program a program that passed program::validate()
     * @return array compiled program: tags, index (name => position), blocks, rungs, nodes, edges, scanms
     */
    public static function compile(array $program): array {
        $index = [];
        foreach (array_values($program['tags']) as $i => $tag) {
            $index[$tag['name']] = $i;
        }
        $blocks = array_values($program['blocks'] ?? []);
        $bindex = [];
        foreach ($blocks as $i => $block) {
            $bindex[$block['name']] = $i;
        }
        $nodes = 0;
        $edges = 0;
        $build = function (array $node) use (&$build, &$nodes, &$edges, $index, $bindex): array {
            $key = (string) array_key_first($node);
            $id = $nodes++;
            if ($key === 'series' || $key === 'parallel') {
                return ['id' => $id, 'kind' => $key, 'children' => array_map($build, array_values($node[$key]))];
            }
            $name = $node[$key];
            $leaf = [
                'id' => $id, 'kind' => $key, 'tag' => $index[$name] ?? -1, 'block' => $bindex[$name] ?? -1, 'edge' => -1,
            ];
            if ($key === 'p' || $key === 'n') {
                $leaf['edge'] = $edges++;
            }
            return $leaf;
        };
        $rungs = [];
        foreach ($program['rungs'] as $rung) {
            $rungs[] = $build($rung['logic']);
        }
        $scanms = $program['meta']['scanMs'] ?? null;
        if (!is_int($scanms) || $scanms <= 0) {
            $scanms = self::DEFAULT_SCAN_MS;
        }
        return [
            'tags' => array_values($program['tags']),
            'index' => $index,
            'blocks' => $blocks,
            'rungs' => $rungs,
            'nodes' => $nodes,
            'edges' => $edges,
            'scanms' => $scanms,
        ];
    }

    /**
     * A fresh run: every tag 0, time 0, no scan done yet.
     *
     * @param array $compiled result of compile()
     * @return array state
     */
    public static function create_state(array $compiled): array {
        return [
            'values' => array_fill(0, count($compiled['tags']), 0),
            'memory' => array_fill(0, $compiled['edges'], 0),
            'blocks' => array_map([self::class, 'fresh_block'], $compiled['blocks']),
            'rungpower' => array_fill(0, count($compiled['rungs']), 0),
            'scans' => 0,
            'time' => 0,
            'defs' => $compiled['blocks'],
            'dt' => $compiled['scanms'],
        ];
    }

    /**
     * The memory of a function block at the start of a run.
     *
     * @param array $def block definition
     * @return array
     */
    private static function fresh_block(array $def): array {
        $down = $def['type'] === 'CTD';
        return [
            'et' => $def['type'] === 'TOF' ? $def['pt'] : 0,
            'q' => $down && $def['pt'] <= 0 ? 1 : 0,
            'prev' => 0, 'run' => 0, 'cv' => $down ? $def['pt'] : 0, 'pu' => 0, 'pd' => 0,
        ];
    }

    /**
     * Step a timer block by one scan.
     *
     * @param array $def block definition
     * @param array $st block memory (changed in place)
     * @param int $power incoming power, 0 or 1
     * @param int $dt scan time in ms
     * @return int the output Q
     */
    private static function step_timer(array $def, array &$st, int $power, int $dt): int {
        $pt = $def['pt'];
        switch ($def['type']) {
            case 'TON':
                $st['et'] = $power ? ($st['prev'] ? min($st['et'] + $dt, $pt) : 0) : 0;
                $st['q'] = $power && $st['et'] >= $pt ? 1 : 0;
                break;
            case 'TOF':
                $st['et'] = $power ? 0 : ($st['prev'] ? 0 : min($st['et'] + $dt, $pt));
                $st['q'] = $power || $st['et'] < $pt ? 1 : 0;
                break;
            case 'TP':
                if ($st['run']) {
                    $st['et'] = min($st['et'] + $dt, $pt);
                    $st['run'] = $st['et'] >= $pt ? 0 : 1;
                } else if ($power && !$st['prev'] && $pt > 0) {
                    $st['run'] = 1;
                    $st['et'] = 0;
                } else if (!$power) {
                    $st['et'] = 0;
                }
                $st['q'] = $st['run'];
                break;
            case 'TONOFF':
                if ($power) {
                    $st['et'] = $st['prev'] ? min($st['et'] + $dt, $pt) : 0;
                    $st['q'] = $st['et'] >= $pt ? 1 : $st['q'];
                } else {
                    $st['et'] = $st['prev'] ? 0 : min($st['et'] + $dt, $def['pt2']);
                    $st['q'] = $st['et'] >= $def['pt2'] ? 0 : $st['q'];
                }
                break;
            default:
                // BLINK: on for pt, off for pt2, while the input is 1; it starts with the on phase.
                if (!$power) {
                    $st['q'] = 0;
                    $st['et'] = 0;
                } else if (!$st['prev']) {
                    $st['q'] = 1;
                    $st['et'] = 0;
                } else {
                    $st['et'] += $dt;
                    if ($st['et'] >= ($st['q'] ? $pt : $def['pt2'])) {
                        $st['q'] = $st['q'] ? 0 : 1;
                        $st['et'] = 0;
                    }
                }
        }
        $st['prev'] = $power;
        return $st['q'];
    }

    /**
     * Evaluate a counter instruction: ctu counts up and ctd counts down on a rising edge of the power, cres resets.
     *
     * @param array $node compiled leaf
     * @param int $power incoming power
     * @param array $state run state
     * @return int the done bit of the count direction, or the incoming power for cres
     */
    private static function step_counter(array $node, int $power, array &$state): int {
        $def = $state['defs'][$node['block']];
        $st = &$state['blocks'][$node['block']];
        $out = $power;
        if ($node['kind'] === 'ctu') {
            if ($power && !$st['pu']) {
                $st['cv'] = min($st['cv'] + 1, program::MAX_COUNT);
            }
            $st['pu'] = $power;
            $out = $st['cv'] >= $def['pt'] ? 1 : 0;
        } else if ($node['kind'] === 'ctd') {
            if ($power && !$st['pd']) {
                $st['cv'] = max($st['cv'] - 1, 0);
            }
            $st['pd'] = $power;
            $out = $st['cv'] <= 0 ? 1 : 0;
        } else if ($power) {
            $st['cv'] = $def['type'] === 'CTD' ? $def['pt'] : 0;
        }
        if ($def['type'] === 'CTD') {
            $st['q'] = $st['cv'] <= 0 ? 1 : 0;
        } else {
            $st['q'] = $st['cv'] >= $def['pt'] ? 1 : 0;
        }
        return $out;
    }

    /**
     * The value a contact reads: a tag, or the output of a block.
     *
     * @param array $node compiled leaf
     * @param array $state run state
     * @return int
     */
    private static function read_value(array $node, array $state): int {
        return $node['tag'] >= 0 ? $state['values'][$node['tag']] : $state['blocks'][$node['block']]['q'];
    }

    /**
     * Run one scan. The inputs are written into the input image first.
     *
     * @param array $compiled result of compile()
     * @param array $state run state (changed in place)
     * @param array $inputs values of the input tags by name
     */
    public static function scan(array $compiled, array &$state, array $inputs): void {
        foreach ($inputs as $name => $value) {
            $i = $compiled['index'][$name] ?? null;
            if ($i !== null && $compiled['tags'][$i]['addr'][0] === 'I') {
                $state['values'][$i] = $value ? 1 : 0;
            }
        }
        if ($state['scans'] === 0) {
            foreach ($compiled['rungs'] as $rung) {
                self::prime($rung, $state);
            }
        }
        foreach ($compiled['rungs'] as $r => $rung) {
            $state['rungpower'][$r] = self::evaluate($rung, 1, $state);
        }
        $state['scans']++;
        $state['time'] += $compiled['scanms'];
    }

    /**
     * Set the memory of every edge contact below a node to the current value of its tag.
     *
     * @param array $node compiled node
     * @param array $state run state
     */
    private static function prime(array $node, array &$state): void {
        if (isset($node['children'])) {
            foreach ($node['children'] as $child) {
                self::prime($child, $state);
            }
        } else if ($node['edge'] >= 0) {
            $state['memory'][$node['edge']] = self::read_value($node, $state);
        }
    }

    /**
     * Evaluate one node.
     *
     * @param array $node compiled node
     * @param int $power incoming power, 0 or 1
     * @param array $state run state
     * @return int outgoing power
     */
    private static function evaluate(array $node, int $power, array &$state): int {
        if ($node['kind'] === 'series') {
            $out = $power;
            foreach ($node['children'] as $child) {
                $out = self::evaluate($child, $out, $state);
            }
            return $out;
        }
        if ($node['kind'] === 'parallel') {
            $out = 0;
            foreach ($node['children'] as $child) {
                $out |= self::evaluate($child, $power, $state);
            }
            return $out;
        }
        $role = program::LEAVES[$node['kind']];
        if ($role === 'timer') {
            return self::step_timer(
                $state['defs'][$node['block']],
                $state['blocks'][$node['block']],
                $power,
                $state['dt']
            );
        }
        if ($role === 'counter') {
            return self::step_counter($node, $power, $state);
        }
        $tag = $node['tag'];
        $value = self::read_value($node, $state);
        switch ($node['kind']) {
            case 'no':
                return $power & $value;
            case 'nc':
                return $power & ($value ^ 1);
            case 'p':
            case 'n':
                $before = $state['memory'][$node['edge']];
                $state['memory'][$node['edge']] = $value;
                $edge = $node['kind'] === 'p' ? ($value & ($before ^ 1)) : (($value ^ 1) & $before);
                return $power & $edge;
            case 'coil':
                $state['values'][$tag] = $power;
                return $power;
            case 'ncoil':
                $state['values'][$tag] = $power ^ 1;
                return $power;
            case 'set':
                if ($power) {
                    $state['values'][$tag] = 1;
                }
                return $power;
            default:
                if ($power) {
                    $state['values'][$tag] = 0;
                }
                return $power;
        }
    }

    /**
     * The values of all tags as name => value.
     *
     * @param array $compiled result of compile()
     * @param array $state run state
     * @return array
     */
    public static function snapshot(array $compiled, array $state): array {
        $out = [];
        foreach ($compiled['tags'] as $i => $tag) {
            $out[$tag['name']] = $state['values'][$i];
        }
        foreach ($compiled['blocks'] as $i => $block) {
            $st = $state['blocks'][$i];
            $out[$block['name']] = $st['q'];
            if (program::BLOCK_TYPES[$block['type']] === 'timer') {
                $out[$block['name'] . '.ET'] = $st['et'];
            } else {
                $out[$block['name'] . '.CV'] = $st['cv'];
            }
        }
        return $out;
    }
}
