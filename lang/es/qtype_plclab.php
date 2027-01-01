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
 * Strings for component 'qtype_plclab', language 'es'.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Pistas de Lab Tutor';
$string['aihints_desc'] = 'Permitir que los estudiantes pidan pistas progresivas a Lab Tutor en esta pregunta';
$string['aihints_help'] = 'Cuando está activado y la extensión opcional Lab Tutor (local_labtutor) está activa en el sitio, los estudiantes pueden pedir pistas progresivas sin ver la solución.';
$string['builder_addcheck'] = 'Añadir comprobación';
$string['builder_checktype'] = 'Tipo de comprobación';
$string['builder_label'] = 'Etiqueta';
$string['builder_nochecks'] = 'Todavía no hay comprobaciones definidas.';
$string['builder_remove'] = 'Eliminar';
$string['builder_testchecks'] = 'Probar comprobaciones en el programa actual';
$string['builder_title'] = 'Editor visual de programas y comprobaciones';
$string['builder_weight'] = 'Peso';
$string['check_closed_loop'] = 'Comprobación de proceso en lazo cerrado';
$string['check_counter_value'] = 'Valores de contador en el tiempo';
$string['check_output_at'] = 'Valores de salida en el tiempo';
$string['check_panel_binding'] = 'Comprobación de enlace del panel HMI';
$string['check_register_value'] = 'Valores de registro en el tiempo';
$string['check_scenario'] = 'Comprobación de escenario';
$string['check_timing'] = 'Temporización de una salida';
$string['check_wiring'] = 'Comprobación de cableado de hardware';
$string['checks'] = 'Comprobaciones (JSON)';
$string['checks_help'] = 'Un vector JSON de comprobaciones ponderadas que el servidor ejecuta sobre el programa enviado. Una comprobación output_at es {"type": "output_at", "label": "Starts", "weight": 1, "scenario": {"events": [{"t": 100, "set": {"START": 1}}], "duration": 500}, "expect": [{"t": 100, "tag": "MOTOR", "value": 1}]}. El escenario fija etiquetas de entrada en milisegundos de tiempo virtual; cada expectativa es el valor de una etiqueta (o de una salida de temporizador o contador, o NAME.ET para el tiempo transcurrido y NAME.CV para el conteo) tras el ciclo que comienza en el instante t. Una comprobación timing es {"type": "timing", "scenario": {...}, "tag": "MOTOR", "value": 1, "at": 3100, "tolerance": 10}: la etiqueta debe tomar el valor en el instante at, dentro de la tolerancia en milisegundos (un ciclo si se omite). Una comprobación counter_value tiene expectativas {"t": 300, "counter": "C1", "value": 2}. La puntuación es la suma de pesos de las comprobaciones superadas dividida por la suma de todos los pesos. Una comprobación register_value tiene expectativas {"t": 300, "tag": "R", "value": -7} y lee el valor entero de una etiqueta de palabra, o NAME.ET y NAME.CV; los escenarios pueden establecer una palabra de entrada analógica (IW) entre 0 y 4095.';
$string['error_answer_size'] = 'La respuesta es demasiado grande.';
$string['error_checks'] = 'Las comprobaciones no son válidas: {$a}';
$string['error_constraint'] = 'El programa incumple una regla del ejercicio: {$a}';
$string['error_program'] = 'El programa no es válido: {$a}';
$string['noresponse'] = 'No se envió ningún programa';
$string['plclabheader'] = 'Programa PLCLab';
$string['pleasewriteprogram'] = 'Por favor, escriba un programa.';
$string['pluginname'] = 'Tipo de pregunta PLCLab';
$string['pluginname_help'] = 'El estudiante escribe, completa o repara un programa en escalera (ladder) para un controlador lógico programable (PLC). El servidor ejecuta el programa y lo califica mediante comprobaciones.';
$string['pluginnameadding'] = 'Añadir una pregunta de programa PLCLab';
$string['pluginnameediting'] = 'Editar una pregunta de programa PLCLab';
$string['pluginnamesummary'] = 'Una pregunta de programación ladder para PLC que el servidor califica ejecutando el programa enviado sobre secuencias temporales de entradas y comparando las salidas.';
$string['privacy:metadata'] = 'El tipo de pregunta PLCLab no almacena ningún dato personal más allá del motor de preguntas principal de Moodle.';
$string['result_detail'] = 'En {$a->t} ms la etiqueta {$a->tag} debería ser {$a->expected} pero es {$a->actual}.';
$string['result_failed'] = 'No superada';
$string['result_passed'] = 'Superada';
$string['result_reason'] = 'No se pudo ejecutar la comprobación: {$a}';
$string['results'] = 'Comprobaciones';
$string['rungs_used'] = 'Escalones (rungs) en el programa: {$a}.';
$string['showmonitor'] = 'Mostrar el monitor y el diagrama de tiempos';
$string['showmonitor_help'] = 'Los estudiantes ven el monitor de etiquetas y el diagrama de tiempos mientras trabajan.';
$string['startprogram'] = 'Programa inicial (JSON)';
$string['startprogram_help'] = 'El programa plclab-v1 del que parte el estudiante. Úselo para dar un programa parcial o bloquear partes. Las "constraints" opcionales se aplican en el servidor: "allowed" es la lista de instrucciones permitidas, "maxRungs" el número máximo de escalones y "locked" los índices desde cero de los escalones que deben permanecer intactos.';
$string['summary'] = '{$a->rungs} escalones, puntuación {$a->percent}%';
