Configuration
=============

1. **Channels**: add a channel and use **Send test** to check it.

   * **Moodle message**: choose the recipients by capability or a list of users.
   * **Slack**: paste the URL of an incoming webhook (Slack app > *Incoming Webhooks* > *Add New Webhook*), which
     starts with ``https://hooks.slack.com/``. The URL is a secret: it is stored encrypted, never shown again (the
     form shows only ``https://hooks.slack.com/services/••••``) and removed from error messages. When editing the
     channel, leave the field empty to keep it or paste a new one to change it. Each alert is one message, in
     mrkdwn, with an emoji of the severity, the title, the source, the body, the repetitions and the link; a digest
     is one message grouped by source and category, cut at the Slack limit with "and N more" and a link to the hub.
     HTTP 429 and 5xx are retried (respecting ``Retry-After``, up to one hour); 400, 403, 404 and 410 mean a wrong or
     revoked webhook and fail at once. The request goes through Moodle's HTTP client, with its proxy and blocked
     hosts settings.
2. **Rules**: which alerts (source, category, minimum severity) go to which channel, and when (immediately, daily or
   weekly digest).
3. **Message processors**: in *Site administration > Messaging > Notification settings*, enable and lock Telegram or
   another processor only for the alert types of the hub.
4. **Overview**: processors per alert type, e-mail blocked (``$CFG->noemailever``), deliveries and recent failures.
