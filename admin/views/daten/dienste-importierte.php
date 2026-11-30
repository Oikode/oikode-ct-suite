<?php
/**
 * Partial: Importierte Dienst-Zuordnungen
 * (Sektion ?section=dienste-importierte).
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Sync\EventServicesRepository;
use Oikode\CtSuite\Time;

defined( 'ABSPATH' ) || exit;

$ok_per_page = 50;
$ok_page     = max( 1, (int) ( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ok_repo     = new EventServicesRepository();
$ok_total    = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $ok_repo->table() ); // phpcs:ignore
$ok_pages    = max( 1, (int) ceil( $ok_total / $ok_per_page ) );
$ok_page     = min( $ok_page, $ok_pages );
$ok_rows     = $ok_repo->all_with_event( $ok_per_page, ( $ok_page - 1 ) * $ok_per_page );
?>
<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
		<h3><?php esc_html_e( 'Importierte Dienst-Zuordnungen', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<?php if ( empty( $ok_rows ) ) : ?>
			<p class="ok-card-detail">
				<?php esc_html_e( 'Noch keine Zuordnungen. Wähle Dienste unter „Auswahl" und synchronisiere die Termine.', 'oikode-ct-suite' ); ?>
			</p>
		<?php else : ?>
			<p class="ok-form-description">
				<?php
				printf(
					/* translators: 1: Anzahl Zuordnungen, 2: Anzahl Termine mit Diensten */
					esc_html__( '%1$d Zuordnungen auf %2$d Terminen', 'oikode-ct-suite' ),
					esc_html( number_format_i18n( $ok_total ) ),
					esc_html( number_format_i18n( $ok_repo->count_events_with_services() ) )
				);
				?>
			</p>
			<table class="ok-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Termin', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Datum', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Dienst', 'oikode-ct-suite' ); ?></th>
						<th><?php esc_html_e( 'Person', 'oikode-ct-suite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $ok_rows as $ok_row ) : ?>
						<tr>
							<td><?php echo esc_html( (string) ( $ok_row->event_title ?? '—' ) ); ?></td>
							<td><?php echo esc_html( ! empty( $ok_row->event_start ) ? Time::format( (string) $ok_row->event_start ) : '—' ); ?></td>
							<td><?php echo esc_html( (string) ( $ok_row->service_name ?? '—' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $ok_row->person_name ?? '' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $ok_pages > 1 ) : ?>
				<div class="tablenav" style="margin-top:12px;">
					<div class="tablenav-pages">
						<?php for ( $i = 1; $i <= $ok_pages; $i++ ) : ?>
							<?php if ( $i === $ok_page ) : ?>
								<span class="tablenav-pages-navspan button disabled" aria-current="page"><?php echo esc_html( (string) $i ); ?></span>
							<?php else : ?>
								<a class="button" href="<?php echo esc_url( add_query_arg( [ 'page' => Menu::SLUG_DATA, 'section' => 'dienste-importierte', 'paged' => $i ], admin_url( 'admin.php' ) ) ); ?>"><?php echo esc_html( (string) $i ); ?></a>
							<?php endif; ?>
						<?php endfor; ?>
					</div>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
