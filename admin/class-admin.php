<?php
/**
 * Pàgina de configuració.
 *
 * @package Cookies_EB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Cookies_EB_Admin
 */
class Cookies_EB_Admin {

	const CAPABILITY = 'manage_options';

	/**
	 * Registra els hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_post_cookieseb_scan', array( $this, 'handle_scan' ) );
		add_action( 'admin_post_cookieseb_wizard', array( 'Cookies_EB_Wizard', 'handle' ) );
	}

	/**
	 * Menú lateral.
	 */
	public function menu() {
		add_menu_page( 'Cookies_EB', 'Cookies_EB', self::CAPABILITY, 'cookies-eb', array( $this, 'render' ), 'dashicons-shield', 82 );
		add_submenu_page( 'cookies-eb', 'Configuració', 'Configuració', self::CAPABILITY, 'cookies-eb', array( $this, 'render' ) );
		add_submenu_page( 'cookies-eb', 'Assistent de configuració', 'Assistent', self::CAPABILITY, 'cookies-eb-wizard', array( 'Cookies_EB_Wizard', 'render' ) );
	}

	/**
	 * Registra l'opció amb la Settings API.
	 */
	public function register() {
		register_setting( 'cookieseb_group', Cookies_EB_Settings::OPTION, array( 'sanitize_callback' => array( 'Cookies_EB_Settings', 'sanitize' ) ) );
	}

	/**
	 * Analitza la web i desa el resultat una hora.
	 */
	public function handle_scan() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( 'No tens permís.' );
		}
		check_admin_referer( 'cookieseb_scan' );
		set_transient( 'cookieseb_scan_' . get_current_user_id(), Cookies_EB_Scanner::run(), HOUR_IN_SECONDS );
		$step = isset( $_POST['return'] ) ? absint( $_POST['return'] ) : 0;
		wp_safe_redirect( $step ? Cookies_EB_Wizard::url( $step ) : admin_url( 'admin.php?page=cookies-eb' ) );
		exit;
	}

	/**
	 * Fila amb un camp de text o àrea de text.
	 *
	 * @param string $key   Clau.
	 * @param string $label Etiqueta.
	 * @param int    $rows  Files; 0 per a un camp d'una línia.
	 * @param string $help  Text d'ajuda.
	 */
	private function field( $key, $label, $rows = 0, $help = '' ) {
		$s    = Cookies_EB_Settings::get();
		$id   = 'cookieseb-' . $key;
		$name = Cookies_EB_Settings::OPTION . '[' . $key . ']';
		$code = '_scripts' === substr( $key, -8 );

		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( $rows ) {
			printf(
				'<textarea id="%1$s" name="%2$s" rows="%3$d" class="large-text%4$s"%5$s>%6$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				(int) $rows,
				$code ? ' code' : '',
				$code && ! current_user_can( 'unfiltered_html' ) ? ' readonly' : '',
				esc_textarea( $s[ $key ] )
			);
		} else {
			printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( $s[ $key ] ) );
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * Pinta la pàgina.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$s    = Cookies_EB_Settings::get();
		$name = Cookies_EB_Settings::OPTION;
		?>
		<div class="wrap">
			<h1><img src="<?php echo esc_url( COOKIESEB_URL . 'assets/icon.svg' ); ?>" alt="" width="48" height="48" style="vertical-align:middle;margin-right:10px">Cookies_EB</h1>
			<?php settings_errors(); ?>
			<p><a class="button button-primary" href="<?php echo esc_url( Cookies_EB_Wizard::url( 1 ) ); ?>">Assistent de configuració</a></p>
			<p>Enganxa a cada categoria el codi que ha d'esperar el consentiment i <strong>treu-lo del lloc on el tinguis ara</strong> (tema o altres plugins). Si no, es continuarà carregant sense permís.</p>
			<details class="card" style="max-width:900px">
				<summary style="cursor:pointer;font-weight:600">Com es configura: quins codis hi van i on</summary>
				<p>Són els codis de seguiment que et donen serveis externs. S'enganxen sencers, des de <code>&lt;script&gt;</code> fins a <code>&lt;/script&gt;</code>.</p>
				<table class="widefat striped">
					<thead><tr><th>Si fas servir</th><th>El codi acostuma a contenir</th><th>Categoria</th></tr></thead>
					<tbody>
						<tr><td>Google Analytics</td><td><code>gtag/js</code> i <code>G-XXXXXXX</code></td><td>Analítiques</td></tr>
						<tr><td>Meta (Facebook) Pixel</td><td><code>fbq('init', ...)</code></td><td>Màrqueting</td></tr>
						<tr><td>Google Ads</td><td><code>AW-XXXXXXX</code></td><td>Màrqueting</td></tr>
					</tbody>
				</table>
				<ol>
					<li>Busca on tens ara cada codi: un plugin (Site Kit, MonsterInsights, un d'inserir codi a la capçalera) o les opcions del tema.</li>
					<li>Desactiva'l allà. Si no, es continuarà carregant sense permís.</li>
					<li>Enganxa'l al camp «Codi» de la seva categoria i desa.</li>
					<li>Buida la memòria cau i comprova-ho en una finestra privada.</li>
				</ol>
				<p><strong>Si no fas servir cap codi</strong>, deixa els camps buits. Si la web només té cookies imprescindibles, potser no et cal el bàner. Revisa abans els vídeos i mapes incrustats, que també poden posar cookies.</p>
				<p>Per bloquejar un iframe posat a mà, fes servir <code>data-cookies-eb-src</code> en lloc de <code>src</code>:</p>
				<p><code>&lt;iframe data-cookies-eb="marketing" data-cookies-eb-src="https://www.youtube-nocookie.com/embed/ID"&gt;&lt;/iframe&gt;</code></p>
			</details>
			<?php if ( ! current_user_can( 'unfiltered_html' ) ) : ?>
				<div class="notice notice-warning"><p>El teu usuari no pot editar els camps de codi.</p></div>
			<?php endif; ?>
			<?php
			$report = get_transient( 'cookieseb_scan_' . get_current_user_id() );
			$return = 0;
			require COOKIESEB_DIR . 'admin/scan.php';
			?>
			<form method="post" action="options.php">
				<?php settings_fields( 'cookieseb_group' ); ?>

				<?php foreach ( Cookies_EB_Settings::CATEGORIES as $cat ) : ?>
					<h2><?php echo esc_html( $s[ $cat . '_title' ] ); ?></h2>
					<table class="form-table" role="presentation">
						<?php
						$this->field( $cat . '_scripts', 'Codi', 8, 'Codi complet, amb les etiquetes <script>.' );
						$this->field( $cat . '_cookies', 'Cookies a esborrar', 0, 'Noms separats per comes; * al final fa de comodí.' );
						$this->field( $cat . '_title', 'Nom de la categoria' );
						$this->field( $cat . '_desc', 'Descripció', 3, 'Explica quines cookies són, de qui i quant duren.' );
						?>
					</table>
				<?php endforeach; ?>

				<h2>Textos del bàner</h2>
				<table class="form-table" role="presentation">
					<?php
					$this->field( 'title', 'Títol' );
					$this->field( 'text', 'Text', 4 );
					$this->field( 'policy_url', 'URL de la política de cookies', 0, 'Si es deixa buit, s\'enllaça la pàgina de privadesa de WordPress.' );
					$this->field( 'policy_label', 'Text de l\'enllaç' );
					$this->field( 'accept_label', 'Botó d\'acceptar' );
					$this->field( 'reject_label', 'Botó de rebutjar' );
					$this->field( 'config_label', 'Botó de configurar' );
					$this->field( 'save_label', 'Botó de desar' );
					$this->field( 'reopen_label', 'Nom del botó per reobrir' );
					$this->field( 'necessary_title', 'Categoria necessària' );
					$this->field( 'necessary_desc', 'Descripció', 3 );
					?>
				</table>

				<h2>Aspecte i consentiment</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="cookieseb-position">Posició</label></th>
						<td><select id="cookieseb-position" name="<?php echo esc_attr( $name ); ?>[position]">
							<option value="bottom" <?php selected( $s['position'], 'bottom' ); ?>>A baix</option>
							<option value="center" <?php selected( $s['position'], 'center' ); ?>>Al centre</option>
						</select></td>
					</tr>
					<tr>
						<th scope="row"><label for="cookieseb-color">Color</label></th>
						<td><input type="color" id="cookieseb-color" name="<?php echo esc_attr( $name ); ?>[color]" value="<?php echo esc_attr( $s['color'] ); ?>">
						<p class="description">El text dels botons és blanc: tria un color fosc.</p></td>
					</tr>
					<tr>
						<th scope="row">Botó flotant</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[floating]" value="1" <?php checked( $s['floating'], 1 ); ?>> Mostra un botó per canviar el consentiment</label>
						<p class="description">Si el desactives, posa el shortcode [cookies_eb] o un enllaç a #cookies-eb al peu.</p></td>
					</tr>
					<?php $this->field( 'button_image', 'Imatge del botó (URL)', 0, 'Buit: una galeta. Per a una imatge teva, puja-la a Mèdia i enganxa aquí la seva adreça. Millor quadrada.' ); ?>
					<tr>
						<th scope="row"><label for="cookieseb-days">Dies de validesa</label></th>
						<td><input type="number" id="cookieseb-days" name="<?php echo esc_attr( $name ); ?>[days]" min="1" max="730" value="<?php echo esc_attr( $s['days'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row">Consentiment</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[reask]" value="1"> Torna a demanar-lo a tots els visitants</label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
