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
		<?php esc_html_e( 'Optional extensions of the suite – e.g. native widgets for page builders. They use the same data and renderings as the blocks and shortcodes and can be installed individually.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<table class="wp-list-table widefat plugins">
	<thead>
		<tr>
			<th scope="col" class="manage-column column-name column-primary"><?php esc_html_e( 'Addon', 'oikode-ct-suite' ); ?></th>
			<th scope="col" class="manage-column column-description"><?php esc_html_e( 'Description', 'oikode-ct-suite' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( Addons::ADDONS as $ok_key => $ok_a ) : ?>
			<?php
			if ( ! $ok_ad->listed( $ok_key ) ) {
				continue;
			}
			$ok_status = $ok_ad->status( $ok_key );
			$ok_detect = $ok_ad->detected( $ok_key );
			?>
			<tr class="<?php echo 'active' === $ok_status ? 'active' : 'inactive'; ?>">
				<td class="plugin-title column-primary">
					<strong><?php echo esc_html( Addons::display_name( $ok_key ) ); ?></strong>
					<div class="row-actions visible">
						<?php if ( 'missing' === $ok_status ) : ?>
							<span class="activate">
								<a href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'install' ) ); ?>">
									<?php esc_html_e( 'Install &amp; activate', 'oikode-ct-suite' ); ?>
								</a>
							</span>
						<?php elseif ( 'inactive' === $ok_status ) : ?>
							<span class="activate">
								<a href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'activate' ) ); ?>">
									<?php esc_html_e( 'Activate', 'oikode-ct-suite' ); ?>
								</a>
							</span> |
							<span class="delete">
								<a href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'delete' ) ); ?>" class="delete"
									onclick="return confirm('<?php echo esc_js( sprintf( __( 'Really delete %s? The plugin directory will be removed from the installation.', 'oikode-ct-suite' ), Addons::display_name( $ok_key ) ) ); ?>');">
									<?php esc_html_e( 'Delete', 'oikode-ct-suite' ); ?>
								</a>
							</span>
						<?php else : ?>
							<span class="deactivate">
								<a href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'deactivate' ) ); ?>">
									<?php esc_html_e( 'Deactivate', 'oikode-ct-suite' ); ?>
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
					<div class="plugin-description"><p><?php echo esc_html( Addons::description( $ok_key ) ); ?></p></div>
					<div class="second">
						<p>
							<?php printf( esc_html__( 'Requirement: %s', 'oikode-ct-suite' ), esc_html( $ok_a['label'] ) ); ?> —
							<?php echo $ok_detect
								? '<span class="ok-status-success">' . esc_html__( 'detected', 'oikode-ct-suite' ) . '</span>'
								: '<span class="ok-status-inactive">' . esc_html__( 'not installed', 'oikode-ct-suite' ) . '</span>'; ?>
							·
							<?php
							$ok_ver = Addons::installed_version( $ok_key );
							if ( '' !== $ok_ver ) {
								echo esc_html( 'v' . $ok_ver ) . ' · ';
							}
							if ( 'active' === $ok_status ) {
								echo '<span class="ok-status-success">' . esc_html__( 'Active', 'oikode-ct-suite' ) . '</span>';
							} elseif ( 'inactive' === $ok_status ) {
								echo '<span class="ok-status-inactive">' . esc_html__( 'Installed, inactive', 'oikode-ct-suite' ) . '</span>';
							} else {
								echo '<span class="ok-status-inactive">' . esc_html__( 'Not installed', 'oikode-ct-suite' ) . '</span>';
							}
							?>
						</p>
					</div>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
