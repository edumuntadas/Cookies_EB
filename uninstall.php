<?php
/**
 * Desinstal·lació: esborra la configuració.
 *
 * @package Cookies_EB
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'cookieseb_settings' );
