<?php
/**
 * Anàlisi bàsica: busca serveis coneguts a l'HTML d'algunes pàgines del lloc.
 *
 * Només informa. No executa cap codi ni veu el que es carrega des del navegador
 * (per exemple, el que afegeix Google Tag Manager).
 *
 * @package Cookies_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Cookies_EB_Scanner
 */
class Cookies_EB_Scanner {

	const MAX_PAGES  = 10;
	const MAX_SECONDS = 30;

	/**
	 * Serveis coneguts: nom => categoria suggerida i patró.
	 *
	 * @return array
	 */
	private static function services() {
		return array(
			'Google Analytics'          => array( 'Analítiques', '~gtag/js\?id=(G|UA)-|google-analytics\.com/(analytics|ga)\.js|[\'"](G-[A-Z0-9]{6,}|UA-\d+-\d+)[\'"]~' ),
			'Google Tag Manager'        => array( 'Depèn del que carregui', '~googletagmanager\.com/(gtm\.js|ns\.html)|[\'"]GTM-[A-Z0-9]{4,}[\'"]~' ),
			'Google Ads'                => array( 'Màrqueting', '~gtag/js\?id=AW-|googleadservices\.com|googlesyndication\.com|[\'"]AW-\d+~' ),
			'Meta (Facebook) Pixel'     => array( 'Màrqueting', '~fbevents\.js|fbq\(\s*[\'"]init|facebook\.com/tr\?~' ),
			'Matomo'                    => array( 'Analítiques', '~(matomo|piwik)\.(js|php)~' ),
			'Hotjar'                    => array( 'Analítiques', '~static\.hotjar\.com~' ),
			'Microsoft Clarity'         => array( 'Analítiques', '~clarity\.ms/tag~' ),
			'Estadístiques de Jetpack'  => array( 'Analítiques', '~stats\.wp\.com/[es]-~' ),
			'LinkedIn Insight'          => array( 'Màrqueting', '~snap\.licdn\.com~' ),
			'TikTok Pixel'              => array( 'Màrqueting', '~analytics\.tiktok\.com~' ),
			'X (Twitter)'               => array( 'Màrqueting', '~static\.ads-twitter\.com|platform\.twitter\.com~' ),
			'YouTube'                   => array( 'Màrqueting', '~youtube(-nocookie)?\.com/(embed|iframe_api)~' ),
			'Vimeo'                     => array( 'Màrqueting', '~player\.vimeo\.com~' ),
			'Google Maps'               => array( 'Màrqueting', '~google\.[a-z.]+/maps|maps\.google\.|maps\.googleapis\.com~' ),
			'Contingut de Facebook o Instagram' => array( 'Màrqueting', '~facebook\.com/plugins|connect\.facebook\.net/[^/]+/sdk\.js|instagram\.com/(embed|[^"\']*/embed)~' ),
			'Google reCAPTCHA'          => array( 'Revisa-ho: pot ser necessari', '~(google|gstatic)\.com/recaptcha|recaptcha\.net~' ),
		);
	}

	/**
	 * Analitza l'HTML d'una pàgina.
	 *
	 * @param string $html HTML.
	 * @param string $host Domini del lloc.
	 * @return array Llista 'found' (clau => dades) i 'plugins'.
	 */
	public static function analyze( $html, $host ) {
		$found   = array();
		$plugins = array();

		$markers = array(
			'Site Kit by Google' => '~google-site-kit|Site Kit by Google|googlesitekit~i',
			'MonsterInsights'    => '~monsterinsights~i',
			'GTM4WP'             => '~gtm4wp|duracelltomi~i',
			'PixelYourSite'      => '~pixelyoursite|pys-~i',
			'Jetpack'            => '~stats\.wp\.com~',
		);
		foreach ( $markers as $name => $pattern ) {
			if ( preg_match( $pattern, $html ) ) {
				$plugins[] = $name;
			}
		}

		// El que ja bloqueja Cookies_EB es marca a part.
		$blocked = '';
		$take    = function ( $match ) use ( &$blocked ) {
			$blocked .= $match[0] . "\n";
			return '';
		};
		$html = preg_replace_callback( '~<template\b[^>]*data-cookies-eb=.*?</template>~is', $take, $html );
		$html = preg_replace_callback( '~<script\b[^>]*data-cookies-eb=[^>]*>.*?</script>~is', $take, (string) $html );
		$html = preg_replace_callback( '~<iframe\b[^>]*data-cookies-eb-src=[^>]*>~is', $take, (string) $html );
		$html = preg_replace( '~<!--.*?-->~s', '', (string) $html );

		foreach ( array( 'loose' => (string) $html, 'blocked' => $blocked ) as $state => $part ) {
			// Només scripts, iframes i imatges: un enllaç normal no carrega res.
			preg_match_all( '~<script\b[^>]*>.*?</script>|<(?:iframe|img)\b[^>]*>~is', $part, $matches );
			foreach ( $matches[0] as $element ) {
				$element = str_replace( '\/', '/', $element );
				$known   = false;
				foreach ( self::services() as $name => $service ) {
					if ( preg_match( $service[1], $element ) ) {
						$known                        = true;
						$found[ $name . '|' . $state ] = array(
							'name'     => $name,
							'category' => $service[0],
							'blocked'  => 'blocked' === $state,
						);
					}
				}

				// Scripts i iframes externs que no són a la llista.
				if ( $known || 'blocked' === $state || ! preg_match( '~^<(script|iframe)\b[^>]*?\s(?:data-)?src=["\'](?:https?:)?//([^/"\'?#:]+)~i', $element, $m ) ) {
					continue;
				}
				$other = strtolower( $m[2] );
				if ( $other !== strtolower( $host ) && 's.w.org' !== $other ) {
					$found[ $other . '|loose' ] = array(
						'name'     => $other,
						'category' => 'Desconegut: revisa què és',
						'blocked'  => false,
					);
				}
			}
		}

		return array(
			'found'   => $found,
			'plugins' => $plugins,
		);
	}

	/**
	 * Pàgines a analitzar: la portada i els continguts publicats més recents.
	 *
	 * @return array
	 */
	private static function urls() {
		$urls  = array( home_url( '/' ) );
		$posts = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => self::MAX_PAGES - 1,
				'orderby'        => 'modified',
			)
		);
		foreach ( $posts as $post ) {
			$urls[] = get_permalink( $post );
		}
		return array_values( array_unique( $urls ) );
	}

	/**
	 * Descarrega les pàgines com un visitant i ajunta els resultats.
	 *
	 * @return array
	 */
	public static function run() {
		$host   = wp_parse_url( home_url(), PHP_URL_HOST );
		$start  = time();
		$report = array(
			'pages'   => array(),
			'errors'  => array(),
			'found'   => array(),
			'plugins' => array(),
		);

		foreach ( self::urls() as $url ) {
			if ( time() - $start >= self::MAX_SECONDS ) {
				break;
			}
			// El paràmetre evita rebre una còpia antiga de la memòria cau.
			$response = wp_safe_remote_get( add_query_arg( 'cookies_eb_scan', $start, $url ), array( 'timeout' => 8 ) );
			$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
			if ( 200 !== $code ) {
				$report['errors'][ $url ] = is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . $code;
				continue;
			}
			$report['pages'][] = $url;

			$page              = self::analyze( wp_remote_retrieve_body( $response ), $host );
			$report['plugins'] = array_values( array_unique( array_merge( $report['plugins'], $page['plugins'] ) ) );
			foreach ( $page['found'] as $key => $item ) {
				if ( ! isset( $report['found'][ $key ] ) ) {
					$report['found'][ $key ] = $item + array( 'urls' => array() );
				}
				$report['found'][ $key ]['urls'][] = $url;
			}
		}

		return $report;
	}
}
