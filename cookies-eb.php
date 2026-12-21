<?php
/**
 * Plugin Name:       Cookies_EB
 * Plugin URI:        https://github.com/edumuntadas/Cookies_EB
 * Description:       Bàner de cookies senzill: bloqueja els scripts d'analítica i màrqueting fins que el visitant els accepta.
 * Version:           1.3.1
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            EB
 * Author URI:        https://elisabetblanch.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cookies-eb
 *
 * @package Cookies_EB
 */

defined( 'ABSPATH' ) || exit;

define( 'COOKIESEB_VERSION', '1.3.1' );
define( 'COOKIESEB_FILE', __FILE__ );
define( 'COOKIESEB_DIR', plugin_dir_path( __FILE__ ) );
define( 'COOKIESEB_URL', plugin_dir_url( __FILE__ ) );

// Carrega l'autoload de Composer (actualitzacions) si existeix.
if ( file_exists( COOKIESEB_DIR . 'vendor/autoload.php' ) ) {
	require_once COOKIESEB_DIR . 'vendor/autoload.php';
}

require_once COOKIESEB_DIR . 'includes/class-settings.php';
require_once COOKIESEB_DIR . 'includes/class-updater.php';
require_once COOKIESEB_DIR . 'includes/class-scanner.php';
require_once COOKIESEB_DIR . 'includes/class-frontend.php';

if ( is_admin() ) {
	require_once COOKIESEB_DIR . 'admin/class-admin.php';
	require_once COOKIESEB_DIR . 'admin/class-wizard.php';
}

/**
 * Arrenca el plugin.
 */
function cookieseb_init() {
	new Cookies_EB_Frontend();
	new Cookies_EB_Updater();
	if ( is_admin() ) {
		new Cookies_EB_Admin();
	}
}
add_action( 'plugins_loaded', 'cookieseb_init' );
