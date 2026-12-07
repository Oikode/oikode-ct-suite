<?php
/**
 * Partial: Gruppen-Auswahl (Kalender & Termine ▸ Gruppen, ?section=gruppen).
 *
 * Welche synchronisierten Gruppen auf der Website erscheinen dürfen
 * (Shortcode [okcts_groups] / Block „ChurchTools: Gruppen"). Der Sync
 * läuft über die Synchronisations-Seite oder den Cron.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Api\Connection as ApiConnection;
use Oikode\CtSuite\Sync\GroupsRepository;

defined( 'ABSPATH' ) || exit;

$ok_gsettings = ApiConnection::instance()->settings();
$ok_enabled   = ! empty( $ok_gsettings['groups_enabled'] );
$ok_groups    = ( new GroupsRepository() )->all();
$ok_notice    = isset( $_GET['okcts_notice'] ) ? sanitize_key( wp_unslash( $_GET['okcts_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<?php if ( 'selection_saved' === $ok_notice ) : ?>
	<div class="ok-notice ok-notice-success"><p><?php esc_html_e( 'Gruppen-Auswahl gespeichert.', 'oikode-ct-suite' ); ?></p></div>
<?php endif; ?>
<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
		<h3><?php esc_html_e( 'Gruppen für die Website', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<p class="ok-form-description">
			<?php esc_html_e( 'Synchronisiert werden nur öffentliche Stammdaten (Name, Beschreibung, Treffzeit, Bild, Anmelde-Status) – keine Mitglieder. Was hier angehakt ist, darf auf der Website erscheinen; die Auswahl bleibt beim Sync erhalten.', 'oikode-ct-suite' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="okcts_kalender" />
			<input type="hidden" name="okcts_do" value="save_groups" />
			<input type="hidden" name="okcts_section" value="gruppen" />
			<?php wp_nonce_field( 'okcts_kalender' ); ?>
			<table class="ok-form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Gruppen-Synchronisation', 'oikode-ct-suite' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="groups_enabled" value="1" <?php checked( $ok_enabled ); ?> />
							<?php esc_html_e( 'Gruppen-Stammdaten synchronisieren', 'oikode-ct-suite' ); ?>
						</label>
					</td>
				</tr>
				<?php if ( $ok_groups ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Auf der Website zeigen', 'oikode-ct-suite' ); ?></th>
					<td>
						<?php foreach ( $ok_groups as $ok_g ) : ?>
							<label style="display:block;margin:3px 0;">
								<input type="checkbox" name="group_ids[]" value="<?php echo (int) $ok_g->group_id; ?>" <?php checked( ! empty( $ok_g->is_selected ) ); ?> />
								<strong><?php echo esc_html( $ok_g->name ); ?></strong>
								<?php if ( ! empty( $ok_g->is_hidden ) ) : ?>
									<span class="ok-form-description">(<?php esc_html_e( 'in CT versteckt', 'oikode-ct-suite' ); ?>)</span>
								<?php endif; ?>
								<?php if ( ! empty( $ok_g->is_public ) ) : ?>
									<span class="ok-form-description" style="color:#15803d;">· <?php esc_html_e( 'öffentliche Anmeldung in CT aktiv', 'oikode-ct-suite' ); ?></span>
								<?php endif; ?>
								<?php if ( ! empty( $ok_g->meeting_time ) || null !== $ok_g->weekday ) : ?>
									<span class="ok-form-description">· <?php echo esc_html( trim( (string) $ok_g->weekday . ' ' . (string) $ok_g->meeting_time ) ); ?></span>
								<?php endif; ?>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
				<?php else : ?>
				<tr>
					<td colspan="2">
						<p class="ok-form-description"><?php esc_html_e( 'Noch keine Gruppen synchronisiert – zuerst unter „Synchronisation" das Gruppenverzeichnis laden.', 'oikode-ct-suite' ); ?></p>
					</td>
				</tr>
				<?php endif; ?>
			</table>
			<p class="submit">
				<button type="submit" class="ok-button ok-button-primary"><?php esc_html_e( 'Speichern', 'oikode-ct-suite' ); ?></button>
			</p>
		</form>
	</div>
</div>
