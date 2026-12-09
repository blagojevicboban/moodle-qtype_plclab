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
 * Fixed-point integer process models and closed-loop runner on the server.
 *
 * The exact PHP twin of amd/src/engine/process/models.js and closedloop.js in filter_plclab.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_plclab\local;

/**
 * Fixed-point process simulation coupled to the PHP scan engine.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process {
    /** Largest number of scans in one closed-loop run. */
    public const MAX_SCANS = 20000;

    /** Comparison operators allowed in closed_loop invariants and expectations. */
    public const OPS = ['eq', 'ne', 'lt', 'le', 'gt', 'ge'];

    /** Default integer parameters per process type. */
    public const DEFAULTS = [
        'tank' => ['level0' => 1500, 'lowAt' => 2000, 'highAt' => 8000, 'fillRate' => 1500, 'drainRate' => 1000, 'leakRate' => 0],
        'parking' => ['capacity' => 5, 'cars0' => 0, 'gateSpeed' => 2000, 'pulseMs' => 300],
        'traffic' => [],
        'packing' => ['boxSize' => 5, 'beltSpeed' => 1000, 'pushSpeed' => 2500],
        'garage' => ['pos0' => 0, 'doorSpeed' => 500],
        'heater' => ['temp0' => 2000, 'ambient' => 2000, 'heatRate' => 800, 'coolRate' => 300, 'fanRate' => 600,
            'alarmAt' => 8500],
        'conveyor' => ['speed1' => 1000, 'speed2' => 1000, 'autoFeed' => 1],
    ];

    /**
     * Validate a process specification.
     *
     * @param mixed $spec decoded JSON
     * @return string|null null when valid, otherwise a short English problem description
     */
    public static function validate($spec): ?string {
        if ($spec === null) {
            return null;
        }
        if (!is_array($spec) || !is_string($spec['type'] ?? null) || !isset(self::DEFAULTS[$spec['type']])) {
            return 'process type';
        }
        if (array_key_exists('params', $spec)) {
            if (!is_array($spec['params'])) {
                return 'process params';
            }
            $allowed = self::DEFAULTS[$spec['type']];
            foreach ($spec['params'] as $key => $val) {
                if (!array_key_exists($key, $allowed) || !is_int($val) || $val < 0 || $val > 100000) {
                    return 'process param ' . $key;
                }
            }
        }
        return null;
    }

    /**
     * Compare two integer values with a named operator.
     *
     * @param int $actual observed integer
     * @param string $op operator (eq, ne, lt, le, gt, ge)
     * @param int $expected target integer
     * @return bool
     */
    public static function compare_op(int $actual, string $op, int $expected): bool {
        return match ($op) {
            'eq' => $actual === $expected,
            'ne' => $actual !== $expected,
            'lt' => $actual < $expected,
            'le' => $actual <= $expected,
            'gt' => $actual > $expected,
            'ge' => $actual >= $expected,
            default => false,
        };
    }

    /**
     * Clamp an integer to [lo, hi].
     *
     * @param int $v value
     * @param int $lo lower bound
     * @param int $hi upper bound
     * @return int
     */
    private static function clamp(int $v, int $lo, int $hi): int {
        return max($lo, min($hi, $v));
    }

    /**
     * Rate integration in fixed point: intdiv(rate * dtms, 1000).
     *
     * @param int $rate units per second
     * @param int $dtms step duration in ms
     * @return int
     */
    private static function delta(int $rate, int $dtms): int {
        return intdiv($rate * $dtms, 1000);
    }

    /**
     * Initial integer state of a process model.
     *
     * @param string $type process type
     * @param array $p resolved parameters
     * @return array
     */
    private static function init_state(string $type, array $p): array {
        return match ($type) {
            'tank' => ['level' => self::clamp($p['level0'], 0, 10000), 'overflow' => 0, 'pumpOn' => 0, 'valveOn' => 0,
                'drainOn' => 0],
            'parking' => ['cars' => self::clamp($p['cars0'], 0, $p['capacity']), 'gatePos' => 0, 'entryPulse' => 0,
                'exitPulse' => 0, 'prevIn' => 0, 'prevOut' => 0, 'collision' => 0, 'gateCmd' => 0, 'fullLamp' => 0,
                'freeLamp' => 0],
            'traffic' => ['carRed' => 0, 'carYellow' => 0, 'carGreen' => 0, 'pedRed' => 0, 'pedGreen' => 0, 'pedRequest' => 0,
                'conflict' => 0, 'pedWaitMs' => 0, 'greenMs' => 0],
            'packing' => ['itemPos' => 0, 'sensorPulse' => 0, 'inBox' => 0, 'boxesDone' => 0, 'pusherPos' => 0, 'beltOn' => 0,
                'pusherOn' => 0, 'jam' => 0],
            'garage' => ['pos' => self::clamp($p['pos0'], 0, 1000), 'motorOpen' => 0, 'motorClose' => 0, 'lampOn' => 0,
                'obstacle' => 0, 'interlockFault' => 0, 'hitObstacle' => 0, 'fault' => 0],
            'heater' => ['temp' => self::clamp($p['temp0'], 0, 10000), 'heaterOn' => 0, 'coolerOn' => 0, 'alarmOn' => 0,
                'doorOpen' => 0, 'overtemp' => $p['temp0'] >= $p['alarmAt'] ? 1 : 0],
            'conveyor' => ['pos1' => 0, 'pos2' => -1, 'completed' => 0, 'belt1On' => 0, 'belt2On' => 0, 'estop' => 0,
                'dropped' => 0, 'estopViolation' => 0],
            default => [],
        };
    }

    /**
     * Compute sensor readings from the current process state.
     *
     * @param string $type process type
     * @param array $s current state
     * @param array $p resolved parameters
     * @return array sensor tag name => integer value
     */
    private static function sensors(string $type, array $s, array $p): array {
        return match ($type) {
            'tank' => [
                'LOW' => $s['level'] >= $p['lowAt'] ? 1 : 0,
                'HIGH' => $s['level'] >= $p['highAt'] ? 1 : 0,
                'LEVEL' => intdiv($s['level'] * program::ANALOG_MAX, 10000),
            ],
            'parking' => [
                'SENS_IN' => $s['entryPulse'] > 0 ? 1 : 0,
                'SENS_OUT' => $s['exitPulse'] > 0 ? 1 : 0,
                'GATE_OPEN' => $s['gatePos'] >= 1000 ? 1 : 0,
                'GATE_CLOSED' => $s['gatePos'] <= 0 ? 1 : 0,
            ],
            'packing' => [
                'ITEM_SENS' => $s['sensorPulse'] > 0 ? 1 : 0,
                'PUSH_EXT' => $s['pusherPos'] >= 1000 ? 1 : 0,
                'PUSH_RET' => $s['pusherPos'] <= 0 ? 1 : 0,
            ],
            'garage' => [
                'LS_OPEN' => $s['pos'] >= 1000 ? 1 : 0,
                'LS_CLOSED' => $s['pos'] <= 0 ? 1 : 0,
            ],
            'heater' => [
                'TEMP' => intdiv($s['temp'] * program::ANALOG_MAX, 10000),
            ],
            'conveyor' => [
                'S1' => $s['pos1'] >= 0 && $s['pos1'] < 200 ? 1 : 0,
                'S2' => $s['pos1'] >= 800 || ($s['pos2'] >= 0 && $s['pos2'] < 200) ? 1 : 0,
                'S3' => $s['pos2'] >= 800 && $s['pos2'] < 1000 ? 1 : 0,
            ],
            default => [],
        };
    }

    /**
     * Step a process state forward by dtms milliseconds.
     *
     * @param string $type process type
     * @param array $s state (changed in place)
     * @param array $p resolved parameters
     * @param array $inp merged PLC outputs and external inputs
     * @param int $dtms step duration in ms
     */
    private static function step(string $type, array &$s, array $p, array $inp, int $dtms): void {
        match ($type) {
            'tank' => self::step_tank($s, $p, $inp, $dtms),
            'parking' => self::step_parking($s, $p, $inp, $dtms),
            'traffic' => self::step_traffic($s, $inp, $dtms),
            'packing' => self::step_packing($s, $p, $inp, $dtms),
            'garage' => self::step_garage($s, $p, $inp, $dtms),
            'heater' => self::step_heater($s, $p, $inp, $dtms),
            'conveyor' => self::step_conveyor($s, $p, $inp, $dtms),
            default => null,
        };
    }

    /**
     * Step the tank model.
     *
     * @param array $s state
     * @param array $p params
     * @param array $inp inputs
     * @param int $dtms dt ms
     */
    private static function step_tank(array &$s, array $p, array $inp, int $dtms): void {
        $s['pumpOn'] = !empty($inp['PUMP']) ? 1 : 0;
        $s['valveOn'] = !empty($inp['VALVE']) ? 1 : 0;
        $s['drainOn'] = !empty($inp['DRAIN']) ? 1 : 0;
        $inflow = $s['pumpOn'] ? self::delta($p['fillRate'], $dtms) : 0;
        $outflow = (($s['valveOn'] || $s['drainOn']) ? self::delta($p['drainRate'], $dtms) : 0) +
            self::delta($p['leakRate'], $dtms);
        $next = $s['level'] + $inflow - $outflow;
        if ($next > 10000) {
            $s['overflow'] = 1;
            $next = 10000;
        } else {
            $s['overflow'] = 0;
        }
        $s['level'] = $next < 0 ? 0 : $next;
    }

    /**
     * Step the car park model.
     *
     * @param array $s state
     * @param array $p params
     * @param array $inp inputs
     * @param int $dtms dt ms
     */
    private static function step_parking(array &$s, array $p, array $inp, int $dtms): void {
        $s['gateCmd'] = !empty($inp['GATE']) ? 1 : 0;
        $s['fullLamp'] = !empty($inp['FULL']) ? 1 : 0;
        $s['freeLamp'] = !empty($inp['FREE']) ? 1 : 0;
        $move = self::delta($p['gateSpeed'], $dtms);
        $s['gatePos'] = self::clamp($s['gatePos'] + ($s['gateCmd'] ? $move : -$move), 0, 1000);
        $s['entryPulse'] = max(0, $s['entryPulse'] - $dtms);
        $s['exitPulse'] = max(0, $s['exitPulse'] - $dtms);
        $carin = !empty($inp['CAR_IN']) ? 1 : 0;
        $carout = !empty($inp['CAR_OUT']) ? 1 : 0;
        $s['collision'] = 0;
        if ($carin && !$s['prevIn']) {
            $s['entryPulse'] = $p['pulseMs'];
            $s['cars']++;
            if ($s['cars'] > $p['capacity']) {
                $s['collision'] = 1;
            }
        }
        if ($carout && !$s['prevOut']) {
            $s['exitPulse'] = $p['pulseMs'];
            $s['cars'] = max(0, $s['cars'] - 1);
        }
        $s['prevIn'] = $carin;
        $s['prevOut'] = $carout;
    }

    /**
     * Step the traffic light model.
     *
     * @param array $s state
     * @param array $inp inputs
     * @param int $dtms dt ms
     */
    private static function step_traffic(array &$s, array $inp, int $dtms): void {
        $s['carRed'] = !empty($inp['CAR_R']) ? 1 : 0;
        $s['carYellow'] = !empty($inp['CAR_Y']) ? 1 : 0;
        $s['carGreen'] = !empty($inp['CAR_G']) ? 1 : 0;
        $s['pedRed'] = !empty($inp['PED_R']) ? 1 : 0;
        $s['pedGreen'] = !empty($inp['PED_G']) ? 1 : 0;
        if (!empty($inp['PED_BTN'])) {
            $s['pedRequest'] = 1;
        }
        if ($s['pedGreen']) {
            $s['pedRequest'] = 0;
            $s['pedWaitMs'] = 0;
        } else if ($s['pedRequest']) {
            $s['pedWaitMs'] += $dtms;
        }
        $s['greenMs'] = $s['carGreen'] ? $s['greenMs'] + $dtms : 0;
        $s['conflict'] = (($s['carGreen'] && $s['pedGreen']) || ($s['carRed'] && $s['carGreen']) ||
            ($s['pedRed'] && $s['pedGreen'])) ? 1 : 0;
    }

    /**
     * Step the box packing model.
     *
     * @param array $s state
     * @param array $p params
     * @param array $inp inputs
     * @param int $dtms dt ms
     */
    private static function step_packing(array &$s, array $p, array $inp, int $dtms): void {
        $s['beltOn'] = !empty($inp['BELT']) ? 1 : 0;
        $s['pusherOn'] = !empty($inp['PUSHER']) ? 1 : 0;
        $s['sensorPulse'] = max(0, $s['sensorPulse'] - $dtms);
        if ($s['beltOn']) {
            $s['itemPos'] += self::delta($p['beltSpeed'], $dtms);
            if ($s['itemPos'] >= 1000) {
                $s['itemPos'] -= 1000;
                $s['inBox']++;
                $s['sensorPulse'] = 150;
            }
        }
        $pushstep = self::delta($p['pushSpeed'], $dtms);
        $s['pusherPos'] = self::clamp($s['pusherPos'] + ($s['pusherOn'] ? $pushstep : -$pushstep), 0, 1000);
        if ($s['pusherPos'] >= 1000 && $s['inBox'] > 0) {
            $s['boxesDone']++;
            $s['inBox'] = 0;
        }
        $s['jam'] = $s['inBox'] > $p['boxSize'] ? 1 : 0;
    }

    /**
     * Step the garage door model.
     *
     * @param array $s state
     * @param array $p params
     * @param array $inp inputs
     * @param int $dtms dt ms
     */
    private static function step_garage(array &$s, array $p, array $inp, int $dtms): void {
        $s['motorOpen'] = !empty($inp['OPEN_M']) ? 1 : 0;
        $s['motorClose'] = !empty($inp['CLOSE_M']) ? 1 : 0;
        $s['lampOn'] = !empty($inp['LAMP']) ? 1 : 0;
        $s['obstacle'] = !empty($inp['PHOTO']) ? 1 : 0;
        $s['interlockFault'] = ($s['motorOpen'] && $s['motorClose']) ? 1 : 0;
        $s['hitObstacle'] = ($s['motorClose'] && !$s['motorOpen'] && $s['obstacle'] && $s['pos'] > 0) ? 1 : 0;
        $s['fault'] = ($s['interlockFault'] || $s['hitObstacle']) ? 1 : 0;
        if (!$s['interlockFault']) {
            $move = self::delta($p['doorSpeed'], $dtms);
            if ($s['motorOpen']) {
                $s['pos'] = self::clamp($s['pos'] + $move, 0, 1000);
            } else if ($s['motorClose']) {
                $s['pos'] = self::clamp($s['pos'] - $move, 0, 1000);
            }
        }
    }

    /**
     * Step the chamber heater model.
     *
     * @param array $s state
     * @param array $p params
     * @param array $inp inputs
     * @param int $dtms dt ms
     */
    private static function step_heater(array &$s, array $p, array $inp, int $dtms): void {
        $s['heaterOn'] = !empty($inp['HEATER']) ? 1 : 0;
        $s['coolerOn'] = !empty($inp['FAN']) ? 1 : 0;
        $s['alarmOn'] = !empty($inp['ALARM']) ? 1 : 0;
        $s['doorOpen'] = !empty($inp['DOOR_OPEN']) ? 1 : 0;
        $heat = $s['heaterOn'] ? self::delta($p['heatRate'], $dtms) : 0;
        $cool = 0;
        if ($s['temp'] > $p['ambient']) {
            $passive = $p['coolRate'] * ($s['doorOpen'] ? 2 : 1);
            $active = $s['coolerOn'] ? $p['fanRate'] : 0;
            $cool = min($s['temp'] - $p['ambient'], self::delta($passive + $active, $dtms));
        }
        $s['temp'] = self::clamp($s['temp'] + $heat - $cool, 0, 10000);
        $s['overtemp'] = $s['temp'] >= $p['alarmAt'] ? 1 : 0;
    }

    /**
     * Step the two-stage conveyor model.
     *
     * @param array $s state
     * @param array $p params
     * @param array $inp inputs
     * @param int $dtms dt ms
     */
    private static function step_conveyor(array &$s, array $p, array $inp, int $dtms): void {
        $s['belt1On'] = !empty($inp['BELT1']) ? 1 : 0;
        $s['belt2On'] = !empty($inp['BELT2']) ? 1 : 0;
        $s['estop'] = !empty($inp['ESTOP']) ? 1 : 0;
        $s['estopViolation'] = ($s['estop'] && ($s['belt1On'] || $s['belt2On'])) ? 1 : 0;
        $s['dropped'] = 0;
        if ($s['belt2On'] && $s['pos2'] >= 0) {
            $s['pos2'] += self::delta($p['speed2'], $dtms);
            if ($s['pos2'] >= 1000) {
                $s['pos2'] = -1;
                $s['completed']++;
            }
        }
        if ($s['pos1'] < 0 && (($p['autoFeed'] && $s['belt1On']) || !empty($inp['FEED']))) {
            $s['pos1'] = 0;
        }
        if ($s['belt1On'] && $s['pos1'] >= 0) {
            $s['pos1'] += self::delta($p['speed1'], $dtms);
            if ($s['pos1'] >= 1000) {
                if ($s['belt2On'] && $s['pos2'] < 0) {
                    $s['pos2'] = 0;
                } else {
                    $s['dropped'] = 1;
                }
                $s['pos1'] = -1;
            }
        }
    }

    /**
     * Run a valid program in closed loop with a process model and optional external input events.
     *
     * @param array $program valid plclab-v1 program
     * @param array $spec valid process spec ['type' => string, 'params' => array]
     * @param array $events external input events [['t' => int, 'set' => [tag => int]]]
     * @param int $duration run duration in ms
     * @return array ['scanms' => int, 'states' => array]
     */
    public static function run(array $program, array $spec, array $events, int $duration): array {
        $type = $spec['type'];
        $params = array_merge(self::DEFAULTS[$type], $spec['params'] ?? []);
        $pstate = self::init_state($type, $params);
        $compiled = engine::compile($program);
        $plcstate = engine::create_state($compiled);
        $sorted = [];
        foreach (array_values($events) as $order => $event) {
            $sorted[] = ['t' => $event['t'], 'order' => $order, 'set' => $event['set']];
        }
        usort($sorted, fn($a, $b) => [$a['t'], $a['order']] <=> [$b['t'], $b['order']]);
        $scans = min(intdiv($duration, $compiled['scanms']) + 1, self::MAX_SCANS);
        $states = [];
        $ext = [];
        $next = 0;
        for ($k = 0; $k < $scans; $k++) {
            $time = $k * $compiled['scanms'];
            while ($next < count($sorted) && $sorted[$next]['t'] <= $time) {
                foreach ($sorted[$next]['set'] as $name => $value) {
                    $ext[$name] = $value;
                }
                $next++;
            }
            $plcinputs = array_merge($ext, self::sensors($type, $pstate, $params));
            engine::scan($compiled, $plcstate, $plcinputs);
            $procinputs = $ext;
            foreach ($compiled['tags'] as $i => $tag) {
                if ($tag['addr'][0] === 'Q') {
                    $procinputs[$tag['name']] = $plcstate['values'][$i];
                }
            }
            self::step($type, $pstate, $params, $procinputs, $compiled['scanms']);
            $states[] = array_merge(engine::snapshot($compiled, $plcstate), $pstate);
        }
        return ['scanms' => $compiled['scanms'], 'states' => $states];
    }
}
