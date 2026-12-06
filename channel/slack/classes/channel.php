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

namespace alerthubchannel_slack;

use local_alerthub\api;
use local_alerthub\local\channel\base;
use local_alerthub\local\channel\result;

/**
 * Delivers to a Slack channel through an incoming webhook: one message per alert or digest, in mrkdwn.
 *
 * The webhook URL is a secret: it is stored encrypted with the other channel settings, never shown in full in the
 * form and removed from every error message.
 *
 * @package    alerthubchannel_slack
 * @copyright  2026 Moodle Observability contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class channel extends base {
    /** @var string Prefix of every incoming webhook URL. */
    public const WEBHOOK_PREFIX = 'https://hooks.slack.com/';

    /** @var int Characters of a message; Slack truncates the text after 40,000. */
    public const MAX_TEXT = 39000;

    /** @var int Seconds to wait for Slack. */
    public const TIMEOUT = 15;

    /** @var array<string, string> Emoji by severity. */
    private const EMOJI = [
        api::CRITICAL => ':red_circle:',
        api::WARNING => ':warning:',
        api::INFO => ':information_source:',
    ];

    /**
     * Adds the settings to the channel form.
     *
     * @param \MoodleQuickForm $mform Form.
     * @return void
     */
    public static function config_form(\MoodleQuickForm $mform): void {
        $mform->addElement('passwordunmask', 'webhookurl', get_string('webhookurl', 'alerthubchannel_slack'), ['size' => 60]);
        $mform->setType('webhookurl', PARAM_URL);
        $mform->addHelpButton('webhookurl', 'webhookurl', 'alerthubchannel_slack');
    }

    /**
     * Fields stored in the configuration.
     *
     * @return string[]
     */
    public static function config_fields(): array {
        return ['webhookurl'];
    }

    /**
     * The webhook URL is never sent back to the form.
     *
     * @return string[]
     */
    public static function secret_fields(): array {
        return ['webhookurl'];
    }

    /**
     * The webhook URL must be a Slack incoming webhook; it may be left empty when editing, to keep the stored one.
     *
     * @param array $data Form data.
     * @return array
     */
    public static function validate_config(array $data): array {
        $url = trim((string) ($data['webhookurl'] ?? ''));
        if ($url === '') {
            return empty($data['id']) ? ['webhookurl' => get_string('required')] : [];
        }
        if (!self::valid_url($url)) {
            return ['webhookurl' => get_string('invalidwebhookurl', 'alerthubchannel_slack')];
        }
        return [];
    }

    /**
     * Whether a URL is a Slack incoming webhook.
     *
     * @param string $url URL.
     * @return bool
     */
    public static function valid_url(string $url): bool {
        return str_starts_with($url, self::WEBHOOK_PREFIX)
            && strlen($url) > strlen(self::WEBHOOK_PREFIX)
            && clean_param($url, PARAM_URL) === $url;
    }

    /**
     * A webhook URL with the secret parts hidden: only the host and the first segment of the path stay.
     *
     * @param string $url URL.
     * @return string
     */
    public static function mask(string $url): string {
        if ($url === '') {
            return '';
        }
        if (!str_starts_with($url, self::WEBHOOK_PREFIX)) {
            return '••••';
        }
        $parts = explode('/', substr($url, strlen(self::WEBHOOK_PREFIX)));
        return self::WEBHOOK_PREFIX . clean_param($parts[0], PARAM_ALPHANUMEXT) . '/••••';
    }

    /**
     * Masked values of the secret settings, to show in the form.
     *
     * @param array $config Decrypted configuration.
     * @return array<string, string>
     */
    public static function masked_config(array $config): array {
        $url = (string) ($config['webhookurl'] ?? '');
        return $url === '' ? [] : ['webhookurl' => self::mask($url)];
    }

    /**
     * Sends an alert.
     *
     * @param \stdClass $alert Alert.
     * @param string $kind api::RAISED or api::RESOLVED.
     * @return result
     */
    public function send_alert(\stdClass $alert, string $kind): result {
        return $this->post(self::alert_text($alert, $kind));
    }

    /**
     * Sends a digest.
     *
     * @param \stdClass[] $alerts Alerts.
     * @param \stdClass|null $rule Rule.
     * @return result
     */
    public function send_digest(array $alerts, ?\stdClass $rule): result {
        return $this->post(self::digest_mrkdwn($alerts));
    }

    /**
     * Escapes text for mrkdwn: Slack reads &, < and > as control characters.
     *
     * @param string $text Text.
     * @return string
     */
    public static function escape(string $text): string {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }

    /**
     * A mrkdwn link.
     *
     * @param string $url URL.
     * @param string $label Label.
     * @return string
     */
    private static function link(string $url, string $label): string {
        return '<' . str_replace(['<', '>', '|'], ['%3C', '%3E', '%7C'], $url) . '|' . self::escape($label) . '>';
    }

    /**
     * Emoji of an alert.
     *
     * @param \stdClass $alert Alert.
     * @param string $kind api::RAISED or api::RESOLVED.
     * @return string
     */
    private static function emoji(\stdClass $alert, string $kind): string {
        if ($kind === api::RESOLVED) {
            return ':white_check_mark:';
        }
        return self::EMOJI[$alert->severity] ?? self::EMOJI[api::INFO];
    }

    /**
     * Text of an alert in mrkdwn: severity and title, body, repetitions and link.
     *
     * @param \stdClass $alert Alert.
     * @param string $kind api::RAISED or api::RESOLVED.
     * @return string
     */
    public static function alert_text(\stdClass $alert, string $kind): string {
        $lines = [self::emoji($alert, $kind) . ' *' . self::escape(self::subject($alert, $kind)) . '*'];
        $source = trim((string) ($alert->source ?? '') . ' · ' . (string) ($alert->category ?? ''), ' ·');
        if ($source !== '') {
            $lines[] = '_' . self::escape($source) . '_';
        }
        if ((string) $alert->body !== '') {
            $lines[] = self::escape((string) $alert->body);
        }
        if ((int) $alert->occurrences > 1) {
            $lines[] = self::escape(get_string('repeated', 'local_alerthub', (int) $alert->occurrences));
        }
        if ((string) $alert->url !== '') {
            $lines[] = self::link((string) $alert->url, get_string('open', 'local_alerthub'));
        }
        return self::truncate(implode("\n", $lines));
    }

    /**
     * Text of a digest in mrkdwn, grouped by source and category, truncated to the Slack limit with "and N more".
     *
     * @param \stdClass[] $alerts Alerts.
     * @return string
     */
    public static function digest_mrkdwn(array $alerts): string {
        $hub = (new \moodle_url('/local/alerthub/alerts.php'))->out(false);
        $groups = [];
        foreach ($alerts as $alert) {
            $key = trim((string) $alert->source . ' · ' . (string) $alert->category, ' ·');
            $groups[$key][] = $alert;
        }
        $head = ':bell: *' . self::escape(get_string('digestsubject', 'local_alerthub', count($alerts))) . '*';
        $tail = self::link($hub, get_string('open', 'local_alerthub'));
        $text = $head;
        $written = 0;
        foreach ($groups as $key => $items) {
            $block = "\n\n*" . self::escape($key) . '* (' . count($items) . ')';
            foreach ($items as $alert) {
                $title = self::escape((string) $alert->title);
                if ((string) $alert->url !== '') {
                    $title = self::link((string) $alert->url, (string) $alert->title);
                }
                $line = "\n• " . self::emoji($alert, (string) $alert->state) . ' ['
                    . self::escape(get_string('severity_' . $alert->severity, 'local_alerthub')) . '] ' . $title
                    . ' (' . self::escape(get_string('state_' . $alert->state, 'local_alerthub')) . ')';
                $more = "\n\n" . self::escape(get_string('andmore', 'alerthubchannel_slack', count($alerts) - $written))
                    . ' ' . $tail;
                if (\core_text::strlen($text . $block . $line . $more) > self::MAX_TEXT) {
                    return $text . $more;
                }
                $block .= $line;
                $text .= $block;
                $block = '';
                $written++;
            }
        }
        return $text . "\n\n" . $tail;
    }

    /**
     * Cuts a text to the Slack limit.
     *
     * @param string $text Text.
     * @return string
     */
    private static function truncate(string $text): string {
        if (\core_text::strlen($text) <= self::MAX_TEXT) {
            return $text;
        }
        return \core_text::substr($text, 0, self::MAX_TEXT - 1) . '…';
    }

    /**
     * Posts a message to the webhook.
     *
     * 429 and 5xx can be retried (respecting Retry-After); 400, 403, 404 and 410 mean a wrong or revoked webhook.
     *
     * @param string $text Text in mrkdwn.
     * @return result
     */
    private function post(string $text): result {
        $url = trim((string) ($this->config['webhookurl'] ?? ''));
        if (!self::valid_url($url)) {
            return result::failure(get_string('nowebhook', 'alerthubchannel_slack'), false);
        }
        try {
            $response = \core\di::get(\core\http_client::class)->request('POST', $url, [
                'json' => ['text' => $text],
                'timeout' => self::TIMEOUT,
                'connect_timeout' => self::TIMEOUT,
                'http_errors' => false,
                'allow_redirects' => false,
            ]);
        } catch (\Throwable $e) {
            return result::failure('Slack: ' . self::scrub($e->getMessage(), $url));
        }
        $status = $response->getStatusCode();
        if ($status >= 200 && $status < 300) {
            return result::success(1);
        }
        $body = self::scrub(\core_text::substr(trim((string) $response->getBody()), 0, 200), $url);
        $error = 'Slack HTTP ' . $status . ($body !== '' ? ': ' . $body : '');
        if ($status === 429 || $status >= 500) {
            $retryafter = (int) $response->getHeaderLine('Retry-After');
            return result::failure($error, true, max(0, $retryafter));
        }
        return result::failure($error, false);
    }

    /**
     * Removes the webhook URL from a message.
     *
     * @param string $message Message.
     * @param string $url Webhook URL.
     * @return string
     */
    private static function scrub(string $message, string $url): string {
        $message = str_replace($url, self::mask($url), $message);
        return (string) preg_replace('~https://hooks\.slack\.com/\S+~', self::WEBHOOK_PREFIX . '••••', $message);
    }
}
