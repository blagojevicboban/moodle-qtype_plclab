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
 * The plclab-v1 program model on the server: validation. The twin of amd/src/engine/program.js in filter_plclab.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab\local;

/**
 * A plclab-v1 program: tags and rungs.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class program {
    /** Largest accepted program JSON in bytes. */
    public const MAX_BYTES = 65536;

    /** Schema name. */
    public const SCHEMA = 'plclab-v1';

    /** Leaf instructions of the current phase: kind => role. */
    public const LEAVES = ['no' => 'contact', 'nc' => 'contact', 'coil' => 'coil', 'set' => 'coil', 'reset' => 'coil'];

    /**
     * Validate a decoded program.
     *
     * @param mixed $program decoded JSON
     * @return string|null null when valid, otherwise a short English description of the first problem
     */
    public static function validate($program): ?string {
        if (!is_array($program) || ($program['schema'] ?? null) !== self::SCHEMA) {
            return 'schema';
        }
        if (!isset($program['tags'], $program['rungs']) || !is_array($program['tags']) || !is_array($program['rungs'])) {
            return 'structure';
        }
        $names = [];
        $addresses = [];
        foreach ($program['tags'] as $tag) {
            $name = is_array($tag) ? ($tag['name'] ?? null) : null;
            if (!is_string($name) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
                return 'tag name';
            }
            if (isset($names[$name])) {
                return 'duplicate tag ' . $name;
            }
            $names[$name] = true;
            $addr = $tag['addr'] ?? null;
            if (($tag['type'] ?? null) !== 'BOOL' || !is_string($addr) || !preg_match('/^[IQM]\d+\.[0-7]$/', $addr)) {
                return 'tag ' . $name;
            }
            if (isset($addresses[$addr])) {
                return 'duplicate address ' . $addr;
            }
            $addresses[$addr] = true;
        }
        foreach (array_values($program['rungs']) as $i => $rung) {
            $problem = self::validate_node(is_array($rung) ? ($rung['logic'] ?? null) : null, $names, 0);
            if ($problem !== null) {
                return 'rung ' . ($i + 1) . ': ' . $problem;
            }
        }
        return null;
    }

    /**
     * Validate one node of a rung.
     *
     * @param mixed $node series, parallel or leaf
     * @param array $names known tag names (as keys)
     * @param int $depth nesting depth
     * @return string|null
     */
    private static function validate_node($node, array $names, int $depth): ?string {
        if (!is_array($node) || $depth > 8 || count($node) !== 1) {
            return 'node';
        }
        $key = (string) array_key_first($node);
        $value = $node[$key];
        if ($key === 'series' || $key === 'parallel') {
            if (!is_array($value) || count($value) === 0) {
                return $key;
            }
            foreach ($value as $child) {
                $problem = self::validate_node($child, $names, $depth + 1);
                if ($problem !== null) {
                    return $problem;
                }
            }
            return null;
        }
        if (!array_key_exists($key, self::LEAVES)) {
            return 'unknown instruction ' . $key;
        }
        return is_string($value) && isset($names[$value]) ? null : 'unknown tag ' . (is_string($value) ? $value : '');
    }
}
