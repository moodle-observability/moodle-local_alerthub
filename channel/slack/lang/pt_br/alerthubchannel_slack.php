<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Strings of alerthubchannel_slack (pt_br).
 *
 * @package    alerthubchannel_slack
 * @copyright  2026 Moodle Observability contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['andmore'] = '... e mais {$a} avisos.';
$string['invalidwebhookurl'] = 'Use a URL de um incoming webhook do Slack, começando com https://hooks.slack.com/.';
$string['nowebhook'] = 'O canal não tem uma URL de webhook do Slack válida.';
$string['pluginname'] = 'Slack';
$string['privacy:metadata:slack'] = 'Os avisos são publicados num canal do Slack por um incoming webhook. O canal não guarda dados pessoais.';
$string['privacy:metadata:slack:body'] = 'Corpo do aviso.';
$string['privacy:metadata:slack:title'] = 'Título do aviso.';
$string['privacy:metadata:slack:url'] = 'Link do aviso no Moodle.';
$string['webhookurl'] = 'URL do incoming webhook';
$string['webhookurl_help'] = 'URL de um incoming webhook do Slack (app do Slack > Incoming Webhooks), como https://hooks.slack.com/services/... É um segredo: quem a tem publica no canal. Fica guardada cifrada e não é mostrada de novo; para trocar, cole a nova.';
