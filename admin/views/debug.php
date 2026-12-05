<?php
/**
 * Debug-Bereich: eigenes Plugin-Log anzeigen, exportieren, löschen.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Api\Logger;
use Oikode\CtSuite\Telemetry;

defined( 'ABSPATH' ) || exit;

$entries    = Logger::get_log_content( 200 );
$stats      = Logger::get_statistics();
$install    = Telemetry::install_info();
$notice_key = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : '';
?>

<div class="ok-section-header">
	<h2><?php esc_html_e( 'Debug & Logs', 'oikode-ct-suite' ); ?></h2>
	<p><?php esc_html_e( 'Eigenes Protokoll der Integration Suite – API-Aufrufe, Warnungen und Fehler.', 'oikode-ct-suite' ); ?></p>
</div>

<?php if ( 'cleared' === $notice_key ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Log wurde geleert.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>

<div class="ok-card">
	<div class="ok-card-header">
		<h3><?php esc_html_e( 'Installations-Info', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<?php if ( empty( $install ) ) : ?>
			<p class="ok-form-description"><?php esc_html_e( 'Noch keine Installations-Info erfasst.', 'oikode-ct-suite' ); ?></p>
		<?php else : ?>
			<table class="ok-table">
				<tbody>
					<tr><th><?php esc_html_e( 'Site', 'oikode-ct-suite' ); ?></th><td><code><?php echo esc_html( (string) ( $install['site_url'] ?? '' ) ); ?></code></td></tr>
					<tr><th><?php esc_html_e( 'Plugin-Version', 'oikode-ct-suite' ); ?></th><td><?php echo esc_html( (string) ( $install['plugin_version'] ?? '' ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'WordPress', 'oikode-ct-suite' ); ?></th><td><?php echo esc_html( (string) ( $install['wp_version'] ?? '' ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'PHP', 'oikode-ct-suite' ); ?></th><td><?php echo esc_html( (string) ( $install['php_version'] ?? '' ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Erstmals gesehen', 'oikode-ct-suite' ); ?></th><td><?php echo esc_html( (string) ( $install['first_seen'] ?? '' ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Zuletzt gemeldet', 'oikode-ct-suite' ); ?></th><td><?php echo esc_html( (string) ( $install['last_seen'] ?? '' ) ); ?></td></tr>
				</tbody>
			</table>
			<p class="ok-form-description" style="margin-top:8px;">
				<?php esc_html_e( 'Beim Aktivieren und bei Updates wird eine anonyme Installations-Info (Site-URL, WP-/PHP-/Plugin-Version, Locale) an oikode.de gesendet, damit die Verbreitung nachvollzogen werden kann.', 'oikode-ct-suite' ); ?>
			</p>
		<?php endif; ?>
	</div>
</div>

<div class="ok-card">
	<div class="ok-card-header">
		<h3><?php esc_html_e( 'Plugin-Log', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<div class="ok-log-toolbar">
			<a class="ok-button ok-button-primary ok-button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Oikode\CtSuite\Admin\Menu::SLUG_DEBUG ) ); ?>">
				<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
				<?php esc_html_e( 'Neu laden', 'oikode-ct-suite' ); ?>
			</a>
			<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=okcts_debug_export&lines=5000' ), 'okcts_debug' ) ); ?>">
				<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
				<?php esc_html_e( 'Exportieren (CSV)', 'oikode-ct-suite' ); ?>
			</a>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" onsubmit="return confirm('<?php echo esc_js( __( 'Alle Plugin-Logs unwiderruflich löschen?', 'oikode-ct-suite' ) ); ?>');">
				<input type="hidden" name="action" value="okcts_debug_clear">
				<?php wp_nonce_field( 'okcts_debug' ); ?>
				<button type="submit" class="ok-button ok-button-danger ok-button-small">
					<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
					<?php esc_html_e( 'Logs löschen', 'oikode-ct-suite' ); ?>
				</button>
			</form>
		</div>

		<div class="ok-log-viewer">
			<?php if ( empty( $entries ) ) : ?>
				<div class="ok-log-empty"><?php esc_html_e( 'Keine Logs vorhanden. API-Aufrufe und Fehler werden hier protokolliert.', 'oikode-ct-suite' ); ?></div>
			<?php else : ?>
				<?php foreach ( $entries as $entry ) : ?>
					<div class="ok-log-entry">
						<span class="ok-log-time">[<?php echo esc_html( $entry['timestamp'] ); ?>]</span>
						<span class="ok-log-level ok-log-level-<?php echo esc_attr( $entry['level'] ); ?>">[<?php echo esc_html( strtoupper( $entry['level'] ) ); ?>]</span>
						<span class="ok-log-context">[<?php echo esc_html( $entry['context'] ); ?>]</span>
						<?php echo esc_html( $entry['message'] ); ?>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<div class="ok-log-stats">
			<span><?php printf( esc_html__( 'Einträge: %s', 'oikode-ct-suite' ), '<strong>' . (int) $stats['total_entries'] . '</strong>' ); ?></span>
			<span><?php printf( esc_html__( 'Dateigröße: %s KB', 'oikode-ct-suite' ), '<strong>' . esc_html( number_format_i18n( $stats['file_size'] / 1024, 1 ) ) . '</strong>' ); ?></span>
			<span><?php printf( esc_html__( 'Logdatei: %s', 'oikode-ct-suite' ), '<code>' . esc_html( basename( (string) Logger::log_file() ) ) . '</code>' ); ?></span>
		</div>
	</div>
</div>
