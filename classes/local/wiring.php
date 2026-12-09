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
 * Hardware wiring model and diagnostic rule checker on the server (phase E).
 *
 * The exact PHP twin of amd/src/engine/wiring.js in filter_plclab.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab\local;

/**
 * Validates and checks PLC hardware wiring diagrams.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wiring {
    /** Supported PLC supply types. */
    public const SUPPLIES = ['24VDC', '230VAC'];

    /** Supported PLC digital input types. */
    public const INPUT_TYPES = ['PNP', 'NPN'];

    /** Supported PLC digital output types. */
    public const OUTPUT_TYPES = ['RELAY', 'TRANSISTOR'];

    /** Supported PLC analogue input modes. */
    public const ANALOG_MODES = ['0-10V', '4-20mA'];

    /** Supported PLC terminal roles. */
    public const PLC_ROLES = ['pwr_pos', 'pwr_neg', 'pwr_l', 'pwr_n', 'in_com', 'di', 'out_com', 'do', 'ai_pos', 'ai_neg'];

    /** Supported field device kinds. */
    public const DEVICE_KINDS = [
        'psu_24vdc', 'psu_230vac', 'btn_no', 'btn_nc', 'sensor_pnp', 'sensor_npn',
        'load_dc', 'load_ac', 'analog_0_10v', 'analog_4_20ma',
    ];

    /** Maximum number of wires. */
    public const MAX_WIRES = 64;

    /**
     * Validate an optional program.wiring specification.
     *
     * @param mixed $wiring decoded JSON
     * @return string|null null when valid, otherwise a short English problem description
     */
    public static function validate($wiring): ?string {
        if ($wiring === null) {
            return null;
        }
        if (!is_array($wiring)) {
            return 'wiring';
        }
        $plcproblem = self::validate_plc($wiring['plc'] ?? null);
        if ($plcproblem !== null) {
            return $plcproblem;
        }
        $devproblem = self::validate_devices($wiring['devices'] ?? null);
        if ($devproblem !== null) {
            return $devproblem;
        }
        $wires = $wiring['wires'] ?? null;
        if (!is_array($wires) || ($wires !== [] && !array_is_list($wires)) || count($wires) > self::MAX_WIRES) {
            return 'wiring wires';
        }
        $endpoints = self::collect_endpoints($wiring);
        foreach ($wires as $wire) {
            if (
                !is_array($wire) || !is_string($wire['from'] ?? null) || !is_string($wire['to'] ?? null) ||
                    $wire['from'] === $wire['to'] || !isset($endpoints[$wire['from']]) || !isset($endpoints[$wire['to']])
            ) {
                return 'wiring wire';
            }
        }
        return null;
    }

    /**
     * Validate the PLC terminal block.
     *
     * @param mixed $plc wiring.plc
     * @return string|null
     */
    private static function validate_plc($plc): ?string {
        if (
            !is_array($plc) || !in_array($plc['supply'] ?? null, self::SUPPLIES, true) ||
                !in_array($plc['inputType'] ?? null, self::INPUT_TYPES, true) ||
                !in_array($plc['outputType'] ?? null, self::OUTPUT_TYPES, true)
        ) {
            return 'wiring plc';
        }
        if (array_key_exists('analogMode', $plc) && !in_array($plc['analogMode'], self::ANALOG_MODES, true)) {
            return 'wiring analogMode';
        }
        $terms = $plc['terminals'] ?? null;
        if (!is_array($terms) || $terms === [] || !array_is_list($terms)) {
            return 'wiring plc terminals';
        }
        $seen = [];
        foreach ($terms as $t) {
            $id = is_array($t) ? ($t['id'] ?? null) : null;
            if (!is_string($id) || $id === '' || isset($seen[$id]) || !in_array($t['role'] ?? null, self::PLC_ROLES, true)) {
                return 'wiring plc terminal';
            }
            $seen[$id] = true;
        }
        return null;
    }

    /**
     * Validate the field devices.
     *
     * @param mixed $devices wiring.devices
     * @return string|null
     */
    private static function validate_devices($devices): ?string {
        if (!is_array($devices) || $devices === [] || !array_is_list($devices)) {
            return 'wiring devices';
        }
        $ids = ['PLC' => true];
        foreach ($devices as $dev) {
            $id = is_array($dev) ? ($dev['id'] ?? null) : null;
            $terms = is_array($dev) ? ($dev['terminals'] ?? null) : null;
            if (
                !is_string($id) || !preg_match('/^[A-Za-z0-9_]+$/', $id) || isset($ids[$id]) ||
                    !in_array($dev['kind'] ?? null, self::DEVICE_KINDS, true) ||
                    !is_array($terms) || $terms === [] || !array_is_list($terms)
            ) {
                return 'wiring device';
            }
            $ids[$id] = true;
            $tids = [];
            foreach ($terms as $t) {
                $tid = is_array($t) ? ($t['id'] ?? null) : null;
                if (!is_string($tid) || $tid === '' || isset($tids[$tid])) {
                    return 'wiring device terminal';
                }
                $tids[$tid] = true;
            }
        }
        return null;
    }

    /**
     * Collect all endpoint keys ("PLC.TERM" and "DEV.TERM").
     *
     * @param array $wiring valid wiring spec
     * @return array endpoint => true
     */
    private static function collect_endpoints(array $wiring): array {
        $endpoints = [];
        foreach ($wiring['plc']['terminals'] as $t) {
            $endpoints['PLC.' . $t['id']] = true;
        }
        foreach ($wiring['devices'] as $dev) {
            foreach ($dev['terminals'] as $t) {
                $endpoints[$dev['id'] . '.' . $t['id']] = true;
            }
        }
        return $endpoints;
    }

    /**
     * Build nets (connected components) and rail flags.
     *
     * @param array $wiring valid wiring spec
     * @return array ['netOf' => array, 'rails' => array, 'plcByRole' => array]
     */
    private static function build_nets(array $wiring): array {
        $adj = [];
        $plcbyrole = [];
        foreach ($wiring['plc']['terminals'] as $t) {
            $ep = 'PLC.' . $t['id'];
            $adj[$ep] = [];
            $plcbyrole[$t['role']][] = $ep;
        }
        foreach ($wiring['devices'] as $dev) {
            foreach ($dev['terminals'] as $t) {
                $adj[$dev['id'] . '.' . $t['id']] = [];
            }
        }
        foreach ($wiring['wires'] as $w) {
            $adj[$w['from']][] = $w['to'];
            $adj[$w['to']][] = $w['from'];
        }
        $netof = [];
        $rails = [];
        foreach (array_keys($adj) as $ep) {
            if (isset($netof[$ep])) {
                continue;
            }
            $id = count($rails);
            $rails[] = ['p24' => false, 'n24' => false, 'l230' => false, 'n230' => false];
            $queue = [$ep];
            $netof[$ep] = $id;
            while ($queue !== []) {
                $cur = array_shift($queue);
                foreach ($adj[$cur] as $nxt) {
                    if (!isset($netof[$nxt])) {
                        $netof[$nxt] = $id;
                        $queue[] = $nxt;
                    }
                }
            }
        }
        foreach ($wiring['devices'] as $dev) {
            if ($dev['kind'] === 'psu_24vdc') {
                $rails[$netof[$dev['id'] . '.+']]['p24'] = true;
                $rails[$netof[$dev['id'] . '.-']]['n24'] = true;
            } else if ($dev['kind'] === 'psu_230vac') {
                $rails[$netof[$dev['id'] . '.L']]['l230'] = true;
                $rails[$netof[$dev['id'] . '.N']]['n230'] = true;
            }
        }
        return ['netOf' => $netof, 'rails' => $rails, 'plcByRole' => $plcbyrole];
    }

    /**
     * Rail flags for an endpoint.
     *
     * @param array $ctx net context
     * @param string $ep endpoint
     * @return array
     */
    private static function rail_of(array $ctx, string $ep): array {
        return $ctx['rails'][$ctx['netOf'][$ep]];
    }

    /**
     * Whether an endpoint shares a net with any PLC terminal of a given role.
     *
     * @param array $ctx net context
     * @param string $ep endpoint
     * @param string $role PLC role
     * @return bool
     */
    private static function connected_to_role(array $ctx, string $ep, string $role): bool {
        $net = $ctx['netOf'][$ep];
        foreach ($ctx['plcByRole'][$role] ?? [] as $p) {
            if ($ctx['netOf'][$p] === $net) {
                return true;
            }
        }
        return false;
    }

    /**
     * Evaluate all wiring rules on a valid wiring spec.
     *
     * @param array $wiring valid wiring spec
     * @return array ['ok' => bool, 'issues' => array]
     */
    public static function check(array $wiring): array {
        $ctx = self::build_nets($wiring);
        $issues = [];
        self::check_shorts($ctx, $issues);
        if ($issues !== []) {
            return ['ok' => false, 'issues' => $issues];
        }
        self::check_plc_power($wiring, $ctx, $issues);
        self::check_digital_input_com($wiring, $ctx, $issues);
        foreach ($wiring['devices'] as $dev) {
            if ($dev['kind'] === 'btn_no' || $dev['kind'] === 'btn_nc') {
                self::check_button($dev, $wiring, $ctx, $issues);
            } else if ($dev['kind'] === 'sensor_pnp' || $dev['kind'] === 'sensor_npn') {
                self::check_sensor($dev, $wiring, $ctx, $issues);
            }
        }
        self::check_outputs($wiring, $ctx, $issues);
        self::check_analog($wiring, $ctx, $issues);
        return ['ok' => $issues === [], 'issues' => $issues];
    }

    /**
     * Check short circuits and AC/DC mixing.
     *
     * @param array $ctx net context
     * @param array $issues issue accumulator
     */
    private static function check_shorts(array $ctx, array &$issues): void {
        $s24 = false;
        $s230 = false;
        $mix = false;
        foreach ($ctx['rails'] as $r) {
            if ($r['p24'] && $r['n24']) {
                $s24 = true;
            }
            if ($r['l230'] && $r['n230']) {
                $s230 = true;
            }
            if (($r['p24'] || $r['n24']) && ($r['l230'] || $r['n230'])) {
                $mix = true;
            }
        }
        if ($s24) {
            $issues[] = ['code' => 'short_24v', 'device' => 'PSU'];
        }
        if ($s230) {
            $issues[] = ['code' => 'short_230v', 'device' => 'PSU'];
        }
        if ($mix) {
            $issues[] = ['code' => 'mix_ac_dc', 'device' => 'PLC'];
        }
    }

    /**
     * Check PLC power supply terminals.
     *
     * @param array $wiring wiring spec
     * @param array $ctx net context
     * @param array $issues issue accumulator
     */
    private static function check_plc_power(array $wiring, array $ctx, array &$issues): void {
        if ($wiring['plc']['supply'] === '24VDC') {
            $pos = ($ctx['plcByRole']['pwr_pos'] ?? [])[0] ?? null;
            $neg = ($ctx['plcByRole']['pwr_neg'] ?? [])[0] ?? null;
            if ($pos === null || $neg === null) {
                return;
            }
            $rp = self::rail_of($ctx, $pos);
            $rn = self::rail_of($ctx, $neg);
            if ($rp['l230'] || $rp['n230'] || $rn['l230'] || $rn['n230']) {
                $issues[] = ['code' => 'wrong_supply_230_on_24', 'device' => 'PLC'];
            } else if ($rp['n24'] && $rn['p24']) {
                $issues[] = ['code' => 'reversed_polarity', 'device' => 'PLC'];
            } else if (!$rp['p24'] || !$rn['n24']) {
                $issues[] = ['code' => 'missing_plc_power', 'device' => 'PLC'];
            }
        } else {
            $l = ($ctx['plcByRole']['pwr_l'] ?? [])[0] ?? null;
            $n = ($ctx['plcByRole']['pwr_n'] ?? [])[0] ?? null;
            if ($l === null || $n === null) {
                return;
            }
            $rl = self::rail_of($ctx, $l);
            $rn = self::rail_of($ctx, $n);
            if ($rl['p24'] || $rl['n24'] || $rn['p24'] || $rn['n24']) {
                $issues[] = ['code' => 'wrong_supply_24_on_230', 'device' => 'PLC'];
            } else if (!$rl['l230'] || !$rn['n230']) {
                $issues[] = ['code' => 'missing_plc_power', 'device' => 'PLC'];
            }
        }
    }

    /**
     * Check PLC digital input common and AC protection.
     *
     * @param array $wiring wiring spec
     * @param array $ctx net context
     * @param array $issues issue accumulator
     */
    private static function check_digital_input_com(array $wiring, array $ctx, array &$issues): void {
        $dis = $ctx['plcByRole']['di'] ?? [];
        $coms = $ctx['plcByRole']['in_com'] ?? [];
        if ($dis === []) {
            return;
        }
        foreach (array_merge($dis, $coms) as $ep) {
            $r = self::rail_of($ctx, $ep);
            if ($r['l230'] || $r['n230']) {
                $issues[] = ['code' => 'ac_on_24v_input', 'device' => 'PLC'];
                return;
            }
        }
        if ($coms === []) {
            return;
        }
        $r = self::rail_of($ctx, $coms[0]);
        if ($wiring['plc']['inputType'] === 'PNP') {
            if ($r['p24']) {
                $issues[] = ['code' => 'wrong_in_com_pnp', 'device' => 'PLC'];
            } else if (!$r['n24']) {
                $issues[] = ['code' => 'missing_in_com', 'device' => 'PLC'];
            }
        } else {
            if ($r['n24']) {
                $issues[] = ['code' => 'wrong_in_com_npn', 'device' => 'PLC'];
            } else if (!$r['p24']) {
                $issues[] = ['code' => 'missing_in_com', 'device' => 'PLC'];
            }
        }
    }

    /**
     * Check a pushbutton (NO or NC).
     *
     * @param array $dev device
     * @param array $wiring wiring spec
     * @param array $ctx net context
     * @param array $issues issue accumulator
     */
    private static function check_button(array $dev, array $wiring, array $ctx, array &$issues): void {
        $ep1 = $dev['id'] . '.' . $dev['terminals'][0]['id'];
        $ep2 = $dev['id'] . '.' . $dev['terminals'][1]['id'];
        $r1 = self::rail_of($ctx, $ep1);
        $r2 = self::rail_of($ctx, $ep2);
        if ($r1['l230'] || $r1['n230'] || $r2['l230'] || $r2['n230']) {
            $issues[] = ['code' => 'ac_on_24v_input', 'device' => $dev['id']];
            return;
        }
        $wantpos = $wiring['plc']['inputType'] === 'PNP';
        $d1 = self::connected_to_role($ctx, $ep1, 'di');
        $d2 = self::connected_to_role($ctx, $ep2, 'di');
        if (!$d1 && !$d2) {
            $issues[] = ['code' => 'unconnected_device', 'device' => $dev['id']];
            return;
        }
        $other = $d1 ? $r2 : $r1;
        $okrail = $wantpos ? $other['p24'] : $other['n24'];
        $badrail = $wantpos ? $other['n24'] : $other['p24'];
        if ($badrail) {
            $issues[] = ['code' => 'wrong_button_rail', 'device' => $dev['id']];
        } else if (!$okrail) {
            $issues[] = ['code' => 'unconnected_device', 'device' => $dev['id']];
        }
    }

    /**
     * Check a 3-wire PNP or NPN sensor.
     *
     * @param array $dev device
     * @param array $wiring wiring spec
     * @param array $ctx net context
     * @param array $issues issue accumulator
     */
    private static function check_sensor(array $dev, array $wiring, array $ctx, array &$issues): void {
        $rbn = self::rail_of($ctx, $dev['id'] . '.BN');
        $rbu = self::rail_of($ctx, $dev['id'] . '.BU');
        if ($rbn['n24'] && $rbu['p24']) {
            $issues[] = ['code' => 'sensor_reversed_polarity', 'device' => $dev['id']];
        } else if (!$rbn['p24'] || !$rbu['n24']) {
            $issues[] = ['code' => 'sensor_no_power', 'device' => $dev['id']];
        }
        if ($dev['kind'] === 'sensor_pnp' && $wiring['plc']['inputType'] === 'NPN') {
            $issues[] = ['code' => 'pnp_on_npn_input', 'device' => $dev['id']];
        } else if ($dev['kind'] === 'sensor_npn' && $wiring['plc']['inputType'] === 'PNP') {
            $issues[] = ['code' => 'npn_on_pnp_input', 'device' => $dev['id']];
        }
        if (!self::connected_to_role($ctx, $dev['id'] . '.BK', 'di')) {
            $issues[] = ['code' => 'unconnected_device', 'device' => $dev['id']];
        }
    }

    /**
     * Check PLC output common and DC/AC loads.
     *
     * @param array $wiring wiring spec
     * @param array $ctx net context
     * @param array $issues issue accumulator
     */
    private static function check_outputs(array $wiring, array $ctx, array &$issues): void {
        $loads = array_values(array_filter(
            $wiring['devices'],
            fn($d) => $d['kind'] === 'load_dc' || $d['kind'] === 'load_ac'
        ));
        if ($loads === []) {
            return;
        }
        $coms = $ctx['plcByRole']['out_com'] ?? [];
        $comrail = $coms !== [] ? self::rail_of($ctx, $coms[0]) :
            ['p24' => false, 'n24' => false, 'l230' => false, 'n230' => false];
        if ($wiring['plc']['outputType'] === 'TRANSISTOR') {
            if ($comrail['l230'] || $comrail['n230']) {
                $issues[] = ['code' => 'ac_on_transistor_output', 'device' => 'PLC'];
            } else if ($comrail['n24']) {
                $issues[] = ['code' => 'wrong_out_com_dc', 'device' => 'PLC'];
            } else if (!$comrail['p24']) {
                $issues[] = ['code' => 'missing_out_com', 'device' => 'PLC'];
            }
        } else if (!$comrail['p24'] && !$comrail['l230']) {
            $issues[] = ['code' => 'missing_out_com', 'device' => 'PLC'];
        }
        foreach ($loads as $dev) {
            self::check_load($dev, $wiring, $ctx, $comrail, $issues);
        }
    }

    /**
     * Check one DC or AC load.
     *
     * @param array $dev load device
     * @param array $wiring wiring spec
     * @param array $ctx net context
     * @param array $comrail COM_OUT rail flags
     * @param array $issues issue accumulator
     */
    private static function check_load(array $dev, array $wiring, array $ctx, array $comrail, array &$issues): void {
        if ($dev['kind'] === 'load_ac' && $wiring['plc']['outputType'] === 'TRANSISTOR') {
            $issues[] = ['code' => 'ac_load_on_transistor', 'device' => $dev['id']];
            return;
        }
        $ep1 = $dev['id'] . '.' . $dev['terminals'][0]['id'];
        $ep2 = $dev['id'] . '.' . $dev['terminals'][1]['id'];
        $d1 = self::connected_to_role($ctx, $ep1, 'do');
        $d2 = self::connected_to_role($ctx, $ep2, 'do');
        if (!$d1 && !$d2) {
            $issues[] = ['code' => 'unconnected_load', 'device' => $dev['id']];
            return;
        }
        $ret = $d1 ? self::rail_of($ctx, $ep2) : self::rail_of($ctx, $ep1);
        if ($dev['kind'] === 'load_dc') {
            if ($comrail['l230'] || $ret['l230'] || $ret['n230']) {
                $issues[] = ['code' => 'ac_on_dc_load', 'device' => $dev['id']];
            } else if (!$comrail['p24'] || !$ret['n24']) {
                $issues[] = ['code' => 'unconnected_load', 'device' => $dev['id']];
            }
        } else {
            if ($comrail['p24'] || $ret['p24'] || $ret['n24']) {
                $issues[] = ['code' => 'dc_on_ac_load', 'device' => $dev['id']];
            } else if (!$comrail['l230'] || !$ret['n230']) {
                $issues[] = ['code' => 'unconnected_load', 'device' => $dev['id']];
            }
        }
    }

    /**
     * Check analogue sensors (0-10 V and 4-20 mA) and PLC analogue terminals.
     *
     * @param array $wiring wiring spec
     * @param array $ctx net context
     * @param array $issues issue accumulator
     */
    private static function check_analog(array $wiring, array $ctx, array &$issues): void {
        $sensors = array_values(array_filter(
            $wiring['devices'],
            fn($d) => $d['kind'] === 'analog_0_10v' || $d['kind'] === 'analog_4_20ma'
        ));
        if ($sensors === []) {
            return;
        }
        $aip = $ctx['plcByRole']['ai_pos'] ?? [];
        $ain = $ctx['plcByRole']['ai_neg'] ?? [];
        foreach (array_merge($aip, $ain) as $ep) {
            $r = self::rail_of($ctx, $ep);
            if ($r['l230'] || $r['n230']) {
                $issues[] = ['code' => 'ac_on_analog_input', 'device' => 'PLC'];
                return;
            }
        }
        if ($ain !== [] && !self::rail_of($ctx, $ain[0])['n24']) {
            $issues[] = ['code' => 'missing_ai_neg', 'device' => 'PLC'];
        }
        foreach ($sensors as $dev) {
            self::check_analog_sensor($dev, $wiring, $ctx, $issues);
        }
    }

    /**
     * Check one analogue sensor (0-10 V or 4-20 mA).
     *
     * @param array $dev analogue sensor
     * @param array $wiring wiring spec
     * @param array $ctx net context
     * @param array $issues issue accumulator
     */
    private static function check_analog_sensor(array $dev, array $wiring, array $ctx, array &$issues): void {
        $mode = $wiring['plc']['analogMode'] ?? '0-10V';
        if (($dev['kind'] === 'analog_0_10v' && $mode !== '0-10V') || ($dev['kind'] === 'analog_4_20ma' && $mode !== '4-20mA')) {
            $issues[] = ['code' => 'analog_mode_mismatch', 'device' => $dev['id']];
        }
        if ($dev['kind'] === 'analog_0_10v') {
            $rbn = self::rail_of($ctx, $dev['id'] . '.BN');
            $rbu = self::rail_of($ctx, $dev['id'] . '.BU');
            if ($rbn['n24'] && $rbu['p24']) {
                $issues[] = ['code' => 'sensor_reversed_polarity', 'device' => $dev['id']];
            } else if (!$rbn['p24'] || !$rbu['n24']) {
                $issues[] = ['code' => 'sensor_no_power', 'device' => $dev['id']];
            }
            if (!self::connected_to_role($ctx, $dev['id'] . '.OUT', 'ai_pos')) {
                $issues[] = ['code' => 'unconnected_analog', 'device' => $dev['id']];
            }
        } else {
            $rp = self::rail_of($ctx, $dev['id'] . '.+');
            if (self::rail_of($ctx, $dev['id'] . '.-')['p24'] && self::connected_to_role($ctx, $dev['id'] . '.+', 'ai_pos')) {
                $issues[] = ['code' => 'sensor_reversed_polarity', 'device' => $dev['id']];
            } else if (!$rp['p24'] || !self::connected_to_role($ctx, $dev['id'] . '.-', 'ai_pos')) {
                $issues[] = ['code' => 'unconnected_analog', 'device' => $dev['id']];
            }
        }
    }
}
