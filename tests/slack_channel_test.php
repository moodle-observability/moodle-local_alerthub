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

namespace local_alerthub;

use alerthubchannel_slack\channel;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use local_alerthub\local\channels;
use local_alerthub\local\dispatcher;
use local_alerthub\local\router;

/**
 * Tests of the Slack channel, with the HTTP client mocked.
 *
 * @package    local_alerthub
 * @copyright  2026 Moodle Observability contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \alerthubchannel_slack\channel
 * @covers     \local_alerthub\local\channels
 * @covers     \local_alerthub\local\dispatcher
 * @covers     \local_alerthub\local\channel\result
 */
final class slack_channel_test extends \advanced_testcase {
    /** @var string A webhook URL; the last part is the secret. */
    private const URL = 'https://hooks.slack.com/services/T0001/B0002/s3cr3tt0k3n';

    /**
     * Saves a Slack channel.
     *
     * @param string $url Webhook URL.
     * @return int Channel id.
     */
    private function create_channel(string $url = self::URL): int {
        return channels::save((object) ['type' => 'slack', 'name' => 'Slack #team', 'enabled' => 1, 'webhookurl' => $url]);
    }

    /**
     * An alert.
     *
     * @param array $fields Fields to change.
     * @return \stdClass
     */
    private function alert(array $fields = []): \stdClass {
        return (object) ($fields + [
            'id' => 1, 'source' => 'tool_taskmonitor', 'dedupkey' => 'k', 'severity' => api::CRITICAL, 'category' => 'cron',
            'title' => 'Cron <stopped> & late', 'body' => 'No run for 2 hours', 'url' => 'https://moodle.example/admin/x.php',
            'contextid' => null, 'payload' => null, 'state' => api::RAISED, 'occurrences' => 3, 'timefirst' => time(),
            'timelast' => time(), 'timeresolved' => 0,
        ]);
    }

    /**
     * Only Slack incoming webhooks are accepted; an empty URL keeps the stored one when editing.
     *
     * @return void
     */
    public function test_validate_config(): void {
        $this->assertSame([], channel::validate_config(['webhookurl' => self::URL]));
        $this->assertArrayHasKey('webhookurl', channel::validate_config(['webhookurl' => 'https://evil.example/hook']));
        $this->assertArrayHasKey('webhookurl', channel::validate_config(['webhookurl' => 'http://hooks.slack.com/services/x']));
        $this->assertArrayHasKey('webhookurl', channel::validate_config(['webhookurl' => 'https://hooks.slack.com/']));
        $this->assertArrayHasKey('webhookurl', channel::validate_config(['id' => 0, 'webhookurl' => '']));
        $this->assertSame([], channel::validate_config(['id' => 5, 'webhookurl' => '']));
    }

    /**
     * The masked URL hides the identifiers and the token.
     *
     * @return void
     */
    public function test_mask(): void {
        $masked = channel::mask(self::URL);
        $this->assertStringStartsWith('https://hooks.slack.com/', $masked);
        $this->assertStringNotContainsString('s3cr3tt0k3n', $masked);
        $this->assertStringNotContainsString('B0002', $masked);
        $this->assertStringNotContainsString('T0001', $masked);
    }

    /**
     * The URL is stored encrypted, never sent back to the form, and kept when the form leaves it empty.
     *
     * @return void
     */
    public function test_secret_storage(): void {
        global $DB;
        $this->resetAfterTest();
        $id = $this->create_channel();
        $row = $DB->get_record('local_alerthub_channel', ['id' => $id]);
        $this->assertStringNotContainsString('s3cr3tt0k3n', $row->config);
        $this->assertArrayNotHasKey('webhookurl', channels::form_config($row));
        $this->assertStringNotContainsString('s3cr3tt0k3n', implode(' ', channels::masked_config($row)));

        channels::save((object) ['id' => $id, 'type' => 'slack', 'name' => 'Renamed', 'enabled' => 1, 'webhookurl' => '']);
        $row = $DB->get_record('local_alerthub_channel', ['id' => $id]);
        $this->assertSame(self::URL, channels::decode($row->config)['webhookurl']);
        $this->assertSame('Renamed', $row->name);

        $new = 'https://hooks.slack.com/services/T0001/B0003/n3wt0k3n';
        channels::save((object) ['id' => $id, 'type' => 'slack', 'name' => 'Renamed', 'enabled' => 1, 'webhookurl' => $new]);
        $row = $DB->get_record('local_alerthub_channel', ['id' => $id]);
        $this->assertSame($new, channels::decode($row->config)['webhookurl']);
    }

    /**
     * An alert is posted as mrkdwn with severity, title, body, repetitions and link.
     *
     * @return void
     */
    public function test_send_alert(): void {
        $this->resetAfterTest();
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(200, [], 'ok'));

        $result = channels::load($this->create_channel())->send_alert($this->alert(), api::RAISED);
        $this->assertTrue($result->ok);
        $this->assertSame(1, $result->recipients);
        $this->assertCount(1, $history);
        $request = $history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame(self::URL, (string) $request->getUri());
        $text = json_decode((string) $request->getBody(), true)['text'];
        $this->assertStringContainsString(':red_circle:', $text);
        $this->assertStringContainsString('Critical', $text);
        $this->assertStringContainsString('Cron &lt;stopped&gt; &amp; late', $text);
        $this->assertStringContainsString('No run for 2 hours', $text);
        $this->assertStringContainsString('<https://moodle.example/admin/x.php|', $text);
        $this->assertStringContainsString('tool_taskmonitor · cron', $text);

        $mock->append(new Response(200, [], 'ok'));
        channels::load($this->create_channel())->send_alert($this->alert(), api::RESOLVED);
        $text = json_decode((string) $history[1]['request']->getBody(), true)['text'];
        $this->assertStringContainsString(':white_check_mark:', $text);
    }

    /**
     * The test button posts through the webhook.
     *
     * @return void
     */
    public function test_test(): void {
        $this->resetAfterTest();
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(200, [], 'ok'));
        $this->assertTrue(channels::load($this->create_channel(), false)->test()->ok);
        $this->assertCount(1, $history);
    }

    /**
     * 429 and 5xx can be retried, with Retry-After; 4xx are permanent; the URL never appears in the error.
     *
     * @return void
     */
    public function test_failures(): void {
        $this->resetAfterTest();
        ['mock' => $mock] = $this->get_mocked_http_client();
        $channel = channels::load($this->create_channel());

        $mock->append(new Response(429, ['Retry-After' => '30'], 'rate_limited'));
        $result = $channel->send_alert($this->alert(), api::RAISED);
        $this->assertFalse($result->ok);
        $this->assertTrue($result->retry);
        $this->assertSame(30, $result->retryafter);
        $this->assertStringContainsString('429', $result->error);

        $mock->append(new Response(503, [], 'unavailable'));
        $result = $channel->send_alert($this->alert(), api::RAISED);
        $this->assertTrue($result->retry);
        $this->assertSame(0, $result->retryafter);

        foreach ([400, 403, 404, 410] as $status) {
            $mock->append(new Response($status, [], 'invalid_token ' . self::URL));
            $result = $channel->send_alert($this->alert(), api::RAISED);
            $this->assertFalse($result->retry, "HTTP {$status}");
            $this->assertStringContainsString((string) $status, $result->error);
            $this->assertStringNotContainsString('s3cr3tt0k3n', $result->error);
        }

        $mock->append(new ConnectException(
            'cURL error 6: Could not resolve host (see ' . self::URL . ')',
            new Request('POST', self::URL)
        ));
        $result = $channel->send_alert($this->alert(), api::RAISED);
        $this->assertTrue($result->retry);
        $this->assertStringNotContainsString('s3cr3tt0k3n', $result->error);
        $this->assertStringNotContainsString('B0002', $result->error);
    }

    /**
     * Without a valid URL nothing is posted and the failure is permanent.
     *
     * @return void
     */
    public function test_without_url(): void {
        $this->resetAfterTest();
        $history = [];
        $this->get_mocked_http_client($history);
        $result = channels::load($this->create_channel('https://evil.example/x'))->send_alert($this->alert(), api::RAISED);
        $this->assertFalse($result->ok);
        $this->assertFalse($result->retry);
        $this->assertCount(0, $history);
    }

    /**
     * The digest is grouped by source and category and truncated to the Slack limit with "and N more".
     *
     * @return void
     */
    public function test_digest(): void {
        $this->resetAfterTest();
        $alerts = [
            $this->alert(['id' => 1]),
            $this->alert(['id' => 2, 'severity' => api::WARNING, 'source' => 'tool_extdeps', 'category' => 'video']),
            $this->alert(['id' => 3, 'state' => api::RESOLVED]),
        ];
        $text = channel::digest_mrkdwn($alerts);
        $this->assertStringContainsString('*tool_taskmonitor · cron* (2)', $text);
        $this->assertStringContainsString('*tool_extdeps · video* (1)', $text);
        $this->assertStringContainsString('/local/alerthub/alerts.php|', $text);

        $many = [];
        for ($i = 1; $i <= 400; $i++) {
            $many[] = $this->alert(['id' => $i, 'title' => str_repeat('x', 150) . " {$i}"]);
        }
        $text = channel::digest_mrkdwn($many);
        $this->assertLessThanOrEqual(channel::MAX_TEXT, \core_text::strlen($text));
        $this->assertMatchesRegularExpression('/and \d+ more alerts/', $text);
        $this->assertStringContainsString('/local/alerthub/alerts.php|', $text);

        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(200, [], 'ok'));
        $this->assertTrue(channels::load($this->create_channel())->send_digest($many, null)->ok);
        $this->assertCount(1, $history);
    }

    /**
     * The dispatcher waits at least what Retry-After asked before the next attempt.
     *
     * @return void
     */
    public function test_dispatcher_retry_after(): void {
        global $DB;
        $this->resetAfterTest();
        ['mock' => $mock] = $this->get_mocked_http_client();
        $channelid = $this->create_channel();
        $DB->insert_record('local_alerthub_rule', (object) [
            'name' => 'Rule', 'source' => '', 'category' => '', 'minseverity' => api::WARNING, 'channelid' => $channelid,
            'mode' => router::IMMEDIATE, 'digesthour' => 8, 'digestday' => 1, 'notifyresolved' => 1, 'enabled' => 1,
            'lastdigest' => 0, 'timecreated' => time(), 'timemodified' => time(),
        ]);
        api::raise(['source' => 'tool_taskmonitor', 'dedupkey' => 'x', 'severity' => api::CRITICAL, 'title' => 'Late']);

        $mock->append(new Response(429, ['Retry-After' => '900'], 'rate_limited'));
        $now = time();
        $stats = dispatcher::run();
        $this->assertSame(1, $stats['retried']);
        $delivery = $DB->get_record('local_alerthub_delivery', ['channelid' => $channelid]);
        $this->assertSame(dispatcher::PENDING, $delivery->status);
        $this->assertGreaterThanOrEqual($now + 900, (int) $delivery->nextattempt);
        $this->assertStringNotContainsString('s3cr3tt0k3n', (string) $delivery->lasterror);
    }
}
