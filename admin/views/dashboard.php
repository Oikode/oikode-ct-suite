<?php
/**
 * View: Übersicht – nur Infokacheln, keine Tabs.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;

defined( 'ABSPATH' ) || exit;
?>
<div class="ok-section-header">
	<h2><?php esc_html_e( 'Übersicht', 'oikode-ct-suite' ); ?></h2>
	<p class="ok-section-description">
		<?php esc_html_e( 'Status und Einstiegspunkte der Integration Suite.', 'oikode-ct-suite' ); ?>
	</p>
</div>

<div class="ok-grid ok-grid-3">
	<div class="ok-card">
		<div class="ok-card-header">
			<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></span>
			<h3><?php esc_html_e( 'ChurchTools-Verbindung', 'oikode-ct-suite' ); ?></h3>
		</div>
		<div class="ok-card-body">
			<?php
			$ok_conn = \Oikode\CtSuite\Api\Connection::instance();
			$ok_user = $ok_conn->user_info();
			?>
			<p class="ok-card-detail">
				<?php esc_html_e( 'API-Zugangsdaten und Verbindungsstatus.', 'oikode-ct-suite' ); ?>
			</p>
			<?php if ( $ok_conn->is_configured() ) : ?>
				<p class="ok-status <?php echo $ok_user ? 'ok-status-success' : 'ok-status-inactive'; ?>">
					<span class="ok-status-indicator"></span>
					<?php
					if ( $ok_user ) {
						printf(
							/* translators: %s: ChurchTools-Benutzername */
							esc_html__( 'Verbunden als %s', 'oikode-ct-suite' ),
							esc_html( trim( ( $ok_user['firstName'] ?? '' ) . ' ' . ( $ok_user['lastName'] ?? '' ) ) ?: ( $ok_user['email'] ?? '?' ) )
						);
					} else {
						esc_html_e( 'Zugangsdaten hinterlegt', 'oikode-ct-suite' );
					}
					?>
				</p>
			<?php else : ?>
				<p class="ok-status ok-status-inactive">
					<span class="ok-status-indicator"></span>
					<?php esc_html_e( 'Noch nicht konfiguriert', 'oikode-ct-suite' ); ?>
				</p>
			<?php endif; ?>
		</div>
		<div class="ok-card-footer">
			<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( add_query_arg( [ 'page' => Menu::SLUG_SETTINGS, 'section' => 'tenant' ], admin_url( 'admin.php' ) ) ); ?>">
				<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>
				<?php esc_html_e( 'Konfigurieren', 'oikode-ct-suite' ); ?>
			</a>
		</div>
	</div>

	<div class="ok-card">
		<div class="ok-card-header">
			<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
			<h3><?php esc_html_e( 'Kalender & Termine', 'oikode-ct-suite' ); ?></h3>
		</div>
		<div class="ok-card-body">
			<?php
			global $wpdb;
			$ok_cal_count = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'okct_calendars' ) )
				? (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'okct_calendars' ) // phpcs:ignore
				: 0;
			$ok_ev_count  = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'okct_events' ) )
				? (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'okct_events' ) // phpcs:ignore
				: 0;
			?>
			<p class="ok-card-detail">
				<?php
				printf(
					/* translators: 1: Anzahl Kalender, 2: Anzahl Termine */
					esc_html__( '%1$d Kalender, %2$d Termine synchronisiert.', 'oikode-ct-suite' ),
					$ok_cal_count,
					$ok_ev_count
				);
				?>
			</p>
			<p class="ok-status <?php echo $ok_cal_count > 0 ? 'ok-status-success' : 'ok-status-inactive'; ?>">
				<span class="ok-status-indicator"></span>
				<?php echo $ok_cal_count > 0 ? esc_html__( 'Synchronisiert', 'oikode-ct-suite' ) : esc_html__( 'Noch nicht synchronisiert', 'oikode-ct-suite' ); ?>
			</p>
		</div>
		<div class="ok-card-footer">
			<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_DATA ) ); ?>">
				<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
				<?php esc_html_e( 'Öffnen', 'oikode-ct-suite' ); ?>
			</a>
		</div>
	</div>

	<div class="ok-card">
		<div class="ok-card-header">
			<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
			<h3><?php esc_html_e( 'Automatische Synchronisation', 'oikode-ct-suite' ); ?></h3>
		</div>
		<div class="ok-card-body">
			<?php
			$ok_cron_on  = \Oikode\CtSuite\Cron::enabled();
			$ok_cron_next = wp_next_scheduled( \Oikode\CtSuite\Cron::HOOK );
			$ok_intervals = [
				'okcts_15min' => __( 'Alle 15 Minuten', 'oikode-ct-suite' ),
				'okcts_30min' => __( 'Alle 30 Minuten', 'oikode-ct-suite' ),
				'hourly'      => __( 'Stündlich', 'oikode-ct-suite' ),
				'twicedaily'  => __( 'Zweimal täglich', 'oikode-ct-suite' ),
				'daily'       => __( 'Täglich', 'oikode-ct-suite' ),
			];
			$ok_interval  = \Oikode\CtSuite\Cron::interval();
			?>
			<p class="ok-card-detail">
				<?php echo esc_html( $ok_intervals[ $ok_interval ] ?? $ok_interval ); ?>
			</p>
			<p class="ok-status <?php echo $ok_cron_on ? 'ok-status-success' : 'ok-status-inactive'; ?>">
				<span class="ok-status-indicator"></span>
				<?php
				if ( $ok_cron_on && $ok_cron_next ) {
					printf(
						/* translators: %s: Datum der nächsten Ausführung */
						esc_html__( 'Aktiv – nächster Lauf %s', 'oikode-ct-suite' ),
						esc_html( wp_date( 'd.m.Y H:i', $ok_cron_next ) )
					);
				} elseif ( $ok_cron_on ) {
					esc_html_e( 'Aktiv – Zeitplan wird aufgebaut', 'oikode-ct-suite' );
				} else {
					esc_html_e( 'Deaktiviert', 'oikode-ct-suite' );
				}
				?>
			</p>
		</div>
		<div class="ok-card-footer">
			<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS . '&section=cron' ) ); ?>">
				<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
				<?php esc_html_e( 'Konfigurieren', 'oikode-ct-suite' ); ?>
			</a>
		</div>
	</div>
</div>
