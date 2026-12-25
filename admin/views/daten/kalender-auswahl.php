<?php
/**
 * Partial: Kalender & Auswahl (Sektion ?section=kalender).
 * Aufgerufen aus admin/views/daten.php – nutzt $ok_sec_url, $ok_conn, $ok_have.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Image\CalendarImageTemplates;
use Oikode\CtSuite\Sync\CalendarsRepository;

defined( 'ABSPATH' ) || exit;

$ok_calendars       = $ok_have['calendars'] ? ( new CalendarsRepository() )->all() : [];
$ok_templates       = CalendarImageTemplates::get_templates();
$ok_template_by_attachment = [];
foreach ( $ok_templates as $ok_tpl ) {
	if ( ! empty( $ok_tpl['attachment_id'] ) ) {
		$ok_template_by_attachment[ (int) $ok_tpl['attachment_id'] ] = $ok_tpl;
	}
}

// Termin-Anzahl pro Kalender (nur für die „synchronisiert"-Anzeige).
$ok_event_counts = [];
if ( $ok_have['events'] ) {
	global $wpdb;
	foreach ( (array) $wpdb->get_results( 'SELECT calendar_id, COUNT(*) AS c FROM ' . $wpdb->prefix . 'okct_events GROUP BY calendar_id' ) as $ok_cnt ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$ok_event_counts[ (string) $ok_cnt->calendar_id ] = (int) $ok_cnt->c;
	}
}

// Standard: nur Kalender zeigen, die synchronisiert werden
// (ausgewählt oder mit Terminen im Sync). ok_all=1 zeigt alle.
$ok_show_all   = isset( $_GET['ok_all'] ) && '1' === $_GET['ok_all']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ok_filtered   = array_values( array_filter(
	$ok_calendars,
	static function ( $ok_cal ) use ( $ok_event_counts ) {
		return (int) $ok_cal->is_selected
			|| ! empty( $ok_event_counts[ (string) $ok_cal->calendar_id ] );
	}
) );
$ok_visible    = $ok_show_all ? $ok_calendars : $ok_filtered;
if ( empty( $ok_visible ) ) {
	$ok_visible = $ok_calendars;
}
$ok_hidden_count = count( $ok_calendars ) - count( $ok_filtered );
?>
<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
		<h3><?php esc_html_e( 'Calendar & selection', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<?php if ( empty( $ok_calendars ) ) : ?>
			<p class="ok-card-detail">
				<?php esc_html_e( 'No calendars yet. Load the calendars from ChurchTools under “Sync”.', 'oikode-ct-suite' ); ?>
			</p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="okcts_kalender" />
				<input type="hidden" name="okcts_do" value="save_selection" />
				<input type="hidden" name="okcts_section" value="kalender" />
				<?php wp_nonce_field( 'okcts_kalender' ); ?>

				<p class="ok-card-detail">
					<?php
					if ( ! $ok_show_all && $ok_hidden_count > 0 ) {
						printf(
							/* translators: %d: Anzahl ausgeblendeter Kalender */
							esc_html__( 'Only calendars that are synced are shown. %d more calendars are hidden.', 'oikode-ct-suite' ),
							(int) $ok_hidden_count
						);
						echo ' ';
						printf(
							'<a href="%s">%s</a>',
							esc_url( add_query_arg( 'ok_all', '1', $ok_sec_url( 'kalender' ) ) ),
							esc_html__( 'Show all', 'oikode-ct-suite' )
						);
					} elseif ( $ok_show_all && $ok_hidden_count > 0 ) {
						esc_html_e( 'All calendars from ChurchTools.', 'oikode-ct-suite' );
						echo ' ';
						printf(
							'<a href="%s">%s</a>',
							esc_url( $ok_sec_url( 'kalender' ) ),
							esc_html__( 'Show synced only', 'oikode-ct-suite' )
						);
					} else {
						esc_html_e( 'Calendars that are synced: selected calendars and all with already synced events.', 'oikode-ct-suite' );
					}
					?>
				</p>

				<?php
				$ok_def_img_id  = (int) $ok_conn->get( 'default_image_id', 0 );
				$ok_def_img_url = $ok_def_img_id ? ( wp_get_attachment_image_url( $ok_def_img_id, 'thumbnail' ) ?: wp_get_attachment_url( $ok_def_img_id ) ) : '';
				?>
				<div class="ok-media-field" style="flex-direction:row;align-items:center;gap:10px;margin:0 0 14px;">
					<input type="hidden" class="ok-media-id" name="default_image_id" value="<?php echo esc_attr( (string) $ok_def_img_id ); ?>">
					<div class="ok-media-preview" style="flex:none;">
						<?php if ( $ok_def_img_url ) : ?>
							<img src="<?php echo esc_url( $ok_def_img_url ); ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:6px;">
						<?php else : ?>
							<span class="ok-form-description"><?php esc_html_e( 'No image', 'oikode-ct-suite' ); ?></span>
						<?php endif; ?>
					</div>
					<div>
						<div style="display:flex;gap:6px;flex-wrap:wrap;">
							<button type="button" class="ok-button ok-button-secondary ok-button-small ok-media-select" data-title="<?php esc_attr_e( 'Choose default image', 'oikode-ct-suite' ); ?>">
								<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
								<?php esc_html_e( 'Choose', 'oikode-ct-suite' ); ?>
							</button>
							<button type="button" class="ok-button ok-button-danger ok-button-small ok-media-remove" <?php echo $ok_def_img_id ? '' : 'style="display:none;"'; ?>>
								<?php esc_html_e( 'Remove', 'oikode-ct-suite' ); ?>
							</button>
						</div>
						<span class="ok-form-description"><?php esc_html_e( 'Default image – fallback for events and calendars without their own image.', 'oikode-ct-suite' ); ?></span>
					</div>
				</div>

				<table class="ok-table">
					<thead>
						<tr>
							<th style="width:48px;"></th>
							<th><?php esc_html_e( 'Color', 'oikode-ct-suite' ); ?></th>
							<th><?php esc_html_e( 'Calendar', 'oikode-ct-suite' ); ?></th>
							<th><?php esc_html_e( 'CT ID', 'oikode-ct-suite' ); ?></th>
							<th><?php esc_html_e( 'Visible', 'oikode-ct-suite' ); ?></th>
							<th><?php esc_html_e( 'Image', 'oikode-ct-suite' ); ?></th>
							<th><?php esc_html_e( 'Template', 'oikode-ct-suite' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $ok_visible as $ok_cal ) : ?>
							<?php
							$ok_cid   = (string) $ok_cal->calendar_id;
							$ok_color = ! empty( $ok_cal->color ) ? $ok_cal->color : '#cccccc';
							?>
							<tr>
								<td>
									<input type="checkbox" name="calendar_ids[]" value="<?php echo esc_attr( $ok_cid ); ?>" <?php checked( (int) $ok_cal->is_selected ); ?> aria-label="<?php echo esc_attr( $ok_cal->name ); ?>">
								</td>
								<td><span style="display:inline-block;width:16px;height:16px;border-radius:4px;background:<?php echo esc_attr( $ok_color ); ?>;"></span></td>
								<td>
									<strong><?php echo esc_html( $ok_cal->name ); ?></strong>
									<?php if ( ! empty( $ok_cal->name_translated ) && $ok_cal->name_translated !== $ok_cal->name ) : ?>
										<br><span class="ok-form-description"><?php echo esc_html( $ok_cal->name_translated ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $ok_event_counts[ $ok_cid ] ) ) : ?>
										<br><span class="ok-form-description"><?php echo esc_html( sprintf( /* translators: %d: Anzahl Termine */ _n( '%d event', '%d events', (int) $ok_event_counts[ $ok_cid ], 'oikode-ct-suite' ), (int) $ok_event_counts[ $ok_cid ] ) ); ?></span>
									<?php endif; ?>
								</td>
								<td><code><?php echo esc_html( $ok_cid ); ?></code></td>
								<td><?php echo $ok_cal->is_public ? esc_html__( 'Yes', 'oikode-ct-suite' ) : esc_html__( 'No', 'oikode-ct-suite' ); ?></td>
								<td>
									<?php
									$ok_img_id  = (int) ( $ok_cal->calendar_image_id ?? 0 );
									$ok_img_url = $ok_img_id ? ( wp_get_attachment_image_url( $ok_img_id, 'thumbnail' ) ?: wp_get_attachment_url( $ok_img_id ) ) : '';
									?>
									<div class="ok-media-field" style="flex-direction:row;align-items:center;gap:10px;">
										<input type="hidden" class="ok-media-id" name="calendar_images[<?php echo esc_attr( $ok_cid ); ?>]" value="<?php echo esc_attr( (string) $ok_img_id ); ?>">
										<div class="ok-media-preview" style="flex:none;">
											<?php if ( $ok_img_url ) : ?>
												<img src="<?php echo esc_url( $ok_img_url ); ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:6px;">
											<?php else : ?>
												<span class="ok-form-description"><?php esc_html_e( 'No image', 'oikode-ct-suite' ); ?></span>
											<?php endif; ?>
										</div>
										<div style="display:flex;gap:6px;flex-wrap:wrap;">
											<button type="button" class="ok-button ok-button-secondary ok-button-small ok-media-select" data-title="<?php esc_attr_e( 'Choose calendar image', 'oikode-ct-suite' ); ?>">
												<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
												<?php esc_html_e( 'Choose', 'oikode-ct-suite' ); ?>
											</button>
											<button type="button" class="ok-button ok-button-danger ok-button-small ok-media-remove" <?php echo $ok_img_id ? '' : 'style="display:none;"'; ?>>
												<?php esc_html_e( 'Remove', 'oikode-ct-suite' ); ?>
											</button>
										</div>
									</div>
								</td>
								<td>
									<?php $ok_tpl_sel = $ok_template_by_attachment[ $ok_img_id ]['key'] ?? ''; ?>
									<select class="ok-template-select" aria-label="<?php esc_attr_e( 'Template', 'oikode-ct-suite' ); ?>">
										<option value=""><?php esc_html_e( 'Custom selection', 'oikode-ct-suite' ); ?></option>
										<?php foreach ( $ok_templates as $ok_tpl ) : ?>
											<option
												value="<?php echo esc_attr( (string) $ok_tpl['attachment_id'] ); ?>"
												data-image-url="<?php echo esc_url( $ok_tpl['preview_url'] ); ?>"
												<?php selected( $ok_tpl_sel, $ok_tpl['key'] ); ?>
											>
												<?php echo esc_html( $ok_tpl['name'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<div class="ok-submit">
					<button type="submit" class="ok-button ok-button-primary">
						<svg class="ok-icon" width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
						<?php esc_html_e( 'Save selection', 'oikode-ct-suite' ); ?>
					</button>
				</div>
			</form>
		<?php endif; ?>
	</div>
	<div class="ok-card-footer">
		<a class="ok-button ok-button-secondary ok-button-small" href="<?php echo esc_url( $ok_sec_url( 'sync' ) ); ?>">
			<svg class="ok-icon" width="13" height="13" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
			<?php esc_html_e( 'To sync', 'oikode-ct-suite' ); ?>
		</a>
	</div>
</div>
