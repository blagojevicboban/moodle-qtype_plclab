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
 * Quiz attempt controller of qtype_plclab: shows the workspace and writes only the program JSON into the hidden
 * answer field. The grade is computed by the server, never by this script.
 *
 * @module     qtype_plclab/attempt
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load} from 'filter_plclab/ui/langload';

/**
 * Parse a program JSON string; null when empty or invalid.
 *
 * @param {string} text JSON text
 * @param {Function} validate plclab-v1 validator
 * @returns {(object|null)}
 */
export function parseProgram(text, validate) {
    if (!text) {
        return null;
    }
    try {
        const program = JSON.parse(text);
        return validate(program) === null ? program : null;
    } catch (e) {
        return null;
    }
}

/**
 * Mount the workspace of one question.
 *
 * @param {{containerId: string, inputId: string, startProgram: string, readOnly: boolean, monitor: boolean}} config
 */
export async function init(config) {
    const container = document.getElementById(config.containerId);
    const input = document.getElementById(config.inputId);
    if (!container || !input) {
        return;
    }
    const [, {Workspace}, {validate}] = await Promise.all([
        load(),
        import('filter_plclab/ui/workspace-lazy'),
        import('filter_plclab/engine/program-lazy'),
    ]);
    const start = parseProgram(config.startProgram, validate);
    const program = parseProgram(input.value, validate) || start ||
        {schema: 'plclab-v1', tags: [], rungs: []};
    const workspace = new Workspace(container, {
        program,
        original: start,
        showPresets: false,
        readOnly: config.readOnly,
        monitor: config.monitor !== false,
        allowForce: false,
        onChange: (edited) => {
            input.value = JSON.stringify(edited);
        },
    });
    await workspace.ready;
    if (!config.readOnly && !input.value) {
        input.value = JSON.stringify(workspace.getProgram() || program);
    }
}
