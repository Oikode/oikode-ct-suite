<?php
/**
 * Partial: Terminvorschau mit Spaltenkopf-Filtern/-Sortierung
 * (Sektion ?section=termine). Aufgerufen aus admin/views/daten.php.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Sync\AgendasRepository;
use Oikode\CtSuite\Sync\CalendarsRepository;
use Oikode\CtSuite\Sync\EventsRepository;
use Oikode\CtSuite\Time;

defined( 'ABSPATH' ) || exit;

$ok_agenda_on   = ! empty( $ok_conn->settings()['agenda_enabled'] );
$ok_with_agenda = $ok_agenda_on ? array_flip( ( new AgendasRepository() )->local_event_ids_with_agenda() ) : [];
$ok_agenda_view = $ok_agenda_on && isset( $_GET['agenda'] ) ? absint( $_GET['agenda'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$ok_settings = $ok_conn->settings();
// DB-Zeiten sind UTC – die Sync-Grenzen müssen ebenfalls UTC sein.
$ok_from     = gmdate( 'Y-m-d H:i:s', time() - absint( $ok_settings['sync_days_past'] ?? 7 ) * DAY_IN_SECONDS );
$ok_to       = gmdate( 'Y-m-d H:i:s', time() + absint( $ok_settings['sync_days_future'] ?? 90 ) * DAY_IN_SECONDS );

$ok_calendars = $ok_have['calendars'] ? ( new CalendarsRepository() )->all() : [];
$ok_cal_map   = [];
foreach ( $ok_calendars as $ok_cal ) {
	$ok_cal_map[ (string) $ok_cal->calendar_id ] = $ok_cal;
}

// Filter-/Sortier-Zustand (GET, kein Nonce nötig – reine Anzeige).
$ok_filter_cals  = isset( $_GET['ok_cal'] ) && is_array( $_GET['ok_cal'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	? array_map( 'sanitize_text_field', wp_unslash( $_GET['ok_cal'] ) ) // phpcs:ignore
	: [];
$ok_filter_active = ! empty( $ok_filter_cals );
$ok_title         = isset( $_GET['ok_title'] ) ? sanitize_text_field( wp_unslash( $_GET['ok_title'] ) ) : ''; // phpcs:ignore
$ok_loc           = isset( $_GET['ok_loc'] ) ? sanitize_text_field( wp_unslash( $_GET['ok_loc'] ) ) : ''; // phpcs:ignore
$ok_has_filter    = $ok_filter_active || '' !== $ok_title || '' !== $ok_loc;
$ok_sort          = isset( $_GET['ok_sort'] ) ? sanitize_key( wp_unslash( $_GET['ok_sort'] ) ) : 'start_asc'; // phpcs:ignore
$ok_sort_keys     = [ 'start_asc', 'start_desc', 'end_asc', 'end_desc', 'title_asc', 'title_desc', 'calendar_asc', 'calendar_desc', 'location_asc', 'location_desc' ];
if ( ! in_array( $ok_sort, $ok_sort_keys, true ) ) {
	$ok_sort = 'start_asc';
}
$ok_has_view_opts = $ok_has_filter || 'start_asc' !== $ok_sort;

// Basis-Query-Args für Sortier-Links und Filter-Formulare.
$ok_query_args = [ 'page' => Menu::SLUG_DATA, 'section' => 'termine', 'ok_sort' => $ok_sort ];
if ( $ok_filter_active ) {
	$ok_query_args['ok_cal'] = $ok_filter_cals;
}
if ( '' !== $ok_title ) {
	$ok_query_args['ok_title'] = $ok_title;
}
if ( '' !== $ok_loc ) {
	$ok_query_args['ok_loc'] = $ok_loc;
}

/**
 * Spaltenkopf (Excel-Stil): Sortier-Link + optionales Filter-Panel.
 *
 * @param string $label    Spaltenname
 * @param string $col      Spalten-Key (start|end|title|calendar|location)
 * @param string $filter   '', 'text', 'title', 'location', 'calendar'
 */
$ok_render_th = static function ( string $label, string $col, string $filter = '' ) use ( $ok_sort, $ok_query_args, $ok_title, $ok_loc, $ok_filter_cals, $ok_calendars, $ok_filter_active ) {
	$ok_next   = ( $ok_sort === $col . '_asc' ) ? $col . '_desc' : $col . '_asc';
	$ok_active = str_starts_with( $ok_sort, $col . '_' );
	$ok_arrow  = $ok_active ? ( str_ends_with( $ok_sort, '_asc' ) ? '↑' : '↓' ) : '↕';
	$ok_sort_url = add_query_arg( array_merge( $ok_query_args, [ 'ok_sort' => $ok_next ] ), admin_url( 'admin.php' ) );

	// Parameter, die das Filter-Panel bereits enthält (nicht als hidden duplizieren).
	$ok_skip = [ 'title' => 'ok_title', 'location' => 'ok_loc', 'calendar' => 'ok_cal' ][ $filter ] ?? '';
	$ok_clear_args = $ok_query_args;
	unset( $ok_clear_args['ok_sort'], $ok_clear_args[ $ok_skip ] );
	$ok_clear_url = add_query_arg( $ok_clear_args, admin_url( 'admin.php' ) );

	ob_start();
	?>
	<span class="ok-th-inner">
		<a class="ok-sort-link<?php echo $ok_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $ok_sort_url ); ?>">
			<?php echo esc_html( $label ); ?>
			<span class="ok-sort-ind" aria-hidden="true"><?php echo esc_html( $ok_arrow ); ?></span>
		</a>
		<?php if ( '' !== $filter ) : ?>
		<details class="ok-col-filter">
			<summary aria-label="<?php echo esc_attr( sprintf( /* translators: %s: Spaltenname */ __( 'Filter %s', 'oikode-ct-suite' ), $label ) ); ?>">
				<svg class="ok-icon" width="12" height="12" viewBox="0 0 24 24" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
			</summary>
			<div class="ok-col-filter-panel">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="<?php echo esc_attr( Menu::SLUG_DATA ); ?>" />
					<input type="hidden" name="section" value="termine" />
					<?php foreach ( $ok_query_args as $ok_k => $ok_v ) : ?>
						<?php if ( 'page' === $ok_k || 'section' === $ok_k || $ok_k === $ok_skip ) : ?>
							<?php continue; ?>
						<?php endif; ?>
						<?php if ( 'ok_cal' === $ok_k ) : ?>
							<?php foreach ( (array) $ok_v as $ok_cid_h ) : ?>
								<input type="hidden" name="ok_cal[]" value="<?php echo esc_attr( $ok_cid_h ); ?>" />
							<?php endforeach; ?>
						<?php else : ?>
							<input type="hidden" name="<?php echo esc_attr( $ok_k ); ?>" value="<?php echo esc_attr( (string) $ok_v ); ?>" />
						<?php endif; ?>
					<?php endforeach; ?>

					<?php if ( 'calendar' === $filter ) : ?>
						<?php if ( empty( $ok_calendars ) ) : ?>
							<span class="ok-form-description"><?php esc_html_e( 'No calendars available.', 'oikode-ct-suite' ); ?></span>
						<?php else : ?>
							<?php foreach ( $ok_calendars as $ok_cal ) : ?>
								<?php
								$ok_cid    = (string) $ok_cal->calendar_id;
								$ok_in_flt = $ok_filter_active ? in_array( $ok_cid, $ok_filter_cals, true ) : true;
								$ok_color  = ! empty( $ok_cal->color ) ? $ok_cal->color : '#cccccc';
								?>
								<label>
									<input type="checkbox" name="ok_cal[]" value="<?php echo esc_attr( $ok_cid ); ?>" <?php checked( $ok_in_flt ); ?>>
									<span class="ok-cal-dot" style="background:<?php echo esc_attr( $ok_color ); ?>;"></span>
									<?php echo esc_html( $ok_cal->name ); ?>
								</label>
							<?php endforeach; ?>
							<span class="ok-form-description"><?php esc_html_e( 'No selection = all calendars.', 'oikode-ct-suite' ); ?></span>
						<?php endif; ?>
					<?php else : ?>
						<?php $ok_param = 'location' === $col ? 'ok_loc' : 'ok_title'; ?>
						<label class="ok-col-filter-label" for="ok_f_<?php echo esc_attr( $col ); ?>">
							<?php echo esc_html( $label ); ?>
						</label>
						<input type="search" id="ok_f_<?php echo esc_attr( $col ); ?>" name="<?php echo esc_attr( $ok_param ); ?>" value="<?php echo esc_attr( 'location' === $col ? $ok_loc : $ok_title ); ?>" placeholder="<?php esc_attr_e( 'Contains …', 'oikode-ct-suite' ); ?>">
					<?php endif; ?>

					<div class="ok-col-filter-actions">
						<button type="submit" class="ok-button ok-button-primary ok-button-small"><?php esc_html_e( 'Apply', 'oikode-ct-suite' ); ?></button>
						<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( $ok_clear_url ); ?>"><?php esc_html_e( 'Clear', 'oikode-ct-suite' ); ?></a>
					</div>
				</form>
			</div>
		</details>
		<?php endif; ?>
	</span>
	<?php
	return (string) ob_get_clean();
};

$ok_repo   = new EventsRepository();
$ok_events = $ok_have['events']
	? $ok_repo->upcoming_filtered( $ok_from, $ok_to, [
		'calendar_ids' => $ok_filter_cals,
		'title'        => $ok_title,
		'location'     => $ok_loc,
		'sort'         => $ok_sort,
	] )
	: [];
$ok_shown = count( $ok_events );
$ok_total = $ok_have['events'] ? $ok_repo->count_upcoming( $ok_from, $ok_to ) : 0;
?>
<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
		<h3><?php esc_html_e( 'Event preview', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">

		<p class="ok-card-detail">
			<?php
			printf(
				/* translators: 1: Anzahl angezeigter Termine, 2: Gesamtzahl, 3: von-datum, 4: bis-datum */
				$ok_has_view_opts
					? esc_html__( '%1$d of %2$d events in the sync period (%3$s – %4$s, filtered).', 'oikode-ct-suite' )
					: esc_html__( '%1$d of %2$d events in the sync period (%3$s – %4$s). The newest %5$d are shown.', 'oikode-ct-suite' ),
				(int) $ok_shown,
				(int) $ok_total,
				esc_html( Time::format( $ok_from, 'date' ) ),
				esc_html( Time::format( $ok_to, 'date' ) ),
				200
			);
			?>
			<?php if ( $ok_has_view_opts ) : ?>
				<a href="<?php echo esc_url( $ok_sec_url( 'termine' ) ); ?>" class="ok-button ok-button-secondary ok-button-small" style="margin-left:8px;">
					<?php esc_html_e( 'Reset filters', 'oikode-ct-suite' ); ?>
				</a>
			<?php endif; ?>
		</p>

		<?php if ( $ok_agenda_view > 0 && isset( $ok_with_agenda[ $ok_agenda_view ] ) ) : ?>
			<div class="ok-agenda-detail" style="margin-bottom:20px;padding:16px;border:1px solid var(--ok-admin-border,#e2e8f0);border-radius:8px;background:#fff;">
				<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
					<strong><?php esc_html_e( 'Agenda', 'oikode-ct-suite' ); ?></strong>
					<a href="<?php echo esc_url( $ok_sec_url( 'termine' ) ); ?>" class="ok-button ok-button-secondary ok-button-small"><?php esc_html_e( 'Close', 'oikode-ct-suite' ); ?></a>
				</div>
				<?php echo do_shortcode( '[okcts_agenda event="' . $ok_agenda_view . '" show_before="1"]' ); ?>
			</div>
		<?php endif; ?>

		<?php if ( empty( $ok_events ) ) : ?>
			<p class="ok-card-detail"><?php echo $ok_has_filter ? esc_html__( 'No events for the selected filters.', 'oikode-ct-suite' ) : esc_html__( 'No events in this period – sync first under “Calendars → Sync”.', 'oikode-ct-suite' ); ?></p>
		<?php else : ?>
			<table class="ok-table">
				<thead>
					<tr>
						<th><?php echo $ok_render_th( __( 'Start', 'oikode-ct-suite' ), 'start' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></th>
						<th><?php echo $ok_render_th( __( 'End', 'oikode-ct-suite' ), 'end' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></th>
						<th><?php echo $ok_render_th( __( 'Title', 'oikode-ct-suite' ), 'title', 'title' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></th>
						<th><?php echo $ok_render_th( __( 'Calendar', 'oikode-ct-suite' ), 'calendar', 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></th>
						<th><?php echo $ok_render_th( __( 'Location', 'oikode-ct-suite' ), 'location', 'location' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></th>
						<?php if ( $ok_agenda_on ) : ?>
							<th><?php esc_html_e( 'Agenda', 'oikode-ct-suite' ); ?></th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $ok_events as $ok_ev ) : ?>
						<?php
						$ok_cal_row  = $ok_cal_map[ (string) $ok_ev->calendar_id ] ?? null;
						$ok_cal_name = $ok_cal_row ? $ok_cal_row->name : '#' . $ok_ev->calendar_id;
						?>
						<tr>
							<td><?php echo esc_html( Time::format( (string) $ok_ev->start_datetime ) ); ?></td>
							<td><?php echo esc_html( ! empty( $ok_ev->end_datetime ) ? Time::format( (string) $ok_ev->end_datetime ) : '–' ); ?></td>
							<td>
								<strong><?php echo esc_html( $ok_ev->title ); ?></strong>
								<?php if ( ! empty( $ok_ev->appointment_description ) ) : ?>
									<br><span class="ok-form-description"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $ok_ev->appointment_description ), 12 ) ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $ok_cal_name ); ?></td>
							<td><?php echo esc_html( (string) ( $ok_ev->location_name ?? '' ) ); ?></td>
							<?php if ( $ok_agenda_on ) : ?>
								<td>
									<?php if ( isset( $ok_with_agenda[ (int) $ok_ev->id ] ) ) : ?>
									<a href="<?php echo esc_url( add_query_arg( 'agenda', (int) $ok_ev->id, $ok_sec_url( 'termine' ) ) ); ?>" class="ok-button ok-button-secondary ok-button-small" title="<?php esc_attr_e( 'Show agenda', 'oikode-ct-suite' ); ?>">
										<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
										<?php esc_html_e( 'Agenda', 'oikode-ct-suite' ); ?>
									</a>
									<?php else : ?>
										<span class="ok-form-description">–</span>
									<?php endif; ?>
								</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<div class="ok-card-footer">
		<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( $ok_sec_url( 'kalender' ) ); ?>">
			<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
			<?php esc_html_e( 'To the calendar selection', 'oikode-ct-suite' ); ?>
		</a>
	</div>
</div>
