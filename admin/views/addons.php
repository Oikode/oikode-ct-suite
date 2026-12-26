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
<?php
$ok_page_title = __( 'Addons', 'oikode-ct-suite' );
$ok_page_desc  = __( 'Optional extensions of the suite – e.g. native widgets for page builders. They use the same data and renderings as the blocks and shortcodes and can be installed individually.', 'oikode-ct-suite' );
?>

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

<h2 style="margin-top:32px"><?php esc_html_e( "More Oikode plugins", "oikode-ct-suite" ); ?></h2>
<p class="ok-section-description"><?php esc_html_e( "Other plugins by Oikode – installable directly from GitHub releases. Integrations activate automatically once a plugin is installed and active.", "oikode-ct-suite" ); ?></p>

<div class="ok-addon-grid">
	<?php foreach ( Addons::FAMILY as $ok_fkey => $ok_fa ) : ?>
		<?php
		if ( ! empty( $ok_fa["self"] ) ) {
			continue;
		}
		$ok_fstatus = $ok_ad->status( $ok_fkey );
		if ( isset( $ok_fa["listed"] ) && ! $ok_fa["listed"] && "missing" === $ok_fstatus ) {
			continue;
		}
		$ok_fname = Addons::display_name( $ok_fkey );
		$ok_fver  = Addons::installed_version( $ok_fkey );
		$ok_fints = Addons::family_integrations( $ok_fkey );
		$ok_badge = [
			"active"   => [ "ok-badge-active", __( "Active", "oikode-ct-suite" ) ],
			"inactive" => [ "ok-badge-inactive", __( "Installed, inactive", "oikode-ct-suite" ) ],
			"missing"  => [ "ok-badge-missing", __( "Not installed", "oikode-ct-suite" ) ],
		][ $ok_fstatus ] ?? [ "ok-badge-missing", $ok_fstatus ];
		?>
		<div class="ok-addon-card<?php echo "active" === $ok_fstatus ? "" : " is-off"; ?>">
			<div class="ok-addon-head">
				<strong><?php echo esc_html( $ok_fname ); ?></strong>
				<?php if ( "" !== $ok_fver ) : ?><span class="ok-muted">v<?php echo esc_html( $ok_fver ); ?></span><?php endif; ?>
				<span class="ok-addon-badge <?php echo esc_attr( $ok_badge[0] ); ?>"><?php echo esc_html( $ok_badge[1] ); ?></span>
			</div>
			<p class="ok-addon-desc"><?php echo esc_html( Addons::family_description( $ok_fkey ) ); ?></p>
			<?php if ( $ok_fints ) : ?>
				<div class="ok-addon-int">
					<span class="ok-addon-int-label"><?php esc_html_e( "Integrations", "oikode-ct-suite" ); ?></span>
					<ul>
						<?php foreach ( $ok_fints as $ok_fi ) : ?><li><?php echo esc_html( $ok_fi ); ?></li><?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			<div class="ok-addon-actions">
				<?php if ( "missing" === $ok_fstatus ) : ?>
					<a class="ok-button" href="<?php echo esc_url( $ok_ad->action_url( $ok_fkey, "install" ) ); ?>"><?php esc_html_e( "Install &amp; activate", "oikode-ct-suite" ); ?></a>
				<?php elseif ( "inactive" === $ok_fstatus ) : ?>
					<a class="ok-button" href="<?php echo esc_url( $ok_ad->action_url( $ok_fkey, "activate" ) ); ?>"><?php esc_html_e( "Activate", "oikode-ct-suite" ); ?></a>
					<a class="ok-button ok-button-danger" href="<?php echo esc_url( $ok_ad->action_url( $ok_fkey, "delete" ) ); ?>" onclick="return confirm('<?php echo esc_js( sprintf( __( 'Really delete %s? The plugin directory will be removed from the installation.', 'oikode-ct-suite' ), $ok_fname ) ); ?>');"><?php esc_html_e( 'Delete', 'oikode-ct-suite' ); ?></a>
				<?php else : ?>
					<a class="ok-button ok-button-secondary" href="<?php echo esc_url( $ok_ad->action_url( $ok_fkey, "deactivate" ) ); ?>"><?php esc_html_e( "Deactivate", "oikode-ct-suite" ); ?></a>
				<?php endif; ?>
				<a class="ok-muted" href="<?php echo esc_url( "https://github.com/Oikode/" . $ok_fa["name"] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( "GitHub", "oikode-ct-suite" ); ?></a>
			</div>
		</div>
	<?php endforeach; ?>
</div>