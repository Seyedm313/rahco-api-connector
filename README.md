# Rahco API Connector

A WordPress plugin that connects a site to an external API service — the same
integration pattern used in production modules for identity/inquiry and
SMS/OTP platforms: WordPress calls the service, and the service calls back.

## Features

- **Signed outbound requests** — every request carries an `X-Api-Key` header,
  an HMAC-SHA256 `X-Signature` of the raw body, and a stable
  `Idempotency-Key` so retries never double-submit.
- **Bounded retry with backoff** — transport errors and 5xx responses are
  retried up to 3 attempts; 4xx responses fail fast.
- **Inbound webhook endpoint** — `POST /wp-json/rahco/v1/webhook` verifies
  the `X-Rahco-Signature` header with a constant-time comparison, then fires
  the `rahco_api_connector_webhook` action for other code to consume.
- **Health route** — `GET /wp-json/rahco/v1/health`, restricted to
  administrators via `permission_callback`.
- **Settings screen** — Settings → Rahco API Connector, built on the
  Settings API with a dedicated sanitization callback.
- **Shortcode** — `[rahco_inquiry_form]` renders a nonce-protected form that
  submits an inquiry through the signed client.
- **Clean uninstall** — options are removed in `uninstall.php`.

## Architecture

```
rahco-api-connector.php        Bootstrap: constants, activation hooks
includes/
  class-plugin.php             Hook wiring, settings page, shortcode
  class-settings.php           Option storage + sanitization
  class-api-client.php         Outbound signed client with retry
  class-webhook-controller.php REST routes + HMAC verification
uninstall.php                  Option cleanup
tests/
  test-signature.php           Standalone signature/idempotency checks
```

Code follows WordPress standards: namespaced classes, capability checks,
nonces, escaping on output, sanitization on input, `WP_Error` for failures,
and i18n-ready strings.

## Usage

1. Install and activate the plugin.
2. Go to **Settings → Rahco API Connector** and enter the API base URL,
   API key, and webhook secret.
3. Add `[rahco_inquiry_form]` to any page.
4. Handle verified webhooks in your own code:

```php
add_action('rahco_api_connector_webhook', function (string $event, array $data): void {
    if ($event === 'inquiry.completed') {
        // Update local state from $data.
    }
}, 10, 2);
```

## Webhook signature

The external service signs the raw JSON body with the shared secret:

```
X-Rahco-Signature: sha256=<hex hmac_sha256(raw_body, webhook_secret)>
```

## Requirements

- WordPress 6.0+
- PHP 8.0+

## Author

Dr Seyed Mahdi Hosseini — Rah Rayan Pajooh (Rahco)
https://drseyedmahdi.ir · https://rahco.ir
