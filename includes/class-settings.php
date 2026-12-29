<?php
/**
 * Settings storage and sanitization.
 *
 * @package Rahco\ApiConnector
 */

declare(strict_types=1);

namespace Rahco\ApiConnector;

if (!defined('ABSPATH')) {
    exit;
}

final class Settings
{
    public const OPTION_KEY = 'rahco_api_connector_settings';

    /**
     * @return array{base_url: string, api_key: string, webhook_secret: string}
     */
    public static function all(): array
    {
        $defaults = [
            'base_url'       => '',
            'api_key'        => '',
            'webhook_secret' => '',
        ];

        $stored = get_option(self::OPTION_KEY, []);

        return array_merge($defaults, is_array($stored) ? $stored : []);
    }

    public static function get(string $key): string
    {
        $settings = self::all();

        return isset($settings[$key]) ? (string) $settings[$key] : '';
    }

    /**
     * Sanitize callback for register_setting().
     *
     * @param mixed $input Raw input from the settings form.
     * @return array{base_url: string, api_key: string, webhook_secret: string}
     */
    public static function sanitize($input): array
    {
        $input = is_array($input) ? $input : [];

        return [
            'base_url'       => isset($input['base_url']) ? esc_url_raw((string) $input['base_url']) : '',
            'api_key'        => isset($input['api_key']) ? sanitize_text_field((string) $input['api_key']) : '',
            'webhook_secret' => isset($input['webhook_secret']) ? sanitize_text_field((string) $input['webhook_secret']) : '',
        ];
    }

    public static function is_configured(): bool
    {
        return self::get('base_url') !== '' && self::get('api_key') !== '';
    }
}
