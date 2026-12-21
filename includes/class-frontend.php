<?php
/**
 * Part pública: bàner, scripts bloquejats i shortcode.
 *
 * L'HTML és idèntic per a tots els visitants (compatible amb la memòria cau);
 * només el JavaScript llegeix el consentiment i decideix.
 *
 * @package Cookies_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Cookies_EB_Frontend
 */
class Cookies_EB_Frontend {

	/**
	 * Registra els hooks.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_footer', array( $this, 'render' ), 5 );
		add_shortcode( 'cookies_eb', array( $this, 'shortcode' ) );
	}

	/**
	 * CSS, JS i configuració per al navegador.
	 */
	public function assets() {
		$s = Cookies_EB_Settings::get();

		wp_enqueue_style( 'cookies-eb', COOKIESEB_URL . 'assets/banner.css', array(), COOKIESEB_VERSION );
		wp_enqueue_script( 'cookies-eb', COOKIESEB_URL . 'assets/banner.js', array(), COOKIESEB_VERSION, true );

		$config = array(
			'version' => (int) $s['version'],
			'days'    => (int) $s['days'],
			'cookies' => array(),
		);
		foreach ( Cookies_EB_Settings::CATEGORIES as $cat ) {
			$config['cookies'][ $cat ] = array_values( array_filter( array_map( 'trim', explode( ',', $s[ $cat . '_cookies' ] ) ) ) );
		}
		wp_add_inline_script( 'cookies-eb', 'window.cookiesEB = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Botó per tornar a obrir les preferències.
	 *
	 * @param array $atts Atributs: label.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$s    = Cookies_EB_Settings::get();
		$atts = shortcode_atts( array( 'label' => $s['reopen_label'] ), $atts );
		return '<button type="button" class="cookies-eb-open">' . esc_html( $atts['label'] ) . '</button>';
	}

	/**
	 * Imprimeix el bàner i els scripts inerts.
	 */
	public function render() {
		$s      = Cookies_EB_Settings::get();
		$policy = $s['policy_url'] ? $s['policy_url'] : get_privacy_policy_url();
		?>
		<div id="cookies-eb" class="cookies-eb--<?php echo esc_attr( $s['position'] ); ?>" style="--cookies-eb-color:<?php echo esc_attr( $s['color'] ); ?>" role="dialog" aria-labelledby="cookies-eb-title" tabindex="-1" hidden>
			<button type="button" class="cookies-eb-close" aria-label="Tancar" hidden>&times;</button>
			<p id="cookies-eb-title" class="cookies-eb-title"><?php echo esc_html( $s['title'] ); ?></p>
			<p>
				<?php echo nl2br( esc_html( $s['text'] ) ); ?>
				<?php if ( $policy ) : ?>
					<a href="<?php echo esc_url( $policy ); ?>"><?php echo esc_html( $s['policy_label'] ); ?></a>
				<?php endif; ?>
			</p>
			<div class="cookies-eb-categories" hidden>
				<label>
					<input type="checkbox" checked disabled>
					<span><strong><?php echo esc_html( $s['necessary_title'] ); ?></strong><br><?php echo nl2br( esc_html( $s['necessary_desc'] ) ); ?></span>
				</label>
				<?php foreach ( Cookies_EB_Settings::CATEGORIES as $cat ) : ?>
					<label>
						<input type="checkbox" value="<?php echo esc_attr( $cat ); ?>">
						<span><strong><?php echo esc_html( $s[ $cat . '_title' ] ); ?></strong><br><?php echo nl2br( esc_html( $s[ $cat . '_desc' ] ) ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
			<div class="cookies-eb-buttons">
				<button type="button" data-action="accept"><?php echo esc_html( $s['accept_label'] ); ?></button>
				<button type="button" data-action="reject"><?php echo esc_html( $s['reject_label'] ); ?></button>
				<button type="button" data-action="config" aria-expanded="false"><?php echo esc_html( $s['config_label'] ); ?></button>
				<button type="button" data-action="save" hidden><?php echo esc_html( $s['save_label'] ); ?></button>
			</div>
		</div>
		<?php if ( $s['floating'] ) : ?>
			<button type="button" class="cookies-eb-open cookies-eb-floating" style="--cookies-eb-color:<?php echo esc_attr( $s['color'] ); ?>" aria-label="<?php echo esc_attr( $s['reopen_label'] ); ?>" title="<?php echo esc_attr( $s['reopen_label'] ); ?>" hidden>
				<img src="<?php echo esc_url( $s['button_image'] ? $s['button_image'] : COOKIESEB_URL . 'assets/cookie.svg' ); ?>" alt="" width="44" height="44">
			</button>
		<?php endif; ?>
		<?php
		foreach ( Cookies_EB_Settings::CATEGORIES as $cat ) {
			if ( '' !== $s[ $cat . '_scripts' ] ) {
				// Sense escapar a propòsit: codi introduït per un usuari amb unfiltered_html.
				echo '<template data-cookies-eb="' . esc_attr( $cat ) . '">' . $s[ $cat . '_scripts' ] . "</template>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}
	}
}
