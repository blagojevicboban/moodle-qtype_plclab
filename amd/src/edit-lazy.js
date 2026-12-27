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
 * Lazy-loaded visual program editor and Test Builder for qtype_plclab question editing.
 *
 * @module     qtype_plclab/edit-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';
import {getString} from 'core/str';
import {load as loadFilterStrings} from 'filter_plclab/ui/langload';

const CHECK_TYPES = [
    'output_at', 'timing', 'counter_value', 'register_value',
    'scenario', 'closed_loop', 'wiring', 'panel_binding',
];

/**
 * Parse a JSON array of checks from the textarea, or return an empty array.
 *
 * @param {string} raw
 * @returns {Array<object>}
 */
function parseChecks(raw) {
    try {
        const parsed = JSON.parse(raw || '[]');
        return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
        return [];
    }
}

/**
 * Build a starter check template using real tags/blocks from the current program.
 *
 * @param {string} type
 * @param {string} label
 * @param {number} weight
 * @param {object|null} program
 * @returns {object}
 */
function makeCheckTemplate(type, label, weight, program) {
    const tags = (program && Array.isArray(program.tags)) ? program.tags : [];
    const input = tags.find((tg) => tg.addr && tg.addr.startsWith('I')) || {name: 'START'};
    const output = tags.find((tg) => tg.addr && tg.addr.startsWith('Q')) || {name: 'MOTOR'};
    const word = tags.find((tg) => tg.type === 'INT') || {name: 'R'};
    const block = (program && Array.isArray(program.blocks) && program.blocks[0]) || {name: 'C1'};
    const base = {type, label: label || type, weight: Math.max(1, Math.trunc(weight) || 1)};
    const scenario = {events: [{t: 100, set: {[input.name]: 1}}], duration: 500};

    if (type === 'output_at') {
        return {...base, scenario, expect: [{t: 100, tag: output.name, value: 1}]};
    }
    if (type === 'timing') {
        return {...base, scenario, tag: output.name, value: 1, at: 100, tolerance: 20};
    }
    if (type === 'counter_value') {
        return {...base, scenario, expect: [{t: 200, counter: block.name, value: 1}]};
    }
    if (type === 'register_value' || type === 'scenario') {
        return {...base, scenario, expect: [{t: 200, tag: word.name, value: 0}]};
    }
    if (type === 'closed_loop') {
        return {...base, duration: 5000, events: [], invariants: [], eventually: []};
    }
    if (type === 'wiring') {
        return base;
    }
    return {
        ...base,
        require: [{kind: 'lamp', tag: output.name}],
    };
}

/**
 * Evaluate a scenario-based check (output_at, timing, counter_value, register_value, scenario).
 *
 * @param {object} program
 * @param {object} check
 * @param {object} engines
 * @returns {{passed: boolean, reason: string}}
 */
function evaluateScenarioCheck(program, check, engines) {
    const run = engines.runScenario(program, check.scenario);
    if (check.type === 'timing') {
        const tol = check.tolerance ?? (program.meta && program.meta.scanMs) ?? 10;
        const target = check.value ? 1 : 0;
        const hit = run.samples.find((s) => Math.abs(s.t - check.at) <= tol &&
            engines.valueAt(run, s.t, check.tag) === target);
        return {passed: Boolean(hit), reason: hit ? '' : `Expected ${check.tag}=${target} near ${check.at} ms.`};
    }
    const list = check.expect || [];
    for (const ex of list) {
        const name = check.type === 'counter_value' ? `${ex.counter}.CV` : ex.tag;
        const actual = engines.valueAt(run, ex.t, name);
        if (actual !== ex.value) {
            return {passed: false, reason: `At ${ex.t} ms: ${name} is ${actual}, expected ${ex.value}.`};
        }
    }
    return {passed: true, reason: ''};
}

/**
 * Evaluate a single check against the current program using the filter_plclab engines.
 *
 * @param {object} program
 * @param {object} check
 * @param {object} engines
 * @returns {{passed: boolean, reason: string}}
 */
function evaluateCheck(program, check, engines) {
    if (check.type === 'wiring') {
        if (!program.wiring) {
            return {passed: false, reason: 'No wiring board in program.'};
        }
        const ok = Boolean(engines.checkWiring(program.wiring)?.ok);
        return {passed: ok, reason: ok ? '' : 'Wiring issues detected.'};
    }
    if (check.type === 'panel_binding') {
        if (!program.panel) {
            return {passed: false, reason: 'No HMI panel in program.'};
        }
        const ok = Boolean(engines.checkPanelBindings(program.panel, check.require || [])?.ok);
        return {passed: ok, reason: ok ? '' : 'Missing panel bindings.'};
    }
    if (check.type === 'closed_loop') {
        if (!program.process) {
            return {passed: false, reason: 'No process scene in program.'};
        }
        const run = engines.runClosedLoop(program, {events: check.events || [], duration: check.duration || 1000});
        const res = engines.checkClosedLoop(run, check);
        return {passed: Boolean(res?.passed), reason: res?.reason ? String(res.reason) : ''};
    }
    return evaluateScenarioCheck(program, check, engines);
}

/**
 * Mount the visual program editor and Test Builder inside the question editing form.
 *
 * @param {{containerId: string, startId: string, checksId: string}} config
 * @returns {Promise<void>}
 */
export async function init(config) {
    const host = document.getElementById(config.containerId);
    const startInput = document.getElementById(config.startId);
    const checksInput = document.getElementById(config.checksId);
    if (!host || !startInput || !checksInput) {
        return;
    }

    const [
        ,
        {Workspace},
        {validate},
        {runScenario, valueAt},
        {runClosedLoop, checkClosedLoop},
        {checkWiring},
        {checkPanelBindings},
        typeLabels,
        noChecksText,
        removeText,
        passedText,
        failedText,
    ] = await Promise.all([
        loadFilterStrings(),
        import('filter_plclab/ui/workspace-lazy'),
        import('filter_plclab/engine/program-lazy'),
        import('filter_plclab/engine/scenario-lazy'),
        import('filter_plclab/engine/process/closedloop-lazy'),
        import('filter_plclab/engine/wiring-lazy'),
        import('filter_plclab/engine/panel-lazy'),
        Promise.all(CHECK_TYPES.map((type) => getString('check_' + type, 'qtype_plclab'))),
        getString('builder_nochecks', 'qtype_plclab'),
        getString('builder_remove', 'qtype_plclab'),
        getString('result_passed', 'qtype_plclab'),
        getString('result_failed', 'qtype_plclab'),
    ]);

    const engines = {runScenario, valueAt, runClosedLoop, checkClosedLoop, checkWiring, checkPanelBindings};
    const types = CHECK_TYPES.map((value, i) => ({value, label: typeLabels[i]}));
    const rendered = await Templates.renderForPromise('qtype_plclab/builder', {types});
    Templates.replaceNodeContents(host, rendered.html, rendered.js);

    const mount = host.querySelector('[data-region="workspace"]');
    const checklist = host.querySelector('[data-region="checklist"]');
    const resultsBox = host.querySelector('[data-region="testresults"]');

    let initial = null;
    if (startInput.value.trim()) {
        try {
            const parsed = JSON.parse(startInput.value);
            if (validate(parsed) === null) {
                initial = parsed;
            }
        } catch (e) {
            initial = null;
        }
    }

    let syncing = false;
    const workspace = new Workspace(mount, initial ? {
        program: initial,
        showPresets: true,
        readOnly: false,
        monitor: true,
        onChange: (prog) => {
            syncing = true;
            startInput.value = JSON.stringify(prog, null, 2);
            syncing = false;
        },
    } : {
        preset: 'p01_start_stop',
        showPresets: true,
        readOnly: false,
        monitor: true,
        onChange: (prog) => {
            syncing = true;
            startInput.value = JSON.stringify(prog, null, 2);
            syncing = false;
        },
    });
    await workspace.ready;
    if (!startInput.value.trim() && workspace.getProgram()) {
        startInput.value = JSON.stringify(workspace.getProgram(), null, 2);
    }

    startInput.addEventListener('change', () => {
        if (syncing) {
            return;
        }
        try {
            const parsed = JSON.parse(startInput.value);
            if (validate(parsed) === null) {
                workspace.load(parsed);
            }
        } catch (e) {
            // Keep editing until JSON is valid.
        }
    });

    const renderChecks = () => {
        const list = parseChecks(checksInput.value);
        checklist.replaceChildren();
        if (!list.length) {
            const empty = document.createElement('p');
            empty.className = 'text-muted small mb-0';
            empty.textContent = noChecksText;
            checklist.appendChild(empty);
            return;
        }
        const ul = document.createElement('ul');
        ul.className = 'list-group list-group-flush';
        list.forEach((chk, idx) => {
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex justify-content-between align-items-center py-1 px-2';
            const span = document.createElement('span');
            span.className = 'small';
            const name = chk.label || chk.type || `#${idx + 1}`;
            span.textContent = `${idx + 1}. ${name} (${chk.type}, w=${chk.weight ?? 1})`;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-outline-danger';
            btn.textContent = removeText;
            btn.addEventListener('click', () => {
                const next = parseChecks(checksInput.value);
                next.splice(idx, 1);
                checksInput.value = JSON.stringify(next, null, 2);
                renderChecks();
            });
            li.appendChild(span);
            li.appendChild(btn);
            ul.appendChild(li);
        });
        checklist.appendChild(ul);
    };

    checksInput.addEventListener('change', renderChecks);
    renderChecks();

    host.querySelector('[data-action="addcheck"]')?.addEventListener('click', () => {
        const type = host.querySelector('[data-region="checktype"]').value;
        const label = host.querySelector('[data-region="checklabel"]').value.trim();
        const weight = Number(host.querySelector('[data-region="checkweight"]').value);
        const list = parseChecks(checksInput.value);
        list.push(makeCheckTemplate(type, label, weight, workspace.getProgram()));
        checksInput.value = JSON.stringify(list, null, 2);
        renderChecks();
    });

    host.querySelector('[data-action="testchecks"]')?.addEventListener('click', () => {
        const program = workspace.getProgram();
        const list = parseChecks(checksInput.value);
        resultsBox.replaceChildren();
        if (!program || !list.length) {
            return;
        }
        const ul = document.createElement('ul');
        ul.className = 'list-unstyled small mb-0';
        list.forEach((chk, idx) => {
            const li = document.createElement('li');
            let res;
            try {
                res = evaluateCheck(program, chk, engines);
            } catch (err) {
                res = {passed: false, reason: err && err.message ? err.message : 'Error'};
            }
            li.className = res.passed ? 'text-success' : 'text-danger';
            const label = chk.label || chk.type || `#${idx + 1}`;
            const status = res.passed ? passedText : failedText;
            li.textContent = `${label}: ${status}${res.reason ? ' — ' + res.reason : ''}`;
            ul.appendChild(li);
        });
        resultsBox.appendChild(ul);
    });
}
