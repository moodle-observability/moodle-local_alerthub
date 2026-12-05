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
 * Strings of alerthubchannel_slack (en).
 *
 * @package    alerthubchannel_slack
 * @copyright  2026 Moodle Observability contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['andmore'] = '... and {$a} more alerts.';
$string['invalidwebhookurl'] = 'Use the URL of a Slack incoming webhook, starting with https://hooks.slack.com/.';
$string['nowebhook'] = 'The channel has no valid Slack webhook URL.';
$string['pluginname'] = 'Slack';
$string['privacy:metadata:slack'] = 'The alerts are posted to a Slack channel through an incoming webhook. The channel stores no personal data.';
$string['privacy:metadata:slack:body'] = 'Body of the alert.';
$string['privacy:metadata:slack:title'] = 'Title of the alert.';
$string['privacy:metadata:slack:url'] = 'Link of the alert in Moodle.';
$string['webhookurl'] = 'Incoming webhook URL';
$string['webhookurl_help'] = 'URL of a Slack incoming webhook (Slack app > Incoming Webhooks), such as https://hooks.slack.com/services/... It is a secret: anyone with it can post to the channel. It is stored encrypted and never shown again; to change it, paste the new one.';
