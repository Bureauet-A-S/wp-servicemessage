<?php
/**
 * Plugin Name: WP Service Message
 * Description: En personlig servicebesked i WordPress med dato for seneste vedligeholdelse og et nøglebeskyttet REST-endpoint.
 * Version: 1.3.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Per Nielsen Tikær
 * Author URI: https://bureauet.dk/
 * Plugin URI: https://bureauet.dk/
 * License: GPL-2.0-or-later
 * Text Domain: wp-servicemessage
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSM_VERSION', '1.3.0' );
define( 'WPSM_REQUIRES_WP', '6.2' );
define( 'WPSM_REQUIRES_PHP', '7.4' );
define( 'WPSM_TESTED_WP', '7.2' );
define( 'WPSM_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-service-message.php';
require_once __DIR__ . '/includes/class-github-updater.php';
require_once __DIR__ . '/includes/class-admin.php';

add_action( 'plugins_loaded', static function () {
    WPSM_Service_Message::maybe_migrate();
    $service = new WPSM_Service_Message();
    $service->register();
    $updater = new WPSM_GitHub_Updater();
    $updater->register();
    ( new WPSM_Admin( $service, $updater ) )->register();
} );
