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
 * Strings for component 'qtype_plclab', language 'pl'.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Wskazówki Lab Tutor';
$string['aihints_desc'] = 'Pozwól studentom prosić Lab Tutor o stopniowe wskazówki w tym pytaniu';
$string['aihints_help'] = 'Po włączeniu i gdy opcjonalna wtyczka Lab Tutor (local_labtutor) jest aktywna w witrynie, studenci mogą prosić o stopniowe wskazówki bez oglądania rozwiązania.';
$string['builder_addcheck'] = 'Dodaj test';
$string['builder_checktype'] = 'Typ testu';
$string['builder_label'] = 'Etykieta';
$string['builder_nochecks'] = 'Nie zdefiniowano jeszcze żadnych testów.';
$string['builder_remove'] = 'Usuń';
$string['builder_testchecks'] = 'Przetestuj testy na bieżącym programie';
$string['builder_title'] = 'Wizualny edytor programu i testów';
$string['builder_weight'] = 'Waga';
$string['check_closed_loop'] = 'Test procesu w pętli zamkniętej';
$string['check_counter_value'] = 'Wartości licznika w czasie';
$string['check_output_at'] = 'Wartości wyjść w czasie';
$string['check_panel_binding'] = 'Test powiązań panelu HMI';
$string['check_register_value'] = 'Wartości rejestrów w czasie';
$string['check_scenario'] = 'Test scenariusza';
$string['check_timing'] = 'Czasowanie wyjścia';
$string['check_wiring'] = 'Test okablowania sprzętowego';
$string['checks'] = 'Testy (JSON)';
$string['checks_help'] = 'Tablica JSON ważonych testów, które serwer uruchamia dla przesłanego programu. Test output_at ma postać {"type": "output_at", "label": "Starts", "weight": 1, "scenario": {"events": [{"t": 100, "set": {"START": 1}}], "duration": 500}, "expect": [{"t": 100, "tag": "MOTOR", "value": 1}]}. Scenariusz ustawia tagi wejściowe w milisekundach czasu wirtualnego; każde oczekiwanie to wartość tagu (lub wyjścia timera albo licznika, lub NAME.ET dla czasu upłyniętego i NAME.CV dla stanu licznika) po cyklu rozpoczynającym się w chwili t. Test timing ma postać {"type": "timing", "scenario": {...}, "tag": "MOTOR", "value": 1, "at": 3100, "tolerance": 10}: tag musi przyjąć wartość w chwili at z tolerancją w milisekundach (jeden cykl w razie braku). Test counter_value ma oczekiwania {"t": 300, "counter": "C1", "value": 2}. Wynik to suma wag zaliczonych testów podzielona przez sumę wszystkich wag. Test register_value ma oczekiwania {"t": 300, "tag": "R", "value": -7} i odczytuje wartość całkowitą tagu słowowego lub NAME.ET i NAME.CV; scenariusze mogą ustawiać analogowe słowo wejściowe (IW) od 0 do 4095.';
$string['error_answer_size'] = 'Odpowiedź jest zbyt duża.';
$string['error_checks'] = 'Testy są nieprawidłowe: {$a}';
$string['error_constraint'] = 'Program narusza zasadę zadania: {$a}';
$string['error_program'] = 'Program jest nieprawidłowy: {$a}';
$string['noresponse'] = 'Nie przesłano programu';
$string['plclabheader'] = 'Program PLCLab';
$string['pleasewriteprogram'] = 'Napisz program.';
$string['pluginname'] = 'Typ pytania PLCLab';
$string['pluginname_help'] = 'Student pisze, uzupełnia lub naprawia program drabinkowy (ladder) dla sterownika PLC. Serwer uruchamia program i ocenia go za pomocą testów.';
$string['pluginnameadding'] = 'Dodawanie pytania programistycznego PLCLab';
$string['pluginnameediting'] = 'Edycja pytania programistycznego PLCLab';
$string['pluginnamesummary'] = 'Pytanie z programowania drabinkowego PLC, które serwer ocenia, uruchamiając przesłany program na czasowych scenariuszach wejść i porównując wyjścia.';
$string['privacy:metadata'] = 'Typ pytania PLCLab nie przechowuje żadnych danych osobowych poza podstawowym silnikiem pytań Moodle.';
$string['result_detail'] = 'W chwili {$a->t} ms tag {$a->tag} powinien mieć wartość {$a->expected}, ale ma {$a->actual}.';
$string['result_failed'] = 'Niezaliczony';
$string['result_passed'] = 'Zaliczony';
$string['result_reason'] = 'Nie udało się uruchomić testu: {$a}';
$string['results'] = 'Testy';
$string['rungs_used'] = 'Szczebli (rungs) w programie: {$a}.';
$string['showmonitor'] = 'Pokaż monitor i wykres czasowy';
$string['showmonitor_help'] = 'Studenci widzą podczas pracy monitor tagów i wykres czasowy.';
$string['startprogram'] = 'Program początkowy (JSON)';
$string['startprogram_help'] = 'Program plclab-v1, od którego student zaczyna. Użyj go, aby podać częściowy program lub zablokować wybrane fragmenty. Opcjonalne "constraints" są wymuszane przez serwer: "allowed" to lista dozwolonych instrukcji, "maxRungs" to maksymalna liczba szczebli, a "locked" to indeksy (od zera) szczebli, które muszą pozostać niezmienione.';
$string['summary'] = '{$a->rungs} szczebli, wynik {$a->percent}%';
