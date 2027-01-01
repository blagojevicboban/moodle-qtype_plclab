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
 * Strings for component 'qtype_plclab', language 'fr'.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Indices Lab Tutor';
$string['aihints_desc'] = 'Autoriser les étudiants à demander des indices progressifs à Lab Tutor sur cette question';
$string['aihints_help'] = 'Lorsque cette option est activée et que le plugin facultatif Lab Tutor (local_labtutor) est actif sur le site, les étudiants peuvent demander des indices progressifs sans voir la solution.';
$string['builder_addcheck'] = 'Ajouter une vérification';
$string['builder_checktype'] = 'Type de vérification';
$string['builder_label'] = 'Libellé';
$string['builder_nochecks'] = 'Aucune vérification définie pour le moment.';
$string['builder_remove'] = 'Supprimer';
$string['builder_testchecks'] = 'Tester les vérifications sur le programme actuel';
$string['builder_title'] = 'Éditeur visuel de programme et de vérifications';
$string['builder_weight'] = 'Coefficient';
$string['check_closed_loop'] = 'Vérification du procédé en boucle fermée';
$string['check_counter_value'] = 'Valeurs de compteur dans le temps';
$string['check_output_at'] = 'Valeurs de sortie dans le temps';
$string['check_panel_binding'] = 'Vérification de liaison du panneau IHM';
$string['check_register_value'] = 'Valeurs de registre dans le temps';
$string['check_scenario'] = 'Vérification de scénario';
$string['check_timing'] = 'Temporisation d\'une sortie';
$string['check_wiring'] = 'Vérification du câblage matériel';
$string['checks'] = 'Vérifications (JSON)';
$string['checks_help'] = 'Un tableau JSON de vérifications pondérées que le serveur exécute sur le programme soumis. Une vérification output_at est {"type": "output_at", "label": "Starts", "weight": 1, "scenario": {"events": [{"t": 100, "set": {"START": 1}}], "duration": 500}, "expect": [{"t": 100, "tag": "MOTOR", "value": 1}]}. Le scénario définit les variables d\'entrée à des instants en millisecondes de temps virtuel ; chaque attente est la valeur d\'une variable (ou d\'une sortie de temporisateur ou compteur, ou NAME.ET pour le temps écoulé et NAME.CV pour le comptage) après le cycle démarrant à l\'instant t. Une vérification timing est {"type": "timing", "scenario": {...}, "tag": "MOTOR", "value": 1, "at": 3100, "tolerance": 10} : la variable doit prendre la valeur à l\'instant at, dans la tolérance en millisecondes (un cycle par défaut). Une vérification counter_value contient des attentes {"t": 300, "counter": "C1", "value": 2}. La note est la somme des coefficients des vérifications réussies divisée par la somme de tous les coefficients. Une vérification register_value contient des attentes {"t": 300, "tag": "R", "value": -7} et lit la valeur entière d\'une variable mot, ou NAME.ET et NAME.CV ; les scénarios peuvent définir un mot d\'entrée analogique (IW) de 0 à 4095.';
$string['error_answer_size'] = 'La réponse est trop volumineuse.';
$string['error_checks'] = 'Les vérifications ne sont pas valides : {$a}';
$string['error_constraint'] = 'Le programme enfreint une règle de l\'exercice : {$a}';
$string['error_program'] = 'Le programme n\'est pas valide : {$a}';
$string['noresponse'] = 'Aucun programme soumis';
$string['plclabheader'] = 'Programme PLCLab';
$string['pleasewriteprogram'] = 'Veuillez écrire un programme.';
$string['pluginname'] = 'Type de question PLCLab';
$string['pluginname_help'] = 'L\'étudiant écrit, complète ou répare un programme en langage ladder pour un automate programmable industriel (API). Le serveur exécute le programme et l\'évalue à l\'aide de vérifications.';
$string['pluginnameadding'] = 'Ajout d\'une question de programme PLCLab';
$string['pluginnameediting'] = 'Modification d\'une question de programme PLCLab';
$string['pluginnamesummary'] = 'Une question de programmation ladder pour API évaluée par le serveur en exécutant le programme soumis sur des scénarios temporels d\'entrées et en comparant les sorties.';
$string['privacy:metadata'] = 'Le type de question PLCLab ne stocke aucune donnée personnelle au-delà du moteur de questions principal de Moodle.';
$string['result_detail'] = 'À {$a->t} ms, la variable {$a->tag} devrait valoir {$a->expected} mais vaut {$a->actual}.';
$string['result_failed'] = 'Échec';
$string['result_passed'] = 'Réussi';
$string['result_reason'] = 'La vérification n\'a pas pu être exécutée : {$a}';
$string['results'] = 'Vérifications';
$string['rungs_used'] = 'Réseaux (rungs) dans le programme : {$a}.';
$string['showmonitor'] = 'Afficher le moniteur et le chronogramme';
$string['showmonitor_help'] = 'Les étudiants voient le moniteur de variables et le chronogramme pendant qu\'ils travaillent.';
$string['startprogram'] = 'Programme de départ (JSON)';
$string['startprogram_help'] = 'Le programme plclab-v1 dont part l\'étudiant. Utilisez-le pour fournir un programme partiel ou verrouiller certaines parties. Les "constraints" optionnelles sont appliquées par le serveur : "allowed" est la liste des instructions autorisées, "maxRungs" le nombre maximal de réseaux, "locked" les indices (à partir de 0) des réseaux qui doivent rester inchangés.';
$string['summary'] = '{$a->rungs} réseaux, note {$a->percent}%';
