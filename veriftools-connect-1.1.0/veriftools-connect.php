<?php
/**
 * Plugin Name: VerifTools Connect
 * Description: The official API bridge to connect your WordPress site to the VerifTools Document AI Engine securely.
 * Version: 1.1.0
 * Author: VerifTools
 * Text Domain: veriftools-connect
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

define( 'VTC_VERSION', '1.0.0' );
define( 'VTC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'VTC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'VTC_API_BASE_URL', 'https://veriftools.bz/wp-json/engine/v1' );

require_once VTC_PLUGIN_DIR . 'plugin-update-checker/plugin-update-checker.php';

require_once VTC_PLUGIN_DIR . 'includes/class-vtc-api-proxy.php';
require_once VTC_PLUGIN_DIR . 'admin/class-vtc-settings.php';
require_once VTC_PLUGIN_DIR . 'includes/class-vtc-shortcodes.php';
require_once VTC_PLUGIN_DIR . 'includes/class-vtc-woo-sync.php';

class VerifTools_Connect {
    public function __construct() {
        if ( is_admin() ) {
            new VTC_Settings();
        }
        new VTC_API_Proxy();
        new VTC_Shortcodes();
        new VTC_Woo_Sync();
        
        $this->init_update_checker();
    }

    private function init_update_checker() {
        $myUpdateChecker = PucFactory::buildUpdateChecker(
            'https://veriftools.bz/updates/veriftools-connect.json',
            __FILE__, 
            'veriftools-connect'
        );
    }
}

add_action( 'plugins_loaded', function() {
    new VerifTools_Connect();
});