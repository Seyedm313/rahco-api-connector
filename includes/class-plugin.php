<?php
/**
 * Plugin wiring: hooks, settings screen, shortcode.
 *
 * @package Rahco\ApiConnector
 */

declare(strict_types=1);

namespace Rahco\ApiConnector;

if (!defined('ABSPATH')) {
    exit;
}

final class Plugin
{
    public function run(): void
    {
        add_action('rest_api_init', [new Webhook_Controller(), 'register_routes']);
        add_action('admin_menu', [$this, 'register_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_shortcode('rahco_inquiry_form', [$this, 'render_inquiry_form']);
    }

    public static function activate(): void
    {
        if (get_option(Settings::OPTION_KEY) === false) {
            add_option(Settings::OPTION_KEY, [
                'base_url'       => '',
                'api_key'        => '',
                'webhook_secret' => '',
            ]);
        }
    }

    public static function deactivate(): void
    {
        // Settings are intentionally kept on deactivation;
        // uninstall.php removes them.
    }

    public function register_settings(): void
    {
        register_setting('rahco_api_connector', Settings::OPTION_KEY, [
            'type'              => 'array',
            'sanitize_callback' => [Settings::class, 'sanitize'],
            'default'           => [],
        ]);
    }

    public function register_settings_page(): void
    {
        add_options_page(
            __('Rahco API Connector', 'rahco-api-connector'),
            __('Rahco API Connector', 'rahco-api-connector'),
            'manage_options',
            'rahco-api-connector',
            [$this, 'render_settings_page']
        );
    }

    public function render_settings_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $settings = Settings::all();
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('Rahco API Connector', 'rahco-api-connector'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('rahco_api_connector'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="rahco-base-url"><?php echo esc_html__('API base URL', 'rahco-api-connector'); ?></label>
                        </th>
                        <td>
                            <input type="url" class="regular-text" id="rahco-base-url"
                                   name="<?php echo esc_attr(Settings::OPTION_KEY); ?>[base_url]"
                                   value="<?php echo esc_attr($settings['base_url']); ?>"
                                   placeholder="https://api.example.com">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="rahco-api-key"><?php echo esc_html__('API key', 'rahco-api-connector'); ?></label>
                        </th>
                        <td>
                            <input type="password" class="regular-text" id="rahco-api-key" autocomplete="off"
                                   name="<?php echo esc_attr(Settings::OPTION_KEY); ?>[api_key]"
                                   value="<?php echo esc_attr($settings['api_key']); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="rahco-webhook-secret"><?php echo esc_html__('Webhook secret', 'rahco-api-connector'); ?></label>
                        </th>
                        <td>
                            <input type="password" class="regular-text" id="rahco-webhook-secret" autocomplete="off"
                                   name="<?php echo esc_attr(Settings::OPTION_KEY); ?>[webhook_secret]"
                                   value="<?php echo esc_attr($settings['webhook_secret']); ?>">
                            <p class="description">
                                <?php
                                echo esc_html__(
                                    'Used to verify the X-Rahco-Signature header on incoming webhooks.',
                                    'rahco-api-connector'
                                );
                                ?>
                            </p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * [rahco_inquiry_form] — minimal front-end form that submits an
     * inquiry to the external API through the signed client.
     *
     * @param array<string, string>|string $atts Shortcode attributes.
     */
    public function render_inquiry_form($atts): string
    {
        if (!Settings::is_configured()) {
            return '';
        }

        $result_html = '';

        if (
            isset($_POST['rahco_inquiry_nonce'], $_POST['rahco_reference'])
            && wp_verify_nonce(
                sanitize_text_field(wp_unslash((string) $_POST['rahco_inquiry_nonce'])),
                'rahco_inquiry'
            )
        ) {
            $reference = sanitize_text_field(wp_unslash((string) $_POST['rahco_reference']));
            $response  = (new Api_Client())->post('/v1/inquiries', ['reference' => $reference]);

            if (is_wp_error($response)) {
                $result_html = '<p class="rahco-error">' . esc_html($response->get_error_message()) . '</p>';
            } else {
                $result_html = '<p class="rahco-success">'
                    . esc_html__('Inquiry submitted successfully.', 'rahco-api-connector')
                    . '</p>';
            }
        }

        ob_start();
        ?>
        <?php echo $result_html; // phpcs:ignore WordPress.Security.EscapeOutput -- built with esc_html above. ?>
        <form method="post" class="rahco-inquiry-form">
            <?php wp_nonce_field('rahco_inquiry', 'rahco_inquiry_nonce'); ?>
            <label>
                <?php echo esc_html__('Reference number', 'rahco-api-connector'); ?>
                <input type="text" name="rahco_reference" required>
            </label>
            <button type="submit"><?php echo esc_html__('Submit inquiry', 'rahco-api-connector'); ?></button>
        </form>
        <?php

        return (string) ob_get_clean();
    }
}
