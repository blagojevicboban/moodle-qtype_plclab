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
 * Strings for component 'qtype_plclab', language 'it'.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Suggerimenti Lab Tutor';
$string['aihints_desc'] = 'Consenti agli studenti di chiedere suggerimenti progressivi a Lab Tutor per questa domanda';
$string['aihints_help'] = 'Quando è attivo e il plugin facoltativo Lab Tutor (local_labtutor) è abilitato sul sito, gli studenti possono chiedere suggerimenti progressivi senza vedere la soluzione.';
$string['builder_addcheck'] = 'Aggiungi controllo';
$string['builder_checktype'] = 'Tipo di controllo';
$string['builder_label'] = 'Etichetta';
$string['builder_nochecks'] = 'Nessun controllo ancora definito.';
$string['builder_remove'] = 'Rimuovi';
$string['builder_testchecks'] = 'Testa i controlli sul programma corrente';
$string['builder_title'] = 'Editor visuale di programma e controlli';
$string['builder_weight'] = 'Peso';
$string['check_closed_loop'] = 'Controllo del processo ad anello chiuso';
$string['check_counter_value'] = 'Valori del contatore nel tempo';
$string['check_output_at'] = 'Valori di uscita nel tempo';
$string['check_panel_binding'] = 'Controllo del collegamento del pannello HMI';
$string['check_register_value'] = 'Valori di registro nel tempo';
$string['check_scenario'] = 'Controllo di scenario';
$string['check_timing'] = 'Temporizzazione di un\'uscita';
$string['check_wiring'] = 'Controllo del cablaggio hardware';
$string['checks'] = 'Controlli (JSON)';
$string['checks_help'] = 'Un array JSON di controlli ponderati che il server esegue sul programma inviato. Un controllo output_at è {"type": "output_at", "label": "Starts", "weight": 1, "scenario": {"events": [{"t": 100, "set": {"START": 1}}], "duration": 500}, "expect": [{"t": 100, "tag": "MOTOR", "value": 1}]}. Lo scenario imposta i tag di ingresso in millisecondi di tempo virtuale; ogni valore atteso è il valore di un tag (o dell\'uscita di un timer o contatore, oppure NAME.ET per il tempo trascorso e NAME.CV per il conteggio) dopo la scansione che inizia al tempo t. Un controllo timing è {"type": "timing", "scenario": {...}, "tag": "MOTOR", "value": 1, "at": 3100, "tolerance": 10}: il tag deve assumere il valore al tempo at, entro la tolleranza in millisecondi (una scansione se omessa). Un controllo counter_value ha valori attesi {"t": 300, "counter": "C1", "value": 2}. Il punteggio è la somma dei pesi dei controlli superati divisa per la somma di tutti i pesi. Un controllo register_value ha valori attesi {"t": 300, "tag": "R", "value": -7} e legge il valore intero di un tag parola, oppure NAME.ET e NAME.CV; gli scenari possono impostare una parola di ingresso analogico (IW) da 0 a 4095.';
$string['error_answer_size'] = 'La risposta è troppo grande.';
$string['error_checks'] = 'I controlli non sono validi: {$a}';
$string['error_constraint'] = 'Il programma viola una regola dell\'esercizio: {$a}';
$string['error_program'] = 'Il programma non è valido: {$a}';
$string['noresponse'] = 'Nessun programma inviato';
$string['plclabheader'] = 'Programma PLCLab';
$string['pleasewriteprogram'] = 'Scrivi un programma.';
$string['pluginname'] = 'Tipo di domanda PLCLab';
$string['pluginname_help'] = 'Lo studente scrive, completa o corregge un programma ladder per un controllore logico programmabile (PLC). Il server esegue il programma e lo valuta tramite controlli.';
$string['pluginnameadding'] = 'Aggiunta di una domanda di programma PLCLab';
$string['pluginnameediting'] = 'Modifica di una domanda di programma PLCLab';
$string['pluginnamesummary'] = 'Una domanda di programmazione ladder per PLC che il server valuta eseguendo il programma inviato su sequenze temporali di ingressi e confrontando le uscite.';
$string['privacy:metadata'] = 'Il tipo di domanda PLCLab non memorizza alcun dato personale oltre al motore delle domande di base di Moodle.';
$string['result_detail'] = 'A {$a->t} ms il tag {$a->tag} dovrebbe essere {$a->expected} ma è {$a->actual}.';
$string['result_failed'] = 'Non superato';
$string['result_passed'] = 'Superato';
$string['result_reason'] = 'Impossibile eseguire il controllo: {$a}';
$string['results'] = 'Controlli';
$string['rungs_used'] = 'Rami (rung) nel programma: {$a}.';
$string['showmonitor'] = 'Mostra il monitor e il diagramma temporale';
$string['showmonitor_help'] = 'Gli studenti vedono il monitor dei tag e il diagramma temporale mentre lavorano.';
$string['startprogram'] = 'Programma iniziale (JSON)';
$string['startprogram_help'] = 'Il programma plclab-v1 da cui parte lo studente. Usalo per fornire un programma parziale o bloccare alcune parti. I "constraints" opzionali sono applicati dal server: "allowed" è l\'elenco delle istruzioni consentite, "maxRungs" il numero massimo di rami e "locked" gli indici a base zero dei rami che devono restare invariati.';
$string['summary'] = '{$a->rungs} rami, punteggio {$a->percent}%';
