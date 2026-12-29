<?php
/**
 * Partial: Beiträge-Konfiguration (Beiträge ▸ Konfiguration).
 *
 * Master-Schalter, Zieltyp (CPT/Beitrag/Seite), Quell-Gruppen-Auswahl
 * und manueller Sync-Trigger mit Statistik.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Api\Connection as ApiConnection;
use Oikode\CtSuite\Sync\GroupsRepository;
use Oikode\CtSuite\Sync\CtPostsRepository;
use Oikode\CtSuite\Sync\SyncState;

defined( 'ABSPATH' ) || exit;

$ok_settings   = ApiConnection::instance()->settings();
$ok_enabled    = ! empty( $ok_settings['posts_enabled'] );
$ok_target     = (string) ( $ok_settings['posts_target_type'] ?? 'cpt' );
$ok_source_ids = array_map( 'absint', (array) ( $ok_settings['posts_group_ids'] ?? [] ) );
$ok_ct_groups  = ( new GroupsRepository() )->all();
$ok_mapped     = count( ( new CtPostsRepository() )->all() );
$ok_last       = SyncState::last_sync( 'posts' );
$ok_stats      = SyncState::stats( 'posts' );

// Rückfrage nach Deaktivierung: Bestandsdaten löschen oder behalten?
$ok_cleanup_ask = '1' === ( isset( $_GET['cleanup_ask'] ) ? sanitize_key( wp_unslash( $_GET['cleanup_ask'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<?php if ( $ok_cleanup_ask && $ok_mapped > 0 ) : ?>
<div class="ok-card ok-card-wide" style="border-color:#f59e0b;">
	<div class="ok-card-body">
		<h4 style="margin-top:0;"><?php esc_html_e( 'Sync disabled – what about the data?', 'oikode-ct-suite' ); ?></h4>
		<p>
			<?php
			printf(
				/* translators: %d: Anzahl importierter Beiträge */
				esc_html__( 'There are still %d imported posts. Deleting permanently removes the WordPress posts (images remain in the media library); a new sync can restore everything. Keeping leaves everything unchanged.', 'oikode-ct-suite' ),
				(int) $ok_mapped
			);
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:10px;">
			<input type="hidden" name="action" value="okcts_beitraege" />
			<input type="hidden" name="okcts_do" value="cleanup_data" />
			<input type="hidden" name="okcts_section" value="konfiguration" />
			<?php wp_nonce_field( 'okcts_beitraege' ); ?>
			<button type="submit" name="cleanup_decision" value="delete" class="ok-button" style="background:#b91c1c;color:#fff;border-color:#b91c1c;">
				<?php esc_html_e( 'Permanently delete posts', 'oikode-ct-suite' ); ?>
			</button>
			<button type="submit" name="cleanup_decision" value="keep" class="ok-button ok-button-secondary">
				<?php esc_html_e( 'Keep data', 'oikode-ct-suite' ); ?>
			</button>
		</form>
	</div>
</div>
<?php endif; ?>
<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5h10M11 9h7M11 13h4M3 5v14l3.5-2L10 19V5l-3.5 2z"/></svg></span>
		<h3><?php esc_html_e( 'Post sync', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<p class="ok-form-description">
			<?php esc_html_e( 'Posts from the selected ChurchTools groups are created as native WordPress posts: first image as featured image, further images as gallery, text as paragraphs (Gutenberg blocks). The selection of source groups is the publishing decision – the author is not carried over.', 'oikode-ct-suite' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="okcts_beitraege" />
			<input type="hidden" name="okcts_do" value="save_config" />
			<input type="hidden" name="okcts_section" value="konfiguration" />
			<?php wp_nonce_field( 'okcts_beitraege' ); ?>
			<?php if ( ! $ok_enabled ) : ?>
				<p class="ok-form-description" style="margin-bottom:12px;">
					<?php
					printf(
						/* translators: %s: Link zu Einstellungen → Module */
						esc_html__( 'The posts module is disabled. Enable it under %s.', 'oikode-ct-suite' ),
						'<a href="' . esc_url( add_query_arg( [ 'page' => Menu::SLUG_SETTINGS, 'section' => 'module' ], admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Settings → Modules', 'oikode-ct-suite' ) . '</a>'
					);
					?>
				</p>
			<?php endif; ?>
			<table class="ok-form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Create posts as', 'oikode-ct-suite' ); ?></th>
					<td>
						<?php
						$ok_targets = [
							'cpt'  => __( 'CT post (own content type “ct_beitrag”, archive at /aktuelles/)', 'oikode-ct-suite' ),
							'post' => __( 'Post (native WordPress blog)', 'oikode-ct-suite' ),
							'page' => __( 'Page', 'oikode-ct-suite' ),
						];
						foreach ( $ok_targets as $ok_tkey => $ok_tlabel ) :
							?>
							<label style="display:block;margin:3px 0;">
								<input type="radio" name="posts_target_type" value="<?php echo esc_attr( $ok_tkey ); ?>" <?php checked( $ok_target, $ok_tkey ); ?> />
								<?php echo esc_html( $ok_tlabel ); ?>
							</label>
						<?php endforeach; ?>
						<p class="ok-form-description"><?php esc_html_e( 'Recommendation: dedicated content type – cleanly separated from the blog. Switching does not automatically move existing posts.', 'oikode-ct-suite' ); ?></p>
					</td>
				</tr>
				<?php if ( 'post' === $ok_target ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Categories', 'oikode-ct-suite' ); ?></th>
					<td>
						<?php
						$ok_cat_ids = array_map( 'absint', (array) ( $ok_settings['posts_category_ids'] ?? [] ) );
						$ok_cats    = get_categories( [ 'hide_empty' => false ] );
						?>
						<?php if ( $ok_cats ) : ?>
							<?php foreach ( $ok_cats as $ok_cat ) : ?>
								<label style="display:block;margin:3px 0;">
									<input type="checkbox" name="posts_category_ids[]" value="<?php echo (int) $ok_cat->term_id; ?>" <?php checked( in_array( (int) $ok_cat->term_id, $ok_cat_ids, true ) ); ?> />
									<?php echo esc_html( $ok_cat->name ); ?>
								</label>
							<?php endforeach; ?>
							<p class="ok-form-description"><?php esc_html_e( 'Imported posts get assigned the checked WordPress categories (only applies to target type “post”).', 'oikode-ct-suite' ); ?></p>
						<?php else : ?>
							<p class="ok-form-description"><?php esc_html_e( 'No categories available.', 'oikode-ct-suite' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Source groups', 'oikode-ct-suite' ); ?></th>
					<td>
						<?php if ( $ok_ct_groups ) : ?>
							<?php foreach ( $ok_ct_groups as $ok_g ) : ?>
								<label style="display:block;margin:3px 0;">
									<input type="checkbox" name="posts_group_ids[]" value="<?php echo (int) $ok_g->group_id; ?>" <?php checked( in_array( (int) $ok_g->group_id, $ok_source_ids, true ) ); ?> />
									<strong><?php echo esc_html( $ok_g->name ); ?></strong>
									<?php if ( ! empty( $ok_g->is_hidden ) ) : ?>
										<span class="ok-form-description">(<?php esc_html_e( 'hidden in CT', 'oikode-ct-suite' ); ?>)</span>
									<?php endif; ?>
								</label>
							<?php endforeach; ?>
							<p class="ok-form-description"><?php esc_html_e( 'Only posts from the checked groups are imported. Tip: in ChurchTools a dedicated group (e.g. “Homepage”) works well as an editorial collection point for website posts.', 'oikode-ct-suite' ); ?></p>
						<?php else : ?>
							<p class="ok-form-description">
								<?php
								printf(
									/* translators: %s: Link zum Kalender-&-Termine-Bereich */
									esc_html__( 'No groups synced yet – please load the group directory under %s first.', 'oikode-ct-suite' ),
									'<a href="' . esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_DATA . '&section=sync' ) ) . '">' . esc_html__( 'Calendars & events → Sync', 'oikode-ct-suite' ) . '</a>'
								);
								?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<p class="submit">
				<button type="submit" class="ok-button ok-button-primary"><?php esc_html_e( 'Save', 'oikode-ct-suite' ); ?></button>
			</p>
		</form>
	</div>
</div>

<div class="ok-card ok-card-wide">
	<div class="ok-card-header">
		<span class="ok-card-icon"><svg class="ok-icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg></span>
		<h3><?php esc_html_e( 'Sync', 'oikode-ct-suite' ); ?></h3>
	</div>
	<div class="ok-card-body">
		<?php if ( $ok_last ) : ?>
			<p>
				<?php
				printf(
					/* translators: 1: Zeitpunkt, 2: Anzahl importierter Beiträge */
					esc_html__( 'Last sync: %1$s – %2$d posts in the database.', 'oikode-ct-suite' ),
					esc_html( $ok_last ),
					(int) $ok_mapped
				);
				?>
			</p>
			<?php if ( is_array( $ok_stats ) ) : ?>
				<p class="ok-form-description">
					<?php
					$ok_parts = [];
					foreach ( [
						'posts_created' => __( 'new', 'oikode-ct-suite' ),
						'posts_updated' => __( 'updated', 'oikode-ct-suite' ),
						'posts_skipped' => __( 'unchanged', 'oikode-ct-suite' ),
						'posts_expired' => __( 'withdrawn', 'oikode-ct-suite' ),
						'posts_removed' => __( 'removed', 'oikode-ct-suite' ),
						'errors'        => __( 'Error', 'oikode-ct-suite' ),
					] as $ok_key => $ok_label ) {
						$ok_val = (int) ( $ok_stats[ $ok_key ] ?? 0 );
						if ( $ok_val > 0 || 'errors' === $ok_key ) {
							$ok_parts[] = $ok_val . ' ' . $ok_label;
						}
					}
					echo esc_html( implode( ' · ', $ok_parts ) );
					?>
				</p>
			<?php endif; ?>
		<?php else : ?>
			<p class="ok-form-description"><?php esc_html_e( 'Never synced.', 'oikode-ct-suite' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px;">
			<input type="hidden" name="action" value="okcts_sync" />
			<input type="hidden" name="okcts_do" value="sync_posts" />
			<input type="hidden" name="okcts_page" value="beitraege" />
			<input type="hidden" name="okcts_section" value="konfiguration" />
			<?php wp_nonce_field( 'okcts_sync' ); ?>
			<button type="submit" class="ok-button ok-button-secondary" <?php disabled( ! $ok_enabled || ! $ok_source_ids ); ?>>
				<?php esc_html_e( 'Sync posts now', 'oikode-ct-suite' ); ?>
			</button>
			<?php if ( ! $ok_enabled ) : ?>
				<p class="ok-form-description">
					<?php
					printf(
						/* translators: %s: Link zu Einstellungen → Module */
						esc_html__( 'The posts module is disabled – enable it under %s.', 'oikode-ct-suite' ),
						'<a href="' . esc_url( add_query_arg( [ 'page' => Menu::SLUG_SETTINGS, 'section' => 'module' ], admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Settings → Modules', 'oikode-ct-suite' ) . '</a>'
					);
					?>
				</p>
			<?php elseif ( ! $ok_ct_groups ) : ?>
				<p class="ok-form-description">
					<?php
					printf(
						/* translators: %s: Link zum Sync-Bereich */
						esc_html__( 'No groups synced yet – please load the group directory under %s first.', 'oikode-ct-suite' ),
						'<a href="' . esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_DATA . '&section=sync' ) ) . '">' . esc_html__( 'Calendars & events → Sync', 'oikode-ct-suite' ) . '</a>'
					);
					?>
				</p>
			<?php elseif ( ! $ok_source_ids ) : ?>
				<p class="ok-form-description"><?php esc_html_e( 'Please choose at least one source group above.', 'oikode-ct-suite' ); ?></p>
			<?php endif; ?>
		</form>
	</div>
</div>
