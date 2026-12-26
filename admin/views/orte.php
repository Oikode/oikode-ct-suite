<?php
/**
 * View: Orte – kuratierte Adress-Entitäten für Termine.
 *
 * Termine verweisen per location_id auf einen Ort; die gepflegte
 * Adresse wird in die Termine propagiert. Räume können über den
 * Parent-Ort die Gebäudeadresse erben.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Admin\Locations;
use Oikode\CtSuite\Admin\Menu;
use Oikode\CtSuite\Sync\LocationsRepository;

defined( 'ABSPATH' ) || exit;

$ok_repo   = new LocationsRepository();
$ok_locs   = $ok_repo->all();
$ok_edit   = isset( $_GET['okcts_loc_edit'] ) ? (int) $_GET['okcts_loc_edit'] : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ok_new    = isset( $_GET['okcts_loc_new'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ok_msg    = isset( $_GET['okcts_loc_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['okcts_loc_msg'] ) ) : ''; // phpcs:ignore
$ok_edit_l = $ok_edit ? $ok_repo->get( $ok_edit ) : null;

$ok_msg_map = [
	'geocoded' => [ 'success', __( 'Coordinates determined via OpenStreetMap and applied to the linked events.', 'oikode-ct-suite' ) ],
	'deleted'  => [ 'success', __( 'Location deleted – linked events keep their data but no longer reference it.', 'oikode-ct-suite' ) ],
	'err_geo'  => [ 'error',   __( 'Geocoding found no result – check street/zip/city or enter coordinates manually.', 'oikode-ct-suite' ) ],
	'err_name' => [ 'error',   __( 'Name is required.', 'oikode-ct-suite' ) ],
];
if ( str_starts_with( (string) $ok_msg, 'bulk_deleted_' ) ) {
	$ok_msg_map[ $ok_msg ] = [ 'success', sprintf( /* translators: %d: count */ __( '%d locations deleted.', 'oikode-ct-suite' ), (int) substr( (string) $ok_msg, 13 ) ) ];
}
?>
<?php
$ok_page_title = __( 'Locations', 'oikode-ct-suite' );
$ok_page_desc  = __( 'Curated addresses for event locations. Events are matched automatically by ChurchTools resource or name; the maintained address is propagated to all linked events. Map links are only rendered for locations with a real address or coordinates.', 'oikode-ct-suite' );
?>

<?php if ( '' !== $ok_msg ) : ?>
	<?php
	$ok_m = $ok_msg_map[ $ok_msg ] ?? null;
	if ( ! $ok_m && str_starts_with( $ok_msg, 'saved_' ) ) {
		$ok_m = [ 'success', sprintf( __( 'Saved – address applied to %d linked events.', 'oikode-ct-suite' ), (int) substr( $ok_msg, 6 ) ) ];
	} elseif ( ! $ok_m && str_starts_with( $ok_msg, 'relinked_' ) ) {
		$ok_m = [ 'success', sprintf( __( '%d events newly linked to locations.', 'oikode-ct-suite' ), (int) substr( $ok_msg, 9 ) ) ];
	}
	if ( $ok_m ) :
		?>
		<div class="ok-notice ok-notice-<?php echo esc_attr( $ok_m[0] ); ?>"><p><?php echo esc_html( $ok_m[1] ); ?></p></div>
	<?php endif; ?>
<?php endif; ?>

<?php if ( $ok_edit_l || $ok_new ) : ?>
	<?php
	$ok_l       = $ok_edit_l ?: (object) [ 'id' => 0, 'name' => '', 'aliases' => '', 'parent_id' => null, 'street' => '', 'zip' => '', 'city' => '', 'country' => '', 'latitude' => '', 'longitude' => '', 'is_manual' => 0, 'geocoded_at' => null ];
	$ok_aliases = implode( "\n", LocationsRepository::aliases_of( $ok_l ) );
	$ok_save    = Locations::action_url( 'save', (int) $ok_l->id );
	?>
	<div class="ok-card ok-card-wide">
		<div class="ok-card-header"><h3><?php echo $ok_edit_l ? esc_html__( 'Edit location', 'oikode-ct-suite' ) : esc_html__( 'New location', 'oikode-ct-suite' ); ?></h3></div>
		<div class="ok-card-body">
			<form method="post" action="<?php echo esc_url( $ok_save ); ?>">
				<table class="ok-table form-table"><tbody>
					<tr>
						<th scope="row"><label for="ok-loc-name"><?php esc_html_e( 'Name', 'oikode-ct-suite' ); ?></label></th>
						<td><input id="ok-loc-name" name="name" type="text" class="regular-text" required value="<?php echo esc_attr( $ok_l->name ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ok-loc-aliases"><?php esc_html_e( 'Name variants', 'oikode-ct-suite' ); ?></label></th>
						<td>
							<textarea id="ok-loc-aliases" name="aliases" rows="3" class="large-text"><?php echo esc_textarea( $ok_aliases ); ?></textarea>
							<p class="description"><?php esc_html_e( 'One per line – alternative ChurchTools location names that should match this location.', 'oikode-ct-suite' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ok-loc-parent"><?php esc_html_e( 'Parent location', 'oikode-ct-suite' ); ?></label></th>
						<td>
							<select id="ok-loc-parent" name="parent_id">
								<option value=""><?php esc_html_e( '— none —', 'oikode-ct-suite' ); ?></option>
								<?php foreach ( $ok_locs as $ok_p ) : ?>
									<?php if ( (int) $ok_p->id === (int) $ok_l->id ) { continue; } ?>
									<option value="<?php echo (int) $ok_p->id; ?>" <?php selected( (int) $ok_l->parent_id, (int) $ok_p->id ); ?>><?php echo esc_html( $ok_p->name ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'E.g. a room inherits the address of the building – empty fields fall back to the parent.', 'oikode-ct-suite' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ok-loc-street"><?php esc_html_e( 'Street', 'oikode-ct-suite' ); ?></label></th>
						<td><input id="ok-loc-street" name="street" type="text" class="regular-text" value="<?php echo esc_attr( (string) $ok_l->street ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Zip / City', 'oikode-ct-suite' ); ?></th>
						<td>
							<input name="zip" type="text" style="width:90px" placeholder="<?php esc_attr_e( 'Zip', 'oikode-ct-suite' ); ?>" value="<?php echo esc_attr( (string) $ok_l->zip ); ?>">
							<input name="city" type="text" class="regular-text" placeholder="<?php esc_attr_e( 'City', 'oikode-ct-suite' ); ?>" value="<?php echo esc_attr( (string) $ok_l->city ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ok-loc-country"><?php esc_html_e( 'Country', 'oikode-ct-suite' ); ?></label></th>
						<td><input id="ok-loc-country" name="country" type="text" class="regular-text" value="<?php echo esc_attr( (string) $ok_l->country ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Coordinates', 'oikode-ct-suite' ); ?></th>
						<td>
							<input name="latitude" type="text" style="width:130px" placeholder="<?php esc_attr_e( 'Latitude', 'oikode-ct-suite' ); ?>" value="<?php echo esc_attr( (string) $ok_l->latitude ); ?>">
							<input name="longitude" type="text" style="width:130px" placeholder="<?php esc_attr_e( 'Longitude', 'oikode-ct-suite' ); ?>" value="<?php echo esc_attr( (string) $ok_l->longitude ); ?>">
							<?php if ( $ok_edit_l ) : ?>
								<a class="button" href="<?php echo esc_url( Locations::action_url( 'geocode', (int) $ok_l->id ) ); ?>"><?php esc_html_e( 'Geocode via OpenStreetMap', 'oikode-ct-suite' ); ?></a>
							<?php endif; ?>
							<p class="description"><?php esc_html_e( 'Required for the embedded map. Can be filled automatically via geocoding.', 'oikode-ct-suite' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Curated', 'oikode-ct-suite' ); ?></th>
						<td>
							<label><input type="checkbox" name="is_manual" value="1" <?php checked( (int) $ok_l->is_manual, 1 ); ?>>
							<?php esc_html_e( 'Maintained manually – sync must not overwrite this address', 'oikode-ct-suite' ); ?></label>
						</td>
					</tr>
				</tbody></table>
				<p class="submit">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'oikode-ct-suite' ); ?></button>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_ORTE ) ); ?>"><?php esc_html_e( 'Cancel', 'oikode-ct-suite' ); ?></a>
					<?php if ( $ok_edit_l ) : ?>
						<a class="button button-link-delete" href="<?php echo esc_url( Locations::action_url( 'delete', (int) $ok_l->id ) ); ?>"
							onclick="return confirm('<?php echo esc_js( __( 'Really delete this location? Linked events keep their current values but lose the reference.', 'oikode-ct-suite' ) ); ?>');">
							<?php esc_html_e( 'Delete', 'oikode-ct-suite' ); ?>
						</a>
					<?php endif; ?>
				</p>
			</form>
		</div>
	</div>
<?php else : ?>
	<p>
		<a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'okcts_loc_new', '1', admin_url( 'admin.php?page=' . Menu::SLUG_ORTE ) ) ); ?>"><?php esc_html_e( 'New location', 'oikode-ct-suite' ); ?></a>
		<a class="button" href="<?php echo esc_url( Locations::action_url( 'relink' ) ); ?>"><?php esc_html_e( 'Re-link events', 'oikode-ct-suite' ); ?></a>
	</p>

	<?php if ( $ok_locs ) : ?>
	<form id="okcts-bulk-locs" class="ok-bulk-bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=okcts_location&do=bulk_delete&id=0' ) ); ?>" onsubmit="return this.do.value !== '' && ( this.do.value !== 'bulk_delete' || confirm('<?php echo esc_js( __( 'Really delete the selected locations? Linked events keep their current values but lose the reference.', 'oikode-ct-suite' ) ); ?>') );">
		<?php wp_nonce_field( 'okcts_location_bulk_delete_0' ); ?>
		<select name="do">
			<option value=""><?php esc_html_e( 'Bulk actions', 'oikode-ct-suite' ); ?></option>
			<option value="bulk_delete"><?php esc_html_e( 'Delete', 'oikode-ct-suite' ); ?></option>
		</select>
		<button class="button" type="submit"><?php esc_html_e( 'Apply', 'oikode-ct-suite' ); ?></button>
	</form>
	<?php endif; ?>
	<table class="ok-table widefat striped">
		<thead>
			<tr>
				<th class="ok-bulk-check"><input type="checkbox" onclick="var c=this.checked;this.closest('table').querySelectorAll('.ok-bulk-id').forEach(function(x){x.checked=c;});"></th>
				<th><?php esc_html_e( 'Name', 'oikode-ct-suite' ); ?></th>
				<th><?php esc_html_e( 'Name variants', 'oikode-ct-suite' ); ?></th>
				<th><?php esc_html_e( 'Address', 'oikode-ct-suite' ); ?></th>
				<th><?php esc_html_e( 'Map', 'oikode-ct-suite' ); ?></th>
				<th><?php esc_html_e( 'Events', 'oikode-ct-suite' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'oikode-ct-suite' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! $ok_locs ) : ?>
				<tr><td colspan="7"><?php esc_html_e( 'No locations yet – they are created automatically during sync when events carry a location name.', 'oikode-ct-suite' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $ok_locs as $ok_l ) : ?>
				<?php
				$ok_eff  = $ok_repo->effective( $ok_l );
				$ok_addr = implode( ', ', array_filter( [ $ok_eff['street'], trim( (string) $ok_eff['zip'] . ' ' . (string) $ok_eff['city'] ) ] ) );
				$ok_geo  = null !== $ok_eff['latitude'] && '' !== (string) $ok_eff['latitude'];
				$ok_real = '' !== $ok_addr || $ok_geo;
				?>
				<tr>
					<td class="ok-bulk-check"><input type="checkbox" class="ok-bulk-id" name="ids[]" value="<?php echo (int) $ok_l->id; ?>" form="okcts-bulk-locs"></td>
					<td>
						<strong><?php echo esc_html( $ok_l->name ); ?></strong>
						<?php if ( ! empty( $ok_l->parent_id ) ) : ?>
							<br><span class="ok-status-inactive"><?php printf( esc_html__( 'inherits from #%d', 'oikode-ct-suite' ), (int) $ok_l->parent_id ); ?></span>
						<?php endif; ?>
						<?php if ( (int) $ok_l->is_manual ) : ?>
							<span class="ok-status-success" title="<?php esc_attr_e( 'Manually maintained – sync does not overwrite', 'oikode-ct-suite' ); ?>"><?php esc_html_e( 'curated', 'oikode-ct-suite' ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( implode( ', ', LocationsRepository::aliases_of( $ok_l ) ) ); ?></td>
					<td><?php echo '' !== $ok_addr ? esc_html( $ok_addr ) : '<span class="ok-status-inactive">' . esc_html__( 'incomplete', 'oikode-ct-suite' ) . '</span>'; ?></td>
					<td>
						<?php if ( $ok_geo ) : ?>
							<span class="ok-status-success"><?php printf( esc_html__( 'Geo %s, %s', 'oikode-ct-suite' ), esc_html( (string) $ok_eff['latitude'] ), esc_html( (string) $ok_eff['longitude'] ) ); ?></span>
						<?php elseif ( $ok_real ) : ?>
							<span class="ok-status-inactive"><?php esc_html_e( 'Address only', 'oikode-ct-suite' ); ?></span>
						<?php else : ?>
							<span class="ok-status-inactive"><?php esc_html_e( 'No map', 'oikode-ct-suite' ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo (int) $ok_repo->events_count( (int) $ok_l->id ); ?></td>
					<td>
						<a href="<?php echo esc_url( add_query_arg( 'okcts_loc_edit', (int) $ok_l->id, admin_url( 'admin.php?page=' . Menu::SLUG_ORTE ) ) ); ?>"><?php esc_html_e( 'Edit', 'oikode-ct-suite' ); ?></a>
						| <a href="<?php echo esc_url( Locations::action_url( 'geocode', (int) $ok_l->id ) ); ?>"><?php esc_html_e( 'Geocode', 'oikode-ct-suite' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
