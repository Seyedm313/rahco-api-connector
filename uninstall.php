<?php
/**
 * Uninstall cleanup: remove plugin options.
 *
 * @package Rahco\ApiConnector
 */

declare(strict_types=1);

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('rahco_api_connector_settings');
