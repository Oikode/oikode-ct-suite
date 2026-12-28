<?php
/**
 * Weitere Oikode-Plugins: Kartenansicht mit Status-Badges,
 * Integrationen und Aktionen (vereinheitlicht in allen Plugins).
 *
 * @package Oikode\CtSuite\Admin
 */

use Oikode\CtSuite\Admin\Addons;

defined( 'ABSPATH' ) || exit;

$ok_ad = Addons::instance();

$ok_page_title = __( 'Oikode Plugins', 'oikode-ct-suite' );
$ok_page_desc  = __( 'Other plugins by Oikode – installable directly from GitHub releases. Integrations activate automatically once a plugin is installed and active.', 'oikode-ct-suite' );
?>
<div class="ok-addon-grid">
	<?php foreach ( Addons::FAMILY as $ok_fkey => $ok_fa ) : ?>
		<?php
		if ( ! empty( $ok_fa["self"] ) ) {
			continue;
		}
		$ok_fstatus = $ok_ad->status( $ok_fkey );
		if ( isset( $ok_fa["listed"] ) && ! $ok_fa["listed"] ) {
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
					<span class="ok-addon-int-label"><?php printf( esc_html__( "Extends %s with:", "oikode-ct-suite" ), 'Oikode ChurchTools Suite' ); ?></span>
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