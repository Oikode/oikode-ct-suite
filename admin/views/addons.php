<?php
/**
 * Addons-Seite: bekannte Erweiterungen mit Status + Install/Aktivieren.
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
		<?php esc_html_e( 'Optionale Erweiterungen der Suite – z. B. für Pagebuilder. Alle Addons rendern ausschließlich über die öffentlichen okcts_*-Shortcodes und lassen sich einzeln installieren.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<div class="ok-grid ok-grid-3">
	<?php foreach ( Addons::ADDONS as $ok_key => $ok_a ) : ?>
		<?php
		$ok_status = $ok_ad->status( $ok_key );
		$ok_detect = $ok_ad->detected( $ok_key );
		?>
		<div class="ok-card">
			<div class="ok-card-header">
				<h3><?php echo esc_html( $ok_a['name'] ); ?></h3>
				<p class="ok-status <?php echo 'active' === $ok_status ? 'ok-status-success' : 'ok-status-inactive'; ?>">
					<span class="ok-status-indicator"></span>
					<?php
					if ( 'active' === $ok_status ) {
						esc_html_e( 'Aktiv', 'oikode-ct-suite' );
					} elseif ( 'inactive' === $ok_status ) {
						esc_html_e( 'Installiert, inaktiv', 'oikode-ct-suite' );
					} else {
						esc_html_e( 'Nicht installiert', 'oikode-ct-suite' );
					}
					?>
				</p>
			</div>
			<div class="ok-card-body">
				<p class="ok-card-detail"><?php echo esc_html( $ok_a['desc'] ); ?></p>
				<p class="ok-card-detail">
					<small>
						<?php printf( esc_html__( 'Voraussetzung: %s', 'oikode-ct-suite' ), esc_html( $ok_a['label'] ) ); ?> —
						<?php echo $ok_detect
							? '<span class="ok-status-success">' . esc_html__( 'erkannt', 'oikode-ct-suite' ) . '</span>'
							: '<span class="ok-status-inactive">' . esc_html__( 'nicht installiert', 'oikode-ct-suite' ) . '</span>'; ?>
					</small>
				</p>
			</div>
			<div class="ok-card-footer">
				<?php if ( 'missing' === $ok_status ) : ?>
					<a class="ok-button ok-button-primary ok-button-small" href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'install' ) ); ?>">
						<?php esc_html_e( 'Installieren & aktivieren', 'oikode-ct-suite' ); ?>
					</a>
				<?php elseif ( 'inactive' === $ok_status ) : ?>
					<a class="ok-button ok-button-primary ok-button-small" href="<?php echo esc_url( $ok_ad->action_url( $ok_key, 'activate' ) ); ?>">
						<?php esc_html_e( 'Aktivieren', 'oikode-ct-suite' ); ?>
					</a>
				<?php else : ?>
					<span class="ok-status-success"><?php esc_html_e( 'Bereits aktiv', 'oikode-ct-suite' ); ?></span>
				<?php endif; ?>
				<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( 'https://github.com/Oikode/' . $ok_a['name'] ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'GitHub', 'oikode-ct-suite' ); ?>
				</a>
			</div>
		</div>
	<?php endforeach; ?>
</div>
