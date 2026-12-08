# Changelog

## 0.2.1 - 2026-12-08

- Alerts of `tool_taskmonitor`: the body lists the details one per line (`name: value`), with durations and times
  formatted, instead of "Array".

## 0.2.0 - 2026-12-05

- `slack` channel (subplugin `alerthubchannel_slack`): posts alerts and digests to a Slack channel through an incoming
  webhook, in mrkdwn, with Moodle's HTTP client. The webhook URL is stored encrypted, shown only masked and removed
  from error messages. HTTP 429 and 5xx are retried, respecting `Retry-After`; 400, 403, 404 and 410 fail at once.
  Digests are grouped by source and category and cut at the Slack limit with "and N more".
- Channels can declare secret settings (`secret_fields()`, `masked_config()`): they are never sent back to the form
  and are kept when the form leaves them empty.
- A failed delivery waits at least the `Retry-After` the destination asked for, up to one hour.

## 0.1.2 - 2026-11-25

- Credits of the Moodle Observability family; first public release.

## 0.1.1 - 2026-11-24

- The overview has shortcuts to channels, rules and alerts and, while there is no channel, explains how to test
  through the web notification, which works even with e-mail disabled.

## 0.1.0 - 2026-11-24

- API `raise()` and `resolve()`, deduplicated by source and key, counting repetitions.
- Rules by source, category and minimum severity, sent immediately or in daily or weekly digests.
- Deliveries recorded, with up to 5 attempts and growing pauses.
- `message` channel (subplugin `alerthubchannel_message`) through the Message API, with the providers "Critical
  alerts", "Warning alerts", "Informative alerts" and "Alerts digest"; recipients by capability or a list of users.
- Channel settings encrypted with `\core\encryption`; overview, alerts, channels and rules pages; Send test.
- Bridge with the `tool_taskmonitor` hook `alert_raised`.
