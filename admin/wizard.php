<?php
/**
 * Pantalles de l'assistent.
 *
 * @package Cookies_EB
 *
 * @var int         $step     Pas actual.
 * @var array       $s        Configuració.
 * @var array|false $report   Última anàlisi.
 * @var array|false $messages Avisos del desat.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">
	<h1>Assistent de configuració</h1>
	<p>
		<?php foreach ( Cookies_EB_Wizard::STEPS as $number => $label ) : ?>
			<a href="<?php echo esc_url( Cookies_EB_Wizard::url( $number ) ); ?>" style="margin-right:16px;<?php echo $number === $step ? 'font-weight:700' : ''; ?>"><?php echo esc_html( $number . '. ' . $label ); ?></a>
		<?php endforeach; ?>
	</p>
	<?php foreach ( $messages ? $messages : array() as $message ) : ?>
		<div class="notice notice-warning inline"><p><?php echo esc_html( $message ); ?></p></div>
	<?php endforeach; ?>

	<?php if ( 1 === $step ) : ?>
		<p>Primer mirem què carrega ara la web. Si falla o no troba res, pots continuar igualment.</p>
		<?php
		$return = 1;
		require COOKIESEB_DIR . 'admin/scan.php';
		?>
		<p><a class="button button-primary" href="<?php echo esc_url( Cookies_EB_Wizard::url( 2 ) ); ?>">Continua</a></p>

	<?php elseif ( 2 === $step ) : ?>
		<p>Escriu l'identificador dels serveis que facis servir; el codi es genera sol. Deixa buits els altres.</p>
		<?php if ( ! current_user_can( 'unfiltered_html' ) ) : ?>
			<div class="notice notice-warning inline"><p>El teu usuari no pot afegir codis. Ho ha de fer un administrador amb permís per publicar HTML.</p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="cookieseb_wizard">
			<input type="hidden" name="step" value="2">
			<?php wp_nonce_field( 'cookieseb_wizard' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( Cookies_EB_Wizard::services() as $key => $service ) : ?>
					<tr>
						<th scope="row"><label for="cookieseb-id-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $service['label'] ); ?></label></th>
						<td><input type="text" class="regular-text" id="cookieseb-id-<?php echo esc_attr( $key ); ?>" name="ids[<?php echo esc_attr( $key ); ?>]" placeholder="<?php echo esc_attr( $service['example'] ); ?>" value="<?php echo esc_attr( Cookies_EB_Wizard::current_id( $s[ $service['category'] . '_scripts' ], $key ) ); ?>"></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<p class="description">Per a altres serveis (Tag Manager, Hotjar, Clarity...), enganxa el codi a la <a href="<?php echo esc_url( admin_url( 'admin.php?page=cookies-eb' ) ); ?>">configuració</a>.</p>
			<?php submit_button( 'Desa i continua' ); ?>
		</form>

	<?php elseif ( 3 === $step ) : ?>
		<p><strong>Aquest pas l'has de fer tu:</strong> treu cada codi d'on era abans. Si no, es continuarà carregant sense permís i les visites es comptaran dues vegades.</p>
		<?php if ( $report && $report['plugins'] ) : ?>
			<p>A l'anàlisi hi ha rastres de: <strong><?php echo esc_html( implode( ', ', $report['plugins'] ) ); ?></strong>.</p>
		<?php endif; ?>
		<ul style="list-style:disc;padding-left:20px;max-width:800px">
			<li><strong>Site Kit:</strong> als ajustos d'Analytics o d'Ads, desactiva que Site Kit insereixi el codi.</li>
			<li><strong>MonsterInsights, PixelYourSite, GTM4WP:</strong> desactiva el seguiment o el plugin. En perdràs els informes o les funcions pròpies, com els esdeveniments de botiga.</li>
			<li><strong>Tema o plugin d'inserir codi:</strong> esborra'l dels camps de capçalera o peu.</li>
			<li><strong>Jetpack:</strong> desactiva les Estadístiques si no les vols sense consentiment.</li>
			<li><strong>YouTube i mapes incrustats:</strong> posa l'iframe a mà amb <code>data-cookies-eb="marketing"</code> i <code>data-cookies-eb-src</code> en lloc de <code>src</code>.</li>
		</ul>
		<p><a class="button button-primary" href="<?php echo esc_url( Cookies_EB_Wizard::url( 4 ) ); ?>">Ja ho he fet, continua</a></p>

	<?php elseif ( 4 === $step ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="cookieseb_wizard">
			<input type="hidden" name="step" value="4">
			<?php wp_nonce_field( 'cookieseb_wizard' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cookieseb-policy">Pàgina de la política de cookies</label></th>
					<td><input type="url" class="regular-text" id="cookieseb-policy" name="policy_url" list="cookieseb-pages" value="<?php echo esc_attr( $s['policy_url'] ); ?>">
						<datalist id="cookieseb-pages">
							<?php foreach ( get_pages() as $page ) : ?>
								<option value="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php echo esc_html( $page->post_title ); ?></option>
							<?php endforeach; ?>
						</datalist>
						<p class="description">El plugin no la redacta: l'has de crear tu.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cookieseb-color">Color</label></th>
					<td><input type="color" id="cookieseb-color" name="color" value="<?php echo esc_attr( $s['color'] ); ?>">
						<p class="description">Tria un color fosc: el text dels botons és blanc.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cookieseb-position">Posició</label></th>
					<td><select id="cookieseb-position" name="position">
						<option value="bottom" <?php selected( $s['position'], 'bottom' ); ?>>A baix</option>
						<option value="center" <?php selected( $s['position'], 'center' ); ?>>Al centre</option>
					</select></td>
				</tr>
			</table>
			<?php submit_button( 'Desa i continua' ); ?>
		</form>

	<?php else : ?>
		<p>Torna a analitzar la web. Tot el que surti «Sense bloquejar» s'ha de revisar.</p>
		<?php
		$return = 5;
		require COOKIESEB_DIR . 'admin/scan.php';
		?>
		<h2>Revisa-ho tu</h2>
		<ol style="max-width:800px">
			<li>Buida la memòria cau i obre la web en una finestra privada: ha de sortir el bàner.</li>
			<li>Sense acceptar res, mira les cookies a les eines del navegador (Aplicació o Emmagatzematge): no hi ha d'haver <code>_ga</code> ni <code>_fbp</code>.</li>
			<li>Accepta i comprova a Analytics o a Meta que arriben les visites.</li>
			<li>Rebutja des de l'enllaç «Cookies» del final de la pàgina i comprova que les cookies desapareixen.</li>
			<li>La política de cookies ha de dir quines cookies són, de qui, per a què serveixen i quant duren.</li>
			<li>Si fas servir Tag Manager, revisa dins seu què carrega i en quina categoria el poses.</li>
		</ol>
		<p class="description">Aquestes comprovacions no asseguren el compliment legal. Si tens dubtes, consulta-ho amb algú que en sàpiga.</p>
	<?php endif; ?>
</div>
