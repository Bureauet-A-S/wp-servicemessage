<?php
/**
 * Plugin Name: Servicebesked
 * Description: En personlig servicebesked i WordPress med dato for seneste vedligeholdelse og et nøglebeskyttet REST-endpoint.
 * Version: 1.2.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Per Nielsen Tikær
 * License: GPL-2.0-or-later
 * Text Domain: wp-message
 */

defined( 'ABSPATH' ) || exit;

define( 'WPM_VERSION', '1.2.0' );
define( 'WPM_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-service-message.php';
require_once __DIR__ . '/includes/class-github-updater.php';
require_once __DIR__ . '/includes/class-admin.php';

add_action( 'plugins_loaded', static function () {
    $service = new WPM_Service_Message();
    $service->register();
    $updater = new WPM_GitHub_Updater();
    $updater->register();
    ( new WPM_Admin( $service, $updater ) )->register();
} );
