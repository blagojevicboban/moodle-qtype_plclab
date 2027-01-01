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
 * Strings for component 'qtype_plclab', language 'pt'.
 *
 * @package    qtype_plclab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Dicas do Lab Tutor';
$string['aihints_desc'] = 'Permitir que os estudantes peçam dicas progressivas ao Lab Tutor nesta questão';
$string['aihints_help'] = 'Quando ativado e o plugin opcional Lab Tutor (local_labtutor) estiver ativo no site, os estudantes podem pedir dicas progressivas sem ver a solução.';
$string['builder_addcheck'] = 'Adicionar verificação';
$string['builder_checktype'] = 'Tipo de verificação';
$string['builder_label'] = 'Rótulo';
$string['builder_nochecks'] = 'Nenhuma verificação definida ainda.';
$string['builder_remove'] = 'Remover';
$string['builder_testchecks'] = 'Testar verificações no programa atual';
$string['builder_title'] = 'Editor visual de programa e verificações';
$string['builder_weight'] = 'Peso';
$string['check_closed_loop'] = 'Verificação de processo em malha fechada';
$string['check_counter_value'] = 'Valores de contador ao longo do tempo';
$string['check_output_at'] = 'Valores de saída ao longo do tempo';
$string['check_panel_binding'] = 'Verificação de vínculo do painel IHM';
$string['check_register_value'] = 'Valores de registrador ao longo do tempo';
$string['check_scenario'] = 'Verificação de cenário';
$string['check_timing'] = 'Temporização de uma saída';
$string['check_wiring'] = 'Verificação de fiação de hardware';
$string['checks'] = 'Verificações (JSON)';
$string['checks_help'] = 'Um array JSON de verificações ponderadas que o servidor executa no programa enviado. Uma verificação output_at é {"type": "output_at", "label": "Starts", "weight": 1, "scenario": {"events": [{"t": 100, "set": {"START": 1}}], "duration": 500}, "expect": [{"t": 100, "tag": "MOTOR", "value": 1}]}. O cenário define tags de entrada em milissegundos de tempo virtual; cada expectativa é o valor de uma tag (ou da saída de um temporizador ou contador, ou NAME.ET para o tempo decorrido e NAME.CV para a contagem) após o ciclo iniciado no instante t. Uma verificação timing é {"type": "timing", "scenario": {...}, "tag": "MOTOR", "value": 1, "at": 3100, "tolerance": 10}: a tag deve assumir o valor no instante at, dentro da tolerância em milissegundos (um ciclo se omitido). Uma verificação counter_value tem expectativas {"t": 300, "counter": "C1", "value": 2}. A pontuação é a soma dos pesos das verificações aprovadas dividida pela soma de todos os pesos. Uma verificação register_value tem expectativas {"t": 300, "tag": "R", "value": -7} e lê o valor inteiro de uma tag de palavra, ou NAME.ET e NAME.CV; cenários podem definir uma palavra de entrada analógica (IW) de 0 a 4095.';
$string['error_answer_size'] = 'A resposta é grande demais.';
$string['error_checks'] = 'As verificações não são válidas: {$a}';
$string['error_constraint'] = 'O programa viola uma regra do exercício: {$a}';
$string['error_program'] = 'O programa não é válido: {$a}';
$string['noresponse'] = 'Nenhum programa enviado';
$string['plclabheader'] = 'Programa PLCLab';
$string['pleasewriteprogram'] = 'Por favor, escreva um programa.';
$string['pluginname'] = 'Tipo de questão PLCLab';
$string['pluginname_help'] = 'O estudante escreve, completa ou corrige um programa em linguagem ladder para um controlador lógico programável (CLP). O servidor executa o programa e o avalia por meio de verificações.';
$string['pluginnameadding'] = 'Adicionando uma questão de programa PLCLab';
$string['pluginnameediting'] = 'Editando uma questão de programa PLCLab';
$string['pluginnamesummary'] = 'Uma questão de programação ladder para CLP avaliada pelo servidor executando o programa enviado em sequências temporais de entradas e comparando as saídas.';
$string['privacy:metadata'] = 'O tipo de questão PLCLab não armazena nenhum dado pessoal além do mecanismo principal de questões do Moodle.';
$string['result_detail'] = 'Em {$a->t} ms, a tag {$a->tag} deveria ser {$a->expected}, mas é {$a->actual}.';
$string['result_failed'] = 'Reprovado';
$string['result_passed'] = 'Aprovado';
$string['result_reason'] = 'Não foi possível executar a verificação: {$a}';
$string['results'] = 'Verificações';
$string['rungs_used'] = 'Degraus (rungs) no programa: {$a}.';
$string['showmonitor'] = 'Mostrar o monitor e o diagrama de tempos';
$string['showmonitor_help'] = 'Os estudantes veem o monitor de tags e o diagrama de tempos enquanto trabalham.';
$string['startprogram'] = 'Programa inicial (JSON)';
$string['startprogram_help'] = 'O programa plclab-v1 do qual o estudante parte. Use-o para fornecer um programa parcial ou bloquear partes. As "constraints" opcionais são aplicadas pelo servidor: "allowed" é a lista de instruções permitidas, "maxRungs" o número máximo de degraus e "locked" os índices baseados em zero dos degraus que devem permanecer inalterados.';
$string['summary'] = '{$a->rungs} degraus, pontuação {$a->percent}%';
