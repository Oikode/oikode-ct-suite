<?php
/**
 * Partial: Ablauf/Agenda-Konfiguration (Kalender & Termine, Sektion ?section=ablauf).
 *
 * Steuert den Agenda-Sync (Ablaufpläne + Lieder der Gottesdienste):
 * ein-/ausschalten und optional auf bestimmte Kalender beschränken.
 * Die Ausgabe-Filter (types/only/exclude) sind keine Einstellung,
 * sondern Attribute des Shortcodes/Blocks – siehe Dokumentation.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Api\Connection as ApiConnection;
use Oikode\CtSuite\Sync\AgendasRepository;
use Oikode\CtSuite\Sync\CalendarsRepository;

defined( 'ABSPATH' ) || exit;

$ok_asettings = ApiConnection::instance()->settings();
$ok_anotice   = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$ok_acalendars  = ( new CalendarsRepository() )->all();
$ok_agenda_cals = array_map( 'strval', (array) ( $ok_asettings['agenda_calendars'] ?? [] ) );
$ok_aenabled    = ! empty( $ok_asettings['agenda_enabled'] );

// Statistik zum Sync-Stand.
$ok_astats = null;
if ( $ok_aenabled ) {
	global $wpdb;
	$ok_astats = [
		'agendas' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}okct_agendas" ), // phpcs:ignore
		'items'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}okct_agenda_items" ), // phpcs:ignore
		'songs'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}okct_songs" ), // phpcs:ignore
	];
}
?>
<?php if ( 'selection_saved' === $ok_anotice ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Ablauf-Einstellungen gespeichert.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>
<div class="ok-card">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg></span>
		<h3><?php esc_html_e( 'Ablauf (Agenda)', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<p class="ok-form-description">
			<?php esc_html_e( 'Ablaufpläne und Lieder der Gottesdienste werden pro Termin aus ChurchTools geholt (zwei API-Anfragen je Termin). Ausgegeben werden sie mit dem Shortcode [okcts_agenda] oder dem Block „ChurchTools: Ablauf" – Ausschnitte wie „nur Predigttext" steuerst du dort über die Attribute types/only/exclude.', 'oikode-ct-suite' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="okcts_kalender" />
			<input type="hidden" name="okcts_do" value="save_ablauf" />
			<input type="hidden" name="okcts_section" value="ablauf" />
			<?php wp_nonce_field( 'okcts_kalender' ); ?>
			<table class="ok-form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Agenda-Synchronisation', 'oikode-ct-suite' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="agenda_enabled" value="1" <?php checked( $ok_aenabled ); ?> />
							<?php esc_html_e( 'Ablaufpläne und Lieder synchronisieren', 'oikode-ct-suite' ); ?>
						</label>
						<?php if ( null !== $ok_astats ) : ?>
							<p class="ok-form-description" style="margin-top:6px;">
								<?php
								printf(
									/* translators: 1: Agenden, 2: Ablauf-Einträge, 3: Lieder */
									esc_html__( 'Sync-Stand: %1$d Agenden mit %2$d Einträgen, %3$d Lieder in der Datenbank.', 'oikode-ct-suite' ),
									(int) $ok_astats['agendas'],
									(int) $ok_astats['items'],
									(int) $ok_astats['songs']
								);
								?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
				<?php if ( ! empty( $ok_acalendars ) ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Kalender', 'oikode-ct-suite' ); ?></th>
					<td>
						<p class="ok-form-description" style="margin-top:0;">
							<?php esc_html_e( 'Agenden nur für Termine dieser Kalender holen. Keine Auswahl = alle synchronisierten Kalender.', 'oikode-ct-suite' ); ?>
						</p>
						<?php foreach ( $ok_acalendars as $ok_acal ) : ?>
							<label style="display:block;margin:2px 0;">
								<input type="checkbox" name="agenda_calendars[]" value="<?php echo esc_attr( (string) $ok_acal->calendar_id ); ?>" <?php checked( in_array( (string) $ok_acal->calendar_id, $ok_agenda_cals, true ) ); ?> />
								<?php echo esc_html( $ok_acal->name ); ?>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><label for="agenda_include"><?php esc_html_e( 'Nur einblenden', 'oikode-ct-suite' ); ?></label></th>
					<td>
						<input type="text" id="agenda_include" name="agenda_include" class="regular-text" value="<?php echo esc_attr( (string) ( $ok_asettings['agenda_include'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'z. B. Begrüßung, Predigt, Lesung, Gebet', 'oikode-ct-suite' ); ?>" />
						<p class="ok-form-description">
							<?php esc_html_e( 'Freigabeliste (Whitelist): Ist sie gesetzt, erscheinen grundsätzlich nur Einträge, deren Titel eines dieser Muster enthält – alles andere bleibt verborgen, egal an welcher Stelle. Leer = keine Einschränkung. Kommasepariert, Teilstring-Suche, „*" als Platzhalter. Sicherer Ansatz für die öffentliche Website: Neue/umbenannte Einträge in ChurchTools (etwa mit Personennamen) sind damit automatisch unsichtbar, bis sie freigegeben werden. Für interne Seiten kann ein Shortcode die Liste mit global_filter="0" umgehen.', 'oikode-ct-suite' ); ?>
						</p>
						<?php
						// Vorschläge aus den tatsächlich synchronisierten Einträgen.
						global $wpdb;
						$ok_title_rows = $wpdb->get_results( "SELECT title, type, COUNT(*) AS cnt FROM {$wpdb->prefix}okct_agenda_items WHERE title != '' GROUP BY title ORDER BY cnt DESC, title LIMIT 60" ); // phpcs:ignore
						if ( $ok_title_rows ) :
							?>
						<details style="margin-top:8px;">
							<summary style="cursor:pointer;"><?php
								printf(
									/* translators: %d: Anzahl verschiedener Eintrags-Titel */
									esc_html__( 'Titel in den synchronisierten Agenden (%d) – anklicken zum Übernehmen', 'oikode-ct-suite' ),
									count( $ok_title_rows )
								);
							?></summary>
							<div style="margin-top:6px;display:flex;flex-wrap:wrap;gap:4px;">
								<?php foreach ( $ok_title_rows as $ok_tr ) : ?>
									<button type="button" class="ok-button ok-button-secondary ok-button-small okcts-include-suggestion" data-title="<?php echo esc_attr( trim( (string) $ok_tr->title ) ); ?>" title="<?php echo esc_attr( sprintf( '%s · %dx', $ok_tr->type, (int) $ok_tr->cnt ) ); ?>"><?php echo esc_html( mb_strimwidth( trim( (string) $ok_tr->title ), 0, 40, '…' ) ); ?></button>
								<?php endforeach; ?>
							</div>
						</details>
						<script>
						document.addEventListener('click',function(e){
							var b=e.target.closest('.okcts-include-suggestion');
							if(!b)return;
							var f=document.getElementById('agenda_include');
							var parts=f.value.split(',').map(function(s){return s.trim();}).filter(Boolean);
							if(parts.indexOf(b.dataset.title)===-1){parts.push(b.dataset.title);}
							f.value=parts.join(', ');
						});
						</script>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<p class="submit">
				<button type="submit" class="ok-button ok-button-primary"><?php esc_html_e( 'Speichern', 'oikode-ct-suite' ); ?></button>
			</p>
		</form>
	</div>
</div>
