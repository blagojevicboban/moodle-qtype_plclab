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

import Notification from 'core/notification';
import Templates from 'core/templates';
import {getString} from 'core/str';
import {load as loadFilterStrings} from 'filter_plclab/ui/langload';
import {makeCheckTemplate, evaluateCheck} from './checks-lazy';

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
 * Does the textarea hold something else than a JSON array? Such a text is never overwritten.
 *
 * @param {string} raw
 * @returns {boolean}
 */
function isBroken(raw) {
    try {
        return !Array.isArray(JSON.parse(raw.trim() || '[]'));
    } catch (e) {
        return true;
    }
}

/**
 * Text of the outcome of a check, the same as the one the student sees after grading.
 *
 * @param {{passed: boolean, reason: string, detail: (object|null)}} result
 * @returns {Promise<string>}
 */
async function resultText(result) {
    const status = await getString(result.passed ? 'result_passed' : 'result_failed', 'qtype_plclab');
    if (result.detail) {
        return status + '. ' + await getString('result_detail', 'qtype_plclab', result.detail);
    }
    return result.reason ? status + '. ' + await getString('result_reason', 'qtype_plclab', result.reason) : status;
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
        {validateScenario, runScenario, valueAt},
        {runClosedLoop, checkClosedLoop},
        {checkWiring},
        {checkPanelBindings},
        typeLabels,
        noChecksText,
        removeText,
        brokenText,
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
        getString('error_checks', 'qtype_plclab', 'JSON'),
    ]);

    const engines = {
        validateScenario, runScenario, valueAt, runClosedLoop, checkClosedLoop, checkWiring, checkPanelBindings,
    };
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
        resultsBox.replaceChildren();
        if (isBroken(checksInput.value)) {
            resultsBox.textContent = brokenText;
            return;
        }
        const type = host.querySelector('[data-region="checktype"]').value;
        const label = host.querySelector('[data-region="checklabel"]').value.trim();
        const weight = Number(host.querySelector('[data-region="checkweight"]').value);
        const list = parseChecks(checksInput.value);
        list.push(makeCheckTemplate(type, label, weight, workspace.getProgram()));
        checksInput.value = JSON.stringify(list, null, 2);
        renderChecks();
    });

    const testChecks = async() => {
        const program = workspace.getProgram();
        const list = parseChecks(checksInput.value);
        if (!program || !list.length) {
            resultsBox.replaceChildren();
            return;
        }
        const results = list.map((chk) => evaluateCheck(program, chk, engines));
        const texts = await Promise.all(results.map(resultText));
        const ul = document.createElement('ul');
        ul.className = 'list-unstyled small mb-0';
        results.forEach((result, idx) => {
            const li = document.createElement('li');
            li.className = result.passed ? 'text-success' : 'text-danger';
            li.textContent = `${list[idx].label || list[idx].type || '#' + (idx + 1)}: ${texts[idx]}`;
            ul.appendChild(li);
        });
        resultsBox.replaceChildren(ul);
    };

    host.querySelector('[data-action="testchecks"]')?.addEventListener('click', () => {
        testChecks().catch(Notification.exception);
    });
}
