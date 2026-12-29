<?php
/**
 * Inbound webhook endpoint with HMAC signature verification.
 *
 * Route: POST /wp-json/rahco/v1/webhook
 * Header: X-Rahco-Signature: sha256=<hex hmac of the raw body>
 *
 * @package Rahco\ApiConnector
 */

declare(strict_types=1);

namespace Rahco\ApiConnector;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

if (!defined('ABSPATH')) {
    exit;
}

final class Webhook_Controller
{
    public function register_routes(): void
    {
        register_rest_route('rahco/v1', '/webhook', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle'],
            // Authentication is the HMAC signature checked in handle();
            // the route itself must stay reachable for the external service.
            'permission_callback' => '__return_true',
            'args'                => [
                'event' => [
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);

        register_rest_route('rahco/v1', '/health', [
            'methods'             => 'GET',
            'callback'            => [$this, 'health'],
            'permission_callback' => static function (): bool {
                return current_user_can('manage_options');
            },
        ]);
    }

    /**
     * @return WP_REST_Response|WP_Error
     */
    public function handle(WP_REST_Request $request)
    {
        $secret = Settings::get('webhook_secret');

        if ($secret === '') {
            return new WP_Error('rahco_no_secret', 'Webhook secret is not configured.', ['status' => 503]);
        }

        $signature = (string) $request->get_header('x-rahco-signature');
        $expected  = 'sha256=' . hash_hmac('sha256', (string) $request->get_body(), $secret);

        // Constant-time comparison: never leak how much of the signature matched.
        if (!hash_equals($expected, $signature)) {
            return new WP_Error('rahco_bad_signature', 'Invalid webhook signature.', ['status' => 401]);
        }

        $event = (string) $request->get_param('event');
        $data  = $request->get_json_params();

        /**
         * Fires for every verified webhook event.
         *
         * @param string               $event Event name, e.g. "inquiry.completed".
         * @param array<string, mixed> $data  Decoded JSON payload.
         */
        do_action('rahco_api_connector_webhook', $event, is_array($data) ? $data : []);

        return new WP_REST_Response(['received' => true, 'event' => $event], 200);
    }

    public function health(): WP_REST_Response
    {
        return new WP_REST_Response([
            'configured' => Settings::is_configured(),
            'version'    => RAHCO_API_CONNECTOR_VERSION,
        ], 200);
    }
}
