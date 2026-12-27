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
    /** Largest accepted program JSON in bytes (256 KB). */
    public const MAX_BYTES = 262144;

    /** Schema name. */
    public const SCHEMA = 'plclab-v1';

    /** Leaf instructions of the current phase: kind => role. */
    public const LEAVES = [
        'no' => 'contact', 'nc' => 'contact', 'p' => 'contact', 'n' => 'contact',
        'coil' => 'coil', 'ncoil' => 'coil', 'set' => 'coil', 'reset' => 'coil',
        'ton' => 'timer', 'tof' => 'timer', 'tp' => 'timer', 'tonoff' => 'timer', 'blink' => 'timer',
        'ctu' => 'counter', 'ctd' => 'counter', 'cres' => 'counter',
        'eq' => 'compare', 'ne' => 'compare', 'gt' => 'compare', 'ge' => 'compare', 'lt' => 'compare', 'le' => 'compare',
        'add' => 'math', 'sub' => 'math', 'mul' => 'math', 'div' => 'math', 'mod' => 'math',
        'mov' => 'move', 'scale' => 'scale',
    ];

    /** Operand slots of the word instructions by role. The value of such a leaf is the list of its operands. */
    public const WORD_SLOTS = [
        'compare' => ['a', 'b'],
        'math' => ['a', 'b', 'dest'],
        'move' => ['src', 'dest'],
        'scale' => ['src', 'dest', 'inlo', 'inhi', 'outlo', 'outhi'],
    ];

    /** Largest literal operand (it covers the elapsed time of a timer, up to an hour in ms). */
    public const LITERAL_MAX = 3600000;

    /** Largest value of the analogue input words. */
    public const ANALOG_MAX = 4095;

    /** Block types: type => role. */
    public const BLOCK_TYPES = [
        'TON' => 'timer', 'TOF' => 'timer', 'TP' => 'timer', 'TONOFF' => 'timer', 'BLINK' => 'timer',
        'CTU' => 'counter', 'CTD' => 'counter', 'CTUD' => 'counter',
    ];

    /** The block types an instruction of a function block may use. */
    public const BLOCK_OF = [
        'ton' => ['TON'], 'tof' => ['TOF'], 'tp' => ['TP'], 'tonoff' => ['TONOFF'], 'blink' => ['BLINK'],
        'ctu' => ['CTU', 'CTUD'], 'ctd' => ['CTD', 'CTUD'], 'cres' => ['CTU', 'CTD', 'CTUD'],
    ];

    /** Largest number of function blocks. */
    public const MAX_BLOCKS = 32;

    /** Largest time preset in milliseconds. */
    public const MAX_TIME_MS = 3600000;

    /** Largest counter value. */
    public const MAX_COUNT = 32767;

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
            $addr = $tag['addr'] ?? null;
            $type = $tag['type'] ?? null;
            $pattern = $type === 'BOOL' ? '/^[IQM]\d+\.[0-7]$/' : ($type === 'INT' ? '/^(?:IW|QW|MW)\d+$/' : null);
            if ($pattern === null || !is_string($addr) || !preg_match($pattern, $addr)) {
                return 'tag ' . $name;
            }
            if (isset($addresses[$addr])) {
                return 'duplicate address ' . $addr;
            }
            $addresses[$addr] = true;
            $names[$name] = $addr;
        }
        $blocks = self::validate_blocks($program['blocks'] ?? null, array_key_exists('blocks', $program), $names);
        if (is_string($blocks)) {
            return $blocks;
        }
        $constraints = self::validate_constraints($program['constraints'] ?? null, array_key_exists('constraints', $program));
        if ($constraints !== null) {
            return $constraints;
        }
        $processproblem = process::validate($program['process'] ?? null);
        if ($processproblem !== null) {
            return $processproblem;
        }
        $wiringproblem = wiring::validate($program['wiring'] ?? null);
        if ($wiringproblem !== null) {
            return $wiringproblem;
        }
        $panelproblem = panel::validate($program['panel'] ?? null, $names, $blocks);
        if ($panelproblem !== null) {
            return $panelproblem;
        }
        $used = [];
        foreach (array_values($program['rungs']) as $i => $rung) {
            $problem = self::validate_node(is_array($rung) ? ($rung['logic'] ?? null) : null, $names, $blocks, $used, 0);
            if ($problem !== null) {
                return 'rung ' . ($i + 1) . ': ' . $problem;
            }
        }
        return null;
    }

    /**
     * Validate the optional list of function blocks.
     *
     * @param mixed $list program blocks
     * @param bool $present whether the key exists
     * @param array $names tag names (a block may not reuse one)
     * @return array|string the blocks by name, or a short description of the problem
     */
    private static function validate_blocks($list, bool $present, array $names) {
        $blocks = [];
        if (!$present) {
            return $blocks;
        }
        if (!is_array($list) || !array_is_list($list) || count($list) > self::MAX_BLOCKS) {
            return 'blocks';
        }
        foreach ($list as $block) {
            $name = is_array($block) ? ($block['name'] ?? null) : null;
            if (!is_string($name) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
                return 'block name';
            }
            if (isset($names[$name]) || isset($blocks[$name])) {
                return 'duplicate tag ' . $name;
            }
            $type = $block['type'] ?? null;
            if (!is_string($type) || !array_key_exists($type, self::BLOCK_TYPES)) {
                return 'block ' . $name;
            }
            $timer = self::BLOCK_TYPES[$type] === 'timer';
            $limit = $timer ? self::MAX_TIME_MS : self::MAX_COUNT;
            $minimum = $type === 'BLINK' ? 1 : 0;
            $pt = $block['pt'] ?? null;
            if (!is_int($pt) || $pt < $minimum || $pt > $limit) {
                return 'block preset ' . $name;
            }
            if ($type === 'TONOFF' || $type === 'BLINK') {
                $pt2 = $block['pt2'] ?? null;
                if (!is_int($pt2) || $pt2 < $minimum || $pt2 > self::MAX_TIME_MS) {
                    return 'block preset ' . $name;
                }
            }
            $blocks[$name] = $block;
        }
        return $blocks;
    }

    /**
     * Validate the optional constraints of a program.
     *
     * @param mixed $constraints program constraints
     * @param bool $present whether the key exists
     * @return string|null
     */
    private static function validate_constraints($constraints, bool $present): ?string {
        if (!$present) {
            return null;
        }
        if (!is_array($constraints) || ($constraints !== [] && array_is_list($constraints))) {
            return 'constraints';
        }
        if (array_key_exists('allowed', $constraints)) {
            $allowed = $constraints['allowed'];
            if (!is_array($allowed) || !array_is_list($allowed)) {
                return 'constraints allowed';
            }
            foreach ($allowed as $kind) {
                if (!is_string($kind) || !array_key_exists($kind, self::LEAVES)) {
                    return 'constraints allowed';
                }
            }
        }
        if (array_key_exists('maxRungs', $constraints) && !(is_int($constraints['maxRungs']) && $constraints['maxRungs'] >= 0)) {
            return 'constraints maxRungs';
        }
        if (array_key_exists('locked', $constraints)) {
            $locked = $constraints['locked'];
            if (!is_array($locked) || !array_is_list($locked)) {
                return 'constraints locked';
            }
            foreach ($locked as $index) {
                if (!is_int($index) || $index < 0) {
                    return 'constraints locked';
                }
            }
        }
        return null;
    }

    /**
     * Validate one node of a rung.
     *
     * @param mixed $node series, parallel or leaf
     * @param array $names known tag names with their addresses (name => address)
     * @param array $blocks the function blocks by name
     * @param array $used function block instructions seen so far (changed in place)
     * @param int $depth nesting depth
     * @return string|null
     */
    private static function validate_node($node, array $names, array $blocks, array &$used, int $depth): ?string {
        if (!is_array($node) || $depth > 8 || count($node) !== 1) {
            return 'node';
        }
        $key = (string) array_key_first($node);
        $value = $node[$key];
        if ($key === 'series' || $key === 'parallel') {
            if (!is_array($value) || (count($value) === 0 && !($depth === 0 && $key === 'series'))) {
                return $key;
            }
            foreach ($value as $child) {
                $problem = self::validate_node($child, $names, $blocks, $used, $depth + 1);
                if ($problem !== null) {
                    return $problem;
                }
            }
            return null;
        }
        if (!array_key_exists($key, self::LEAVES)) {
            return 'unknown instruction ' . $key;
        }
        $role = self::LEAVES[$key];
        if (isset(self::WORD_SLOTS[$role])) {
            return self::validate_words($key, $value, $names, $blocks);
        }
        if (!is_string($value)) {
            return 'unknown tag ';
        }
        if ($role === 'timer' || $role === 'counter') {
            if (!isset($blocks[$value])) {
                return 'unknown block ' . $value;
            }
            if (!in_array($blocks[$value]['type'], self::BLOCK_OF[$key], true)) {
                return 'wrong block ' . $value;
            }
            if (isset($used[$key . ':' . $value]) || ($role === 'timer' && isset($used['timer:' . $value]))) {
                return 'block used twice ' . $value;
            }
            $used[$key . ':' . $value] = true;
            if ($role === 'timer') {
                $used['timer:' . $value] = true;
            }
            return null;
        }
        if (!isset($names[$value]) && !($role === 'contact' && isset($blocks[$value]))) {
            return 'unknown tag ' . $value;
        }
        if (isset($names[$value]) && self::is_word_addr($names[$value])) {
            return 'not a bit tag ' . $value;
        }
        if ($role === 'coil' && $names[$value][0] === 'I') {
            return 'cannot write input ' . $value;
        }
        return null;
    }

    /**
     * Whether an address is a word address (IW, QW, MW).
     *
     * @param string $addr address
     * @return bool
     */
    public static function is_word_addr(string $addr): bool {
        return $addr[1] === 'W';
    }

    /**
     * Validate the operands of a word instruction: a literal, an INT tag, or NAME.ET / NAME.CV of a block. The
     * destination must be an INT tag that is not an input word.
     *
     * @param string $key instruction
     * @param mixed $operands the operand list
     * @param array $names tag names with their addresses
     * @param array $blocks the function blocks by name
     * @return string|null
     */
    private static function validate_words(string $key, $operands, array $names, array $blocks): ?string {
        $slots = self::WORD_SLOTS[self::LEAVES[$key]];
        if (!is_array($operands) || !array_is_list($operands) || count($operands) !== count($slots)) {
            return 'operands ' . $key;
        }
        foreach ($slots as $i => $slot) {
            $op = $operands[$i];
            $dest = $slot === 'dest';
            if (is_int($op) && !$dest && abs($op) <= self::LITERAL_MAX) {
                continue;
            }
            if (!is_string($op)) {
                return 'operand ' . $slot;
            }
            $addr = $names[$op] ?? null;
            if ($addr !== null && self::is_word_addr($addr) && !($dest && $addr[0] === 'I')) {
                continue;
            }
            if (!$dest && preg_match('/^(.+)\.(ET|CV)$/', $op, $field) && isset($blocks[$field[1]])) {
                $role = self::BLOCK_TYPES[$blocks[$field[1]]['type']];
                if ($role === ($field[2] === 'ET' ? 'timer' : 'counter')) {
                    continue;
                }
            }
            return ($dest && $addr !== null ? 'cannot write ' : 'unknown operand ') . $op;
        }
        return null;
    }
}
