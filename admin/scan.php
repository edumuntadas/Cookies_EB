<?php
/**
 * Botó i resultat de l'anàlisi.
 *
 * @package Cookies_EB
 *
 * @var array|false $report Resultat de l'última anàlisi.
 */

defined( 'ABSPATH' ) || exit;
?>
<h2>Analitza la web</h2>
<p>Revisa la portada i les últimes pàgines i entrades publicades buscant serveis coneguts.</p>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="cookieseb_scan">
	<input type="hidden" name="return" value="<?php echo (int) $return; ?>">
	<?php wp_nonce_field( 'cookieseb_scan' ); ?>
	<?php submit_button( 'Analitza la web', 'secondary', 'submit', false ); ?>
</form>

<?php if ( $report ) : ?>
	<p>Pàgines analitzades: <strong><?php echo count( $report['pages'] ); ?></strong></p>

	<?php if ( ! $report['pages'] ) : ?>
		<div class="notice notice-error inline"><p>No s'ha pogut llegir cap pàgina, així que no hi ha resultat.</p></div>
	<?php elseif ( ! $report['found'] ) : ?>
		<div class="notice notice-info inline"><p>No s'ha trobat cap servei conegut. Això no vol dir que la web no tingui cookies.</p></div>
	<?php else : ?>
		<table class="widefat striped">
			<thead><tr><th>Servei</th><th>Categoria suggerida</th><th>Estat</th><th>On</th></tr></thead>
			<tbody>
				<?php foreach ( $report['found'] as $item ) : ?>
					<tr>
						<td><?php echo esc_html( $item['name'] ); ?></td>
						<td><?php echo esc_html( $item['category'] ); ?></td>
						<td><?php echo $item['blocked'] ? 'Bloquejat amb Cookies_EB' : '<strong>Sense bloquejar</strong>'; ?></td>
						<td>
							<?php foreach ( array_slice( $item['urls'], 0, 3 ) as $url ) : ?>
								<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $url ); ?></a><br>
							<?php endforeach; ?>
							<?php if ( count( $item['urls'] ) > 3 ) : ?>
								i <?php echo count( $item['urls'] ) - 3; ?> més
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php if ( $report['plugins'] ) : ?>
		<p>Plugins detectats que poden afegir codis: <strong><?php echo esc_html( implode( ', ', $report['plugins'] ) ); ?></strong>.</p>
	<?php endif; ?>

	<?php if ( $report['errors'] ) : ?>
		<p>No s'han pogut llegir:</p>
		<ul>
			<?php foreach ( $report['errors'] as $url => $error ) : ?>
				<li><?php echo esc_html( $url . ': ' . $error ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<p class="description">L'anàlisi només informa i no veu el que es carrega des del navegador, com el que afegeix Google Tag Manager.</p>
<?php endif; ?>
<hr>
