<?php
/**
 * Outbound API client: signed requests, bounded retry with backoff,
 * and WP_Error-based failure reporting.
 *
 * @package Rahco\ApiConnector
 */

declare(strict_types=1);

namespace Rahco\ApiConnector;

use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

final class Api_Client
{
    private const MAX_ATTEMPTS = 3;
    private const TIMEOUT_SECONDS = 15;

    /**
     * Send a signed JSON request to the configured API service.
     *
     * Retries only on transport errors and 5xx responses; 4xx responses
     * are returned immediately because retrying them cannot help.
     *
     * @param string               $path    Path relative to the base URL, e.g. "/v1/inquiries".
     * @param array<string, mixed> $payload JSON-encodable payload.
     * @return array<string, mixed>|WP_Error Decoded response body, or WP_Error on failure.
     */
    public function post(string $path, array $payload)
    {
        if (!Settings::is_configured()) {
            return new WP_Error(
                'rahco_not_configured',
                __('API connector is not configured yet.', 'rahco-api-connector')
            );
        }

        $url  = trailingslashit(Settings::get('base_url')) . ltrim($path, '/');
        $body = wp_json_encode($payload);

        if ($body === false) {
            return new WP_Error('rahco_encode_failed', __('Could not encode request payload.', 'rahco-api-connector'));
        }

        $last_error = null;

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $response = wp_remote_post($url, [
                'timeout' => self::TIMEOUT_SECONDS,
                'headers' => [
                    'Content-Type'    => 'application/json',
                    'Accept'          => 'application/json',
                    'X-Api-Key'       => Settings::get('api_key'),
                    'X-Signature'     => $this->sign($body),
                    'Idempotency-Key' => $this->idempotency_key($path, $body),
                ],
                'body' => $body,
            ]);

            if (is_wp_error($response)) {
                $last_error = $response;
            } else {
                $status = (int) wp_remote_retrieve_response_code($response);

                if ($status >= 200 && $status < 300) {
                    $decoded = json_decode((string) wp_remote_retrieve_body($response), true);

                    return is_array($decoded) ? $decoded : [];
                }

                if ($status < 500) {
                    return new WP_Error(
                        'rahco_api_rejected',
                        sprintf(
                            /* translators: %d: HTTP status code. */
                            __('API service rejected the request (HTTP %d).', 'rahco-api-connector'),
                            $status
                        ),
                        ['status' => $status]
                    );
                }

                $last_error = new WP_Error(
                    'rahco_api_unavailable',
                    sprintf(
                        /* translators: %d: HTTP status code. */
                        __('API service unavailable (HTTP %d).', 'rahco-api-connector'),
                        $status
                    ),
                    ['status' => $status]
                );
            }

            if ($attempt < self::MAX_ATTEMPTS) {
                // Short exponential backoff: 1s, then 2s.
                sleep($attempt);
            }
        }

        return $last_error ?? new WP_Error('rahco_api_failed', __('API request failed.', 'rahco-api-connector'));
    }

    /**
     * HMAC-SHA256 signature of the raw body, keyed with the API key.
     */
    private function sign(string $body): string
    {
        return hash_hmac('sha256', $body, Settings::get('api_key'));
    }

    /**
     * Stable key per logical request so retries never double-submit.
     */
    private function idempotency_key(string $path, string $body): string
    {
        return hash('sha256', $path . '|' . $body);
    }
}
