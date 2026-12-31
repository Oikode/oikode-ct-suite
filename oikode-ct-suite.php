<?php
/**
 * Plugin Name:       Oikode ChurchTools Suite
 * Plugin URI:        https://github.com/Oikode/oikode-ct-suite
 * Description:       Suite zur Anbindung an ChurchTools APIs – Kalender, Termine, Dienste und mehr.
 * Version:           1.2.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Kai Naumann / Oikode
 * Author URI:        https://oikode.de
 * License:           GPL v3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       oikode-ct-suite
 * Domain Path:       /languages
 * Update URI:        https://github.com/Oikode/oikode-ct-suite/releases/latest/download/oikode-ct-suite.zip
 *
 * Hinweis: Der Code dieses Plugins wurde mit Hilfe von Künstlicher
 * Intelligenz (KI) erstellt und wird vor dem Produktiveinsatz geprüft.
 */

defined( 'ABSPATH' ) || exit;

define( 'OKCTS_VERSION', '1.2.0.0' );
define( 'OKCTS_FILE', __FILE__ );
define( 'OKCTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'OKCTS_URL', plugin_dir_url( __FILE__ ) );
define( 'OKCTS_BASENAME', plugin_basename( __FILE__ ) );

require_once OKCTS_DIR . 'includes/autoload.php';
require_once OKCTS_DIR . 'includes/ok-ctsuite-api.php';

register_activation_hook( __FILE__, [ Oikode\CtSuite\Activator::class, 'activate' ] );
register_activation_hook( __FILE__, [ Oikode\CtSuite\Cron::class, 'activate' ] );
register_activation_hook( __FILE__, [ Oikode\CtSuite\Telemetry::class, 'on_activate' ] );
register_deactivation_hook( __FILE__, [ Oikode\CtSuite\Cron::class, 'deactivate' ] );

add_action( 'plugins_loaded', function () {
	load_plugin_textdomain( 'oikode-ct-suite', false, dirname( OKCTS_BASENAME ) . '/languages' );
	Oikode\CtSuite\Activator::maybe_upgrade();
	Oikode\CtSuite\Migration\Migrations::maybe_run();
	Oikode\CtSuite\Telemetry::instance()->maybe_ping();
	Oikode\CtSuite\Telemetry::instance()->admin_hooks();
	Oikode\CtSuite\Loader::instance()->run();
} );
