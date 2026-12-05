<?php
/**
 * Plugin Name:       Melanie Mattsson Sajtassistent
 * Plugin URI:        https://wordpress.org/plugins/melanie-mattsson-sajtassistent/
 * Description:       A plain-language site assistant for small businesses: a health check with a score, one-click security and speed fixes, and a GDPR check for common privacy pitfalls.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Melanie Mattsson
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       melanie-mattsson-sajtassistent
 * Domain Path:       /languages
 *
 * @package Sajtassistent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SAJTA_VERSION', '1.0.0' );
define( 'SAJTA_FILE', __FILE__ );
define( 'SAJTA_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAJTA_URL', plugin_dir_url( __FILE__ ) );

require_once SAJTA_DIR . 'includes/class-sajta-settings.php';
require_once SAJTA_DIR . 'includes/class-sajta-tweaks.php';
require_once SAJTA_DIR . 'includes/class-sajta-login-limiter.php';
require_once SAJTA_DIR . 'includes/class-sajta-cleanup.php';
require_once SAJTA_DIR . 'includes/class-sajta-scanner.php';
require_once SAJTA_DIR . 'includes/class-sajta-checks.php';
require_once SAJTA_DIR . 'includes/class-sajta-admin.php';

/**
 * Load the Swedish translation bundled with the plugin. The plugin is made
 * for Swedish small businesses, so Swedish must work from day one, before a
 * language pack exists on translate.wordpress.org. Language packs from
 * translate.wordpress.org still take priority when they exist.
 */
function sajta_load_textdomain() {
	load_plugin_textdomain( 'melanie-mattsson-sajtassistent', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'sajta_load_textdomain' );

Sajta_Tweaks::init();
Sajta_Login_Limiter::init();

if ( is_admin() ) {
	Sajta_Admin::init();
}

register_activation_hook( __FILE__, array( 'Sajta_Settings', 'activate' ) );
