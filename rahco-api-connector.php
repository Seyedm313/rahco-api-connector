<?php
/**
 * Plugin Name:       Rahco API Connector
 * Description:       Connects WordPress to an external API service: signed outbound requests with retry, an inbound webhook endpoint with HMAC verification, a settings screen, and a REST route other systems can call.
 * Version:           1.0.0
 * Author:            Dr Seyed Mahdi Hosseini (Rah Rayan Pajooh)
 * Author URI:        https://drseyedmahdi.ir
 * License:           GPL-2.0-or-later
 * Text Domain:       rahco-api-connector
 * Requires at least: 6.0
 * Requires PHP:      8.0
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('RAHCO_API_CONNECTOR_VERSION', '1.0.0');
define('RAHCO_API_CONNECTOR_DIR', plugin_dir_path(__FILE__));

require_once RAHCO_API_CONNECTOR_DIR . 'includes/class-settings.php';
require_once RAHCO_API_CONNECTOR_DIR . 'includes/class-api-client.php';
require_once RAHCO_API_CONNECTOR_DIR . 'includes/class-webhook-controller.php';
require_once RAHCO_API_CONNECTOR_DIR . 'includes/class-plugin.php';

register_activation_hook(__FILE__, ['Rahco\\ApiConnector\\Plugin', 'activate']);
register_deactivation_hook(__FILE__, ['Rahco\\ApiConnector\\Plugin', 'deactivate']);

add_action('plugins_loaded', static function (): void {
    (new Rahco\ApiConnector\Plugin())->run();
});
