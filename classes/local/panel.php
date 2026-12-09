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
 * HMI operator panel validator and binding checker on the server (phase F).
 *
 * The exact PHP twin of amd/src/engine/panel.js in filter_plclab.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab\local;

/**
 * Validates program.panel and evaluates panel_binding check requirements.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class panel {
    /** Supported HMI element kinds. */
    public const KINDS = ['button', 'lamp', 'numeric', 'gauge', 'bar'];

    /** Supported button modes. */
    public const BUTTON_MODES = ['push', 'toggle'];

    /** Supported pilot lamp colors. */
    public const LAMP_COLORS = ['green', 'red', 'yellow', 'blue'];

    /** Maximum number of elements in one HMI panel. */
    public const MAX_ELEMENTS = 24;

    /**
     * Whether a tag reference is a valid block numeric field (NAME.ET or NAME.CV).
     *
     * @param string $ref tag reference
     * @param array $blocks block name => block def
     * @return bool
     */
    private static function is_block_field(string $ref, array $blocks): bool {
        if (!preg_match('/^(.+)\.(ET|CV)$/', $ref, $m) || !isset($blocks[$m[1]])) {
            return false;
        }
        $istimer = program::BLOCK_TYPES[$blocks[$m[1]]['type']] === 'timer';
        return $istimer ? $m[2] === 'ET' : $m[2] === 'CV';
    }

    /**
     * Whether a tag reference is compatible with an HMI element kind.
     *
     * @param string $kind element kind
     * @param string $tag tag or block reference
     * @param array $names tag name => address
     * @param array $blocks block name => block def
     * @return bool
     */
    public static function tag_fits_kind(string $kind, string $tag, array $names, array $blocks): bool {
        $addr = $names[$tag] ?? null;
        if ($kind === 'button') {
            return $addr !== null && $addr[0] === 'I' && !program::is_word_addr($addr);
        }
        if ($kind === 'lamp') {
            return ($addr !== null && !program::is_word_addr($addr)) || isset($blocks[$tag]);
        }
        if ($kind === 'numeric') {
            return $addr !== null || self::is_block_field($tag, $blocks);
        }
        return ($addr !== null && program::is_word_addr($addr)) || self::is_block_field($tag, $blocks);
    }

    /**
     * Validate an optional program.panel object.
     *
     * @param mixed $panel decoded JSON
     * @param array $names tag name => address
     * @param array $blocks block name => block def
     * @return string|null null when valid, otherwise a short English problem description
     */
    public static function validate($panel, array $names, array $blocks): ?string {
        if ($panel === null) {
            return null;
        }
        if (!is_array($panel)) {
            return 'panel';
        }
        if (array_key_exists('title', $panel) && (!is_string($panel['title']) || strlen($panel['title']) > 60)) {
            return 'panel title';
        }
        $elements = $panel['elements'] ?? null;
        if (
            !is_array($elements) || ($elements !== [] && !array_is_list($elements)) ||
                count($elements) > self::MAX_ELEMENTS
        ) {
            return 'panel elements';
        }
        $seen = [];
        foreach ($elements as $el) {
            $problem = self::validate_element($el, $seen, $names, $blocks);
            if ($problem !== null) {
                return $problem;
            }
        }
        return null;
    }

    /**
     * Validate one HMI element.
     *
     * @param mixed $el element
     * @param array $seen seen element ids
     * @param array $names tag name => address
     * @param array $blocks block name => block def
     * @return string|null
     */
    private static function validate_element($el, array &$seen, array $names, array $blocks): ?string {
        $id = is_array($el) ? ($el['id'] ?? null) : null;
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_]+$/', $id) || isset($seen[$id])) {
            return 'panel element id';
        }
        $seen[$id] = true;
        $kind = $el['kind'] ?? null;
        if (!in_array($kind, self::KINDS, true)) {
            return 'panel element kind ' . $id;
        }
        if (!is_string($el['label'] ?? null) || strlen($el['label']) > 40) {
            return 'panel element label ' . $id;
        }
        if (!is_string($el['tag'] ?? null) || !self::tag_fits_kind($kind, $el['tag'], $names, $blocks)) {
            return 'panel element tag ' . $id;
        }
        if ($kind === 'button' && array_key_exists('mode', $el) && !in_array($el['mode'], self::BUTTON_MODES, true)) {
            return 'panel element mode ' . $id;
        }
        if ($kind === 'lamp' && array_key_exists('color', $el) && !in_array($el['color'], self::LAMP_COLORS, true)) {
            return 'panel element color ' . $id;
        }
        if ($kind === 'gauge' || $kind === 'bar') {
            $min = array_key_exists('min', $el) ? $el['min'] : 0;
            $max = array_key_exists('max', $el) ? $el['max'] : 100;
            if (!is_int($min) || !is_int($max) || $min >= $max) {
                return 'panel element range ' . $id;
            }
        }
        if (array_key_exists('unit', $el) && (!is_string($el['unit']) || strlen($el['unit']) > 16)) {
            return 'panel element unit ' . $id;
        }
        return null;
    }

    /**
     * Check whether a panel satisfies a list of panel_binding requirements.
     *
     * @param array|null $panel program.panel
     * @param array $require list of ['kind' => string, 'tag' => string, 'mode' => ?, 'color' => ?]
     * @return array ['passed' => bool, 'missing' => array|null]
     */
    public static function check_bindings(?array $panel, array $require): array {
        $elements = is_array($panel['elements'] ?? null) ? $panel['elements'] : [];
        foreach ($require as $req) {
            $found = false;
            foreach ($elements as $el) {
                if (($el['kind'] ?? null) !== $req['kind'] || ($el['tag'] ?? null) !== $req['tag']) {
                    continue;
                }
                if (isset($req['mode']) && ($el['mode'] ?? 'push') !== $req['mode']) {
                    continue;
                }
                if (isset($req['color']) && ($el['color'] ?? 'green') !== $req['color']) {
                    continue;
                }
                $found = true;
                break;
            }
            if (!$found) {
                return ['passed' => false, 'missing' => $req];
            }
        }
        return ['passed' => true, 'missing' => null];
    }
}
