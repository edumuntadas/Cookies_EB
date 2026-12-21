<?php
/**
 * Configuració: valors per defecte i sanejament.
 *
 * @package Cookies_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Cookies_EB_Settings
 */
class Cookies_EB_Settings {

	const OPTION = 'cookieseb_settings';

	/** Categories opcionals (les necessàries són sempre actives). */
	const CATEGORIES = array( 'analytics', 'marketing' );

	/**
	 * Valors per defecte.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'title'             => 'Aquesta web fa servir cookies',
			'text'              => 'Fem servir cookies necessàries perquè la web funcioni i, només si les acceptes, cookies d\'analítica i de màrqueting. Pots canviar la teva decisió quan vulguis.',
			'policy_url'        => '',
			'policy_label'      => 'Política de cookies',
			'accept_label'      => 'Acceptar',
			'reject_label'      => 'Rebutjar',
			'config_label'      => 'Configurar',
			'save_label'        => 'Desar la selecció',
			'reopen_label'      => 'Cookies',
			'necessary_title'   => 'Necessàries',
			'necessary_desc'    => 'Imprescindibles perquè la web funcioni. Sempre actives.',
			'analytics_title'   => 'Analítiques',
			'analytics_desc'    => 'Ens ajuden a saber com es fa servir la web.',
			'marketing_title'   => 'Màrqueting',
			'marketing_desc'    => 'Serveixen per mostrar publicitat i mesurar-ne els resultats.',
			'analytics_scripts' => '',
			'marketing_scripts' => '',
			'analytics_cookies' => '_ga, _ga_*, _gid, _gat*',
			'marketing_cookies' => '_fbp, _fbc, _gcl_*',
			'days'              => 180,
			'position'          => 'bottom',
			'color'             => '#1d4ed8',
			'floating'          => 1,
			'button_image'      => '',
			'version'           => 1,
		);
	}

	/**
	 * Configuració actual amb els valors per defecte.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Sanejament abans de guardar.
	 *
	 * @param array $input Dades del formulari.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$current  = self::get();
		$defaults = self::defaults();
		$out      = array();

		$texts = array( 'title', 'policy_label', 'accept_label', 'reject_label', 'config_label', 'save_label', 'reopen_label', 'necessary_title', 'analytics_title', 'marketing_title' );
		foreach ( $texts as $key ) {
			$value       = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : '';
			$out[ $key ] = '' !== $value ? $value : $defaults[ $key ];
		}

		foreach ( array( 'text', 'necessary_desc', 'analytics_desc', 'marketing_desc' ) as $key ) {
			$value       = isset( $input[ $key ] ) ? sanitize_textarea_field( $input[ $key ] ) : '';
			$out[ $key ] = '' !== $value ? $value : $defaults[ $key ];
		}

		$out['policy_url'] = isset( $input['policy_url'] ) ? esc_url_raw( $input['policy_url'] ) : '';

		foreach ( self::CATEGORIES as $cat ) {
			// Codi sense filtrar: només qui té permís per publicar HTML lliure.
			$key         = $cat . '_scripts';
			$out[ $key ] = $current[ $key ];
			if ( isset( $input[ $key ] ) && current_user_can( 'unfiltered_html' ) ) {
				$out[ $key ] = trim( str_replace( "\r\n", "\n", $input[ $key ] ) );
			}

			$key         = $cat . '_cookies';
			$out[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : '';
		}

		$days        = isset( $input['days'] ) ? absint( $input['days'] ) : 180;
		$out['days'] = min( 730, max( 1, $days ) );

		$out['position'] = isset( $input['position'] ) && 'center' === $input['position'] ? 'center' : 'bottom';
		$color           = isset( $input['color'] ) ? sanitize_hex_color( $input['color'] ) : '';
		$out['color']    = $color ? $color : $defaults['color'];
		$out['floating'] = empty( $input['floating'] ) ? 0 : 1;

		$out['button_image'] = isset( $input['button_image'] ) ? esc_url_raw( $input['button_image'] ) : '';

		// Es torna a demanar el consentiment si canvia el codi o si es força.
		$changed = ! empty( $input['reask'] );
		foreach ( self::CATEGORIES as $cat ) {
			if ( $out[ $cat . '_scripts' ] !== $current[ $cat . '_scripts' ] ) {
				$changed = true;
			}
		}
		$out['version'] = (int) $current['version'] + ( $changed ? 1 : 0 );

		return $out;
	}
}
