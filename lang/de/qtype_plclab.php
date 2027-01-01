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
 * Strings for component 'qtype_plclab', language 'de'.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab-Tutor-Hinweise';
$string['aihints_desc'] = 'Lernenden erlauben, bei dieser Frage schrittweise Hinweise vom Lab Tutor anzufordern';
$string['aihints_help'] = 'Wenn aktiviert und das optionale Plugin Lab Tutor (local_labtutor) auf der Website aktiv ist, können Lernende schrittweise Hinweise anfordern, ohne die Lösung zu sehen.';
$string['builder_addcheck'] = 'Prüfung hinzufügen';
$string['builder_checktype'] = 'Prüfungstyp';
$string['builder_label'] = 'Bezeichnung';
$string['builder_nochecks'] = 'Noch keine Prüfungen definiert.';
$string['builder_remove'] = 'Entfernen';
$string['builder_testchecks'] = 'Prüfungen am aktuellen Programm testen';
$string['builder_title'] = 'Visueller Programm- und Prüfungseditor';
$string['builder_weight'] = 'Gewichtung';
$string['check_closed_loop'] = 'Prüfung des geschlossenen Regelkreises';
$string['check_counter_value'] = 'Zählerwerte im Zeitverlauf';
$string['check_output_at'] = 'Ausgangswerte im Zeitverlauf';
$string['check_panel_binding'] = 'Prüfung der HMI-Panel-Verknüpfung';
$string['check_register_value'] = 'Registerwerte im Zeitverlauf';
$string['check_scenario'] = 'Szenarioprüfung';
$string['check_timing'] = 'Zeitverhalten eines Ausgangs';
$string['check_wiring'] = 'Prüfung der Hardware-Verdrahtung';
$string['checks'] = 'Prüfungen (JSON)';
$string['checks_help'] = 'Ein JSON-Array gewichteter Prüfungen, die der Server für das eingereichte Programm ausführt. Eine output_at-Prüfung lautet {"type": "output_at", "label": "Starts", "weight": 1, "scenario": {"events": [{"t": 100, "set": {"START": 1}}], "duration": 500}, "expect": [{"t": 100, "tag": "MOTOR", "value": 1}]}. Das Szenario setzt Eingangsvariablen zu Zeitpunkten in Millisekunden virtueller Zeit; jede Erwartung ist der Wert einer Variablen (oder eines Timer- bzw. Zählerausgangs, oder NAME.ET für die abgelaufene Zeit und NAME.CV für den Zählwert) nach dem Zyklus, der zum Zeitpunkt t startet. Eine timing-Prüfung lautet {"type": "timing", "scenario": {...}, "tag": "MOTOR", "value": 1, "at": 3100, "tolerance": 10}: Die Variable muss den Wert zum Zeitpunkt at innerhalb der Toleranz in Millisekunden annehmen (ein Zyklus, falls nicht angegeben). Eine counter_value-Prüfung enthält Erwartungen wie {"t": 300, "counter": "C1", "value": 2}. Die Punktzahl ist die Summe der Gewichtungen der bestandenen Prüfungen geteilt durch die Summe aller Gewichtungen. Eine register_value-Prüfung enthält Erwartungen wie {"t": 300, "tag": "R", "value": -7} und liest den Ganzzahlwert eines Wort-Tags oder NAME.ET und NAME.CV; Szenarien können ein analoges Eingangswort (IW) auf 0 bis 4095 setzen.';
$string['error_answer_size'] = 'Die Antwort ist zu groß.';
$string['error_checks'] = 'Die Prüfungen sind ungültig: {$a}';
$string['error_constraint'] = 'Das Programm verstößt gegen eine Regel der Aufgabe: {$a}';
$string['error_program'] = 'Das Programm ist ungültig: {$a}';
$string['noresponse'] = 'Kein Programm eingereicht';
$string['plclabheader'] = 'PLCLab-Programm';
$string['pleasewriteprogram'] = 'Bitte schreiben Sie ein Programm.';
$string['pluginname'] = 'PLCLab-Fragetyp';
$string['pluginname_help'] = 'Die Lernenden schreiben, vervollständigen oder reparieren ein Kontaktplanprogramm (Ladder) für eine speicherprogrammierbare Steuerung (SPS). Der Server führt das Programm aus und bewertet es anhand von Prüfungen.';
$string['pluginnameadding'] = 'PLCLab-Programmfrage hinzufügen';
$string['pluginnameediting'] = 'PLCLab-Programmfrage bearbeiten';
$string['pluginnamesummary'] = 'Eine SPS-Kontaktplan-Programmierfrage, die der Server bewertet, indem er das eingereichte Programm mit zeitgesteuerten Eingangsabläufen ausführt und die Ausgänge vergleicht.';
$string['privacy:metadata'] = 'Der Fragetyp PLCLab speichert über die Moodle-Kern-Frage-Engine hinaus keine personenbezogenen Daten.';
$string['result_detail'] = 'Bei {$a->t} ms sollte die Variable {$a->tag} den Wert {$a->expected} haben, hat aber {$a->actual}.';
$string['result_failed'] = 'Nicht bestanden';
$string['result_passed'] = 'Bestanden';
$string['result_reason'] = 'Die Prüfung konnte nicht ausgeführt werden: {$a}';
$string['results'] = 'Prüfungen';
$string['rungs_used'] = 'Netzwerke (Rungs) im Programm: {$a}.';
$string['showmonitor'] = 'Monitor und Zeitdiagramm anzeigen';
$string['showmonitor_help'] = 'Lernende sehen während der Arbeit den Variablenmonitor und das Zeitdiagramm.';
$string['startprogram'] = 'Startprogramm (JSON)';
$string['startprogram_help'] = 'Das plclab-v1-Programm, mit dem die Lernenden beginnen. Nutzen Sie es, um ein Teilprogramm vorzugeben oder Bereiche zu sperren. Die optionalen "constraints" werden vom Server erzwungen: "allowed" ist die Liste erlaubter Anweisungen, "maxRungs" die maximale Anzahl von Netzwerken, "locked" die nullbasierten Indizes der Netzwerke, die unverändert bleiben müssen.';
$string['summary'] = '{$a->rungs} Netzwerke, Ergebnis {$a->percent}%';
