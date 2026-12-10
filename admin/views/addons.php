<?php
/**
 * Addons-Seite: bekannte Erweiterungen als Listenansicht (wie Plugins),
 * mit Aktionen Installieren / Aktivieren / Deaktivieren / Löschen.
 *
 * @package Oikode\CtSuite\Admin
 */

use Oikode\CtSuite\Admin\Addons;

defined( 'ABSPATH' ) || exit;

$ok_ad = Addons::instance();
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Addons', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Optionale Erweiterungen der Suite – z. B. native Widgets für Pagebuilder. Sie nutzen dieselben Daten und Darstellungen wie die Blöcke und Shortcodes und lassen sich einzeln installieren.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<table class="wp-list-table widefat plugins">
	<thead>
		<tr>
			<th scope="col" class="manage-column column-name column-primary"><?php esc_html_e( 'Addon', 'oikode-ct-suite' ); ?></th>
			<th scope="col" class="manage-column column-description"><?php esc_html_e( 'Beschreibung', 'oikode-ct-suite' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( Addons::ADDONS as $ok_key => $ok_a ) : ?>
			<?php
			$ok_status = $ok_ad->status( $ok_key );
			$ok_detect = $ok_ad->detected( $ok_key );
			?>
			<tr class="<?php echo 'active' === $ok_status ? 'active' : 'inactive'; ?>">
				<td class="plugin-title column-primary">
					<strong><?php echo esc_html( $ok_a['name'] ); ?></strong>
					<div class="row-actions visible">
						<?php if ( 'missing' === $ok_status ) : ?>
							<span class="activate">
								<a href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'install' ) ); ?>">
									<?php esc_html_e( 'Installieren &amp; aktivieren', 'oikode-ct-suite' ); ?>
								</a>
							</span>
						<?php elseif ( 'inactive' === $ok_status ) : ?>
							<span class="activate">
								<a href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'activate' ) ); ?>">
									<?php esc_html_e( 'Aktivieren', 'oikode-ct-suite' ); ?>
								</a>
							</span> |
							<span class="delete">
								<a href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'delete' ) ); ?>" class="delete"
									onclick="return confirm('<?php echo esc_js( sprintf( __( '%s wirklich löschen? Das Plugin-Verzeichnis wird von der Installation entfernt.', 'oikode-ct-suite' ), $ok_a['name'] ) ); ?>');">
									<?php esc_html_e( 'Löschen', 'oikode-ct-suite' ); ?>
								</a>
							</span>
						<?php else : ?>
							<span class="deactivate">
								<a href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'deactivate' ) ); ?>">
									<?php esc_html_e( 'Deaktivieren', 'oikode-ct-suite' ); ?>
								</a>
							</span>
						<?php endif; ?>
						| <span class="github">
							<a href="<?php echo esc_url( 'https://github.com/Oikode/' . $ok_a['name'] ); ?>" target="_blank" rel="noopener">
								<?php esc_html_e( 'GitHub', 'oikode-ct-suite' ); ?>
							</a>
						</span>
					</div>
				</td>
				<td class="column-description desc">
					<div class="plugin-description"><p><?php echo esc_html( $ok_a['desc'] ); ?></p></div>
					<div class="second">
						<p>
							<?php printf( esc_html__( 'Voraussetzung: %s', 'oikode-ct-suite' ), esc_html( $ok_a['label'] ) ); ?> —
							<?php echo $ok_detect
								? '<span class="ok-status-success">' . esc_html__( 'erkannt', 'oikode-ct-suite' ) . '</span>'
								: '<span class="ok-status-inactive">' . esc_html__( 'nicht installiert', 'oikode-ct-suite' ) . '</span>'; ?>
							·
							<?php
							if ( 'active' === $ok_status ) {
								echo '<span class="ok-status-success">' . esc_html__( 'Aktiv', 'oikode-ct-suite' ) . '</span>';
							} elseif ( 'inactive' === $ok_status ) {
								echo '<span class="ok-status-inactive">' . esc_html__( 'Installiert, inaktiv', 'oikode-ct-suite' ) . '</span>';
							} else {
								echo '<span class="ok-status-inactive">' . esc_html__( 'Nicht installiert', 'oikode-ct-suite' ) . '</span>';
							}
							?>
						</p>
					</div>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
