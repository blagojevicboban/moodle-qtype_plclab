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
 * Starter checks and the browser twin of classes/local/verifier.php for the Test checks button of the question form.
 * The grade itself always comes from the server.
 *
 * @module     qtype_plclab/checks-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const COUNTERS = ['CTU', 'CTD', 'CTUD'];

/**
 * The scenario and expectation parts of a starter check.
 *
 * @param {string} type check type
 * @param {object} program the current program
 * @returns {object}
 */
function templateParts(type, program) {
    const tags = program.tags || [];
    const blocks = program.blocks || [];
    const input = tags.find((tag) => tag.addr.startsWith('I') && tag.type === 'BOOL');
    const output = tags.find((tag) => tag.addr.startsWith('Q') && tag.type === 'BOOL') || tags[0] || {name: 'MOTOR'};
    const scenario = {events: input ? [{t: 100, set: {[input.name]: 1}}] : [], duration: 500};
    if (type === 'wiring') {
        return {};
    }
    if (type === 'panel_binding') {
        const element = program.panel && (program.panel.elements || [])[0];
        return {require: [element ? {kind: element.kind, tag: element.tag} : {kind: 'lamp', tag: output.name}]};
    }
    if (type === 'closed_loop') {
        return {duration: 5000, events: [], expect: [{t: 0, field: output.name, op: 'eq', value: 0}]};
    }
    if (type === 'timing') {
        return {scenario, tag: output.name, value: 1, at: 100, tolerance: 20};
    }
    if (type === 'counter_value') {
        const block = blocks.find((item) => COUNTERS.includes(item.type)) || {name: 'C1'};
        return {scenario, expect: [{t: 200, counter: block.name, value: 1}]};
    }
    if (type === 'register_value') {
        const word = tags.find((tag) => tag.type === 'INT') || output;
        return {scenario, expect: [{t: 200, tag: word.name, value: 0}]};
    }
    return {scenario, expect: [{t: 100, tag: output.name, value: 1}]};
}

/**
 * Build a starter check that uses the tags, blocks and panel of the current program.
 *
 * @param {string} type check type
 * @param {string} label label, the type when empty
 * @param {number} weight weight, at least 1
 * @param {object|null} program the current program
 * @returns {object}
 */
export function makeCheckTemplate(type, label, weight, program) {
    return {type, label: label || type, weight: Math.max(1, Math.trunc(weight) || 1), ...templateParts(type, program || {})};
}

const pass = () => ({passed: true, reason: '', detail: null});
const failReason = (reason) => ({passed: false, reason, detail: null});
const failDetail = (t, tag, expected, actual) => ({passed: false, reason: '', detail: {t, tag, expected, actual: actual ?? '-'}});

/**
 * Timing check: the value is there at the time plus the tolerance, and was not there before the window.
 *
 * @param {object} check the check
 * @param {object} run result of runScenario
 * @param {Function} valueAt reader of the run
 * @returns {object}
 */
function evaluateTiming(check, run, valueAt) {
    const tolerance = check.tolerance ?? run.scanMs;
    const late = check.at + tolerance;
    const actual = valueAt(run, late, check.tag);
    if (actual !== check.value) {
        return failDetail(late, check.tag, check.value, actual);
    }
    const early = check.at - tolerance - run.scanMs;
    if (early >= 0 && valueAt(run, early, check.tag) === check.value) {
        return failDetail(early, check.tag, 1 - check.value, check.value);
    }
    return pass();
}

/**
 * Checks that run the program over a scenario of inputs.
 *
 * @param {object} program the program
 * @param {object} check the check
 * @param {object} engines functions of filter_plclab
 * @returns {object}
 */
function evaluateScenario(program, check, engines) {
    const problem = engines.validateScenario(program, check.scenario);
    if (problem !== null) {
        return failReason(problem);
    }
    const run = engines.runScenario(program, check.scenario);
    if (check.type === 'timing') {
        return evaluateTiming(check, run, engines.valueAt);
    }
    for (const expect of check.expect) {
        const tag = check.type === 'counter_value' ? expect.counter + '.CV' : expect.tag;
        const actual = engines.valueAt(run, expect.t, tag);
        if (actual !== expect.value) {
            return failDetail(expect.t, tag, expect.value, actual);
        }
    }
    return pass();
}

/**
 * Checks that run the program together with a process scene.
 *
 * @param {object} program the program
 * @param {object} check the check
 * @param {object} engines functions of filter_plclab
 * @returns {object}
 */
function evaluateClosedLoop(program, check, engines) {
    const process = check.process || program.process;
    if (!process) {
        return failReason('process');
    }
    const events = check.events || [];
    const problem = events.length ? engines.validateScenario(program, {events, duration: check.duration}) : null;
    if (problem !== null) {
        return failReason(problem);
    }
    const result = engines.checkClosedLoop(engines.runClosedLoop(program, {process, events, duration: check.duration}), check);
    const detail = result.detail;
    return result.passed ? pass() : failDetail(detail.t, detail.tag, detail.expected, detail.actual);
}

/**
 * Evaluate one check on a program, with the same rules as the server.
 *
 * @param {object} program a valid program
 * @param {object} check the check
 * @param {object} engines functions of filter_plclab
 * @returns {{passed: boolean, reason: string, detail: (object|null)}}
 */
export function evaluateCheck(program, check, engines) {
    try {
        if (check.type === 'wiring') {
            const checked = program.wiring ? engines.checkWiring(program.wiring) : {ok: false, issues: []};
            const issue = checked.issues[0];
            return checked.ok ? pass() : failReason(issue ? `${issue.code} (${issue.device})` : 'wiring');
        }
        if (check.type === 'panel_binding') {
            const checked = engines.checkPanelBindings(program.panel, check.require);
            return checked.passed ? pass() : failReason(`${checked.missing.kind}: ${checked.missing.tag}`);
        }
        return check.type === 'closed_loop' ? evaluateClosedLoop(program, check, engines) :
            evaluateScenario(program, check, engines);
    } catch (e) {
        // The JSON of the check is typed by hand and may miss a part.
        return failReason(String(check.type));
    }
}
