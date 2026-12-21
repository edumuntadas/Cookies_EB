<?php
/**
 * Assistent de configuració pas a pas.
 *
 * @package Cookies_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Cookies_EB_Wizard
 */
class Cookies_EB_Wizard {

	const STEPS = array( 1 => 'Anàlisi', 2 => 'Els teus serveis', 3 => 'Codis antics', 4 => 'Política i aspecte', 5 => 'Comprovació' );

	/**
	 * Serveis que l'assistent sap configurar.
	 *
	 * @return array
	 */
	public static function services() {
		return array(
			'ga'    => array(
				'label'    => 'Google Analytics',
				'example'  => 'G-XXXXXXX',
				'pattern'  => '/^G-[A-Z0-9]{4,20}$/',
				'category' => 'analytics',
				'cookies'  => array( '_ga', '_ga_*', '_gid', '_gat*' ),
			),
			'ads'   => array(
				'label'    => 'Google Ads',
				'example'  => 'AW-123456789',
				'pattern'  => '/^AW-\d{6,20}$/',
				'category' => 'marketing',
				'cookies'  => array( '_gcl_*' ),
			),
			'pixel' => array(
				'label'    => 'Meta (Facebook) Pixel',
				'example'  => '123456789012345',
				'pattern'  => '/^\d{10,20}$/',
				'category' => 'marketing',
				'cookies'  => array( '_fbp', '_fbc' ),
			),
		);
	}

	/**
	 * Codi d'un servei. L'identificador ja ha d'estar validat.
	 *
	 * @param string $key Servei.
	 * @param string $id  Identificador.
	 * @return string
	 */
	public static function snippet( $key, $id ) {
		if ( 'pixel' === $key ) {
			$code = "<script>\n!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');\nfbq('init','{$id}');\nfbq('track','PageView');\n</script>";
		} else {
			$code = "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$id}\"></script>\n<script>\nwindow.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}\ngtag('js',new Date());\ngtag('config','{$id}');\n</script>";
		}
		return "<!-- cookies-eb:{$key}:{$id} -->\n{$code}\n<!-- /cookies-eb:{$key} -->";
	}

	/**
	 * Identificador que l'assistent va posar al codi, o buit.
	 *
	 * @param string $code Codi de la categoria.
	 * @param string $key  Servei.
	 * @return string
	 */
	public static function current_id( $code, $key ) {
		return preg_match( '~<!-- cookies-eb:' . $key . ':([A-Z0-9-]+) -->~', $code, $m ) ? $m[1] : '';
	}

	/**
	 * Aplica els identificadors sense tocar el codi enganxat a mà.
	 *
	 * @param array $settings Configuració actual.
	 * @param array $ids      Identificadors per servei.
	 * @return array 'settings' i 'messages'.
	 */
	public static function apply_ids( $settings, $ids ) {
		$messages = array();
		foreach ( self::services() as $key => $service ) {
			$field = $service['category'] . '_scripts';
			$id    = isset( $ids[ $key ] ) ? strtoupper( trim( (string) $ids[ $key ] ) ) : '';
			if ( '' !== $id && ! preg_match( $service['pattern'], $id ) ) {
				$messages[] = $service['label'] . ': l\'identificador no té el format esperat (' . $service['example'] . '). No s\'ha canviat res.';
				continue;
			}

			$rest = preg_replace( '~<!-- cookies-eb:' . $key . ':[A-Z0-9-]+ -->.*?<!-- /cookies-eb:' . $key . ' -->~s', '', $settings[ $field ] );
			$rest = trim( (string) $rest );
			if ( '' !== $id && false !== strpos( $rest, $id ) ) {
				$messages[] = $service['label'] . ': aquest identificador ja és al codi enganxat a mà, no s\'ha duplicat.';
			} elseif ( '' !== $id ) {
				$rest = trim( $rest . "\n" . self::snippet( $key, $id ) );

				$name              = $service['category'] . '_cookies';
				$list              = array_filter( array_map( 'trim', explode( ',', $settings[ $name ] ) ) );
				$settings[ $name ] = implode( ', ', array_unique( array_merge( $list, $service['cookies'] ) ) );
			}
			$settings[ $field ] = $rest;
		}
		return array(
			'settings' => $settings,
			'messages' => $messages,
		);
	}

	/**
	 * URL d'un pas.
	 *
	 * @param int $step Pas.
	 * @return string
	 */
	public static function url( $step ) {
		return admin_url( 'admin.php?page=cookies-eb-wizard&step=' . (int) $step );
	}

	/**
	 * Desa els passos 2 i 4.
	 */
	public static function handle() {
		if ( ! current_user_can( Cookies_EB_Admin::CAPABILITY ) ) {
			wp_die( 'No tens permís.' );
		}
		check_admin_referer( 'cookieseb_wizard' );

		$step     = isset( $_POST['step'] ) ? absint( $_POST['step'] ) : 0;
		$settings = Cookies_EB_Settings::get();
		$messages = array();

		if ( 2 === $step && current_user_can( 'unfiltered_html' ) ) {
			$ids = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['ids'] ) ) : array();

			$result   = self::apply_ids( $settings, $ids );
			$settings = $result['settings'];
			$messages = $result['messages'];
		} elseif ( 4 === $step ) {
			foreach ( array( 'policy_url', 'color', 'position' ) as $key ) {
				if ( isset( $_POST[ $key ] ) ) {
					$settings[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
				}
			}
		}

		// El sanejament registrat amb register_setting s'aplica en desar.
		update_option( Cookies_EB_Settings::OPTION, $settings );

		if ( $messages ) {
			set_transient( 'cookieseb_wizard_' . get_current_user_id(), $messages, MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( self::url( $messages ? $step : $step + 1 ) );
		exit;
	}

	/**
	 * Pinta el pas actual.
	 */
	public static function render() {
		if ( ! current_user_can( Cookies_EB_Admin::CAPABILITY ) ) {
			return;
		}
		$step     = isset( $_GET['step'] ) ? min( 5, max( 1, absint( $_GET['step'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$s        = Cookies_EB_Settings::get();
		$report   = get_transient( 'cookieseb_scan_' . get_current_user_id() );
		$messages = get_transient( 'cookieseb_wizard_' . get_current_user_id() );
		delete_transient( 'cookieseb_wizard_' . get_current_user_id() );
		require COOKIESEB_DIR . 'admin/wizard.php';
	}
}
