<?php
/**
 * PostSync – synchronisiert CT-Beiträge (group posts) als native WP-Posts.
 *
 * Konzept (KONZEPT §2a, v0.8.0):
 * - Quell-Gruppen wählt der Admin (Einstellung posts_group_ids) – die Auswahl
 *   IST die Publikationsentscheidung. Autor/actor wird nicht übernommen.
 * - Zieltyp einstellbar: CPT ct_beitrag (Default) | post | page.
 * - CT liefert Plaintext + Bild-URLs; hier entstehen echte Gutenberg-Blöcke:
 *   Absätze (core/paragraph), erstes Bild = Beitragsbild, Rest = core/gallery.
 * - Idempotent über guid + content_hash; expirationDate zieht Posts zurück
 *   (Status draft), in CT gelöschte Posts wandern in den Papierkorb.
 *
 * @package Oikode\CtSuite\Sync
 */

namespace Oikode\CtSuite\Sync;

use Oikode\CtSuite\Api\Connection;
use Oikode\CtSuite\Api\CtClient;
use Oikode\CtSuite\Image\ImageImporter;
use Oikode\CtSuite\Api\Logger;

defined( 'ABSPATH' ) || exit;

class PostSync {

	public const CPT = 'ct_beitrag';
	public const TAX = 'ct_gruppe';

	private CtClient $client;
	private CtPostsRepository $repo;

	public function __construct() {
		$this->client = new CtClient();
		$this->repo   = new CtPostsRepository();
	}

	/** CPT + Taxonomie registrieren (init-Hook). */
	public static function register_cpt(): void {
		// Admin-UI (Menü „CT-Beiträge") nur bei aktivem Modul. Frontend,
		// Archiv und REST bleiben immer verfügbar, damit bereits importierte
		// Beiträge erreichbar bleiben.
		$ui = ! empty( Connection::instance()->settings()['posts_enabled'] );

		register_post_type( self::CPT, [
			'label'               => __( 'CT posts', 'oikode-ct-suite' ),
			'public'              => true,
			'show_ui'             => $ui,
			'show_in_menu'        => $ui,
			'show_in_rest'        => true,
			'menu_icon'           => 'dashicons-megaphone',
			'supports'            => [ 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ],
			'has_archive'         => true,
			'rewrite'             => [ 'slug' => 'aktuelles' ],
			'capability_type'     => 'post',
		] );
		register_taxonomy( self::TAX, [ self::CPT, 'post' ], [
			'label'        => __( 'CT group', 'oikode-ct-suite' ),
			'public'       => false,
			'show_ui'      => true,
			'show_in_rest' => true,
			'hierarchical' => true,
		] );
	}

	/**
	 * Synchronisiert die Posts aller ausgewählten Quell-Gruppen.
	 *
	 * @return array{groups_checked:int,posts_found:int,posts_created:int,posts_updated:int,posts_skipped:int,posts_expired:int,posts_removed:int,errors:int}
	 */
	public function sync(): array {
		$stats = [
			'groups_checked' => 0, 'posts_found' => 0, 'posts_created' => 0,
			'posts_updated'  => 0, 'posts_skipped' => 0, 'posts_expired' => 0,
			'posts_removed'  => 0, 'errors' => 0,
		];

		$settings = Connection::instance()->settings();

		// Master-Schalter: deaktiviert = keinerlei API-Anfragen (Agenda-Muster).
		if ( empty( $settings['posts_enabled'] ) ) {
			$stats['disabled'] = 1;
			SyncState::record( 'posts', $stats );
			return $stats;
		}

		$group_ids   = array_filter( array_map( 'absint', (array) ( $settings['posts_group_ids'] ?? [] ) ) );
		$group_names = [];
		foreach ( ( new GroupsRepository() )->all() as $g ) {
			$group_names[ (int) $g->group_id ] = (string) $g->name;
		}
		// Keine Auswahl = alle Gruppen aus dem lokalen Verzeichnis.
		if ( ! $group_ids ) {
			$group_ids = array_keys( $group_names );
		}
		// Unabhängig vom Gruppen-Modul: Verzeichnis direkt von CT holen.
		if ( ! $group_ids ) {
			$rows = $this->client->get_all_pages( '/groups', [ 'limit' => 100 ] );
			if ( is_wp_error( $rows ) ) {
				$stats['errors']++;
				Logger::error( 'posts', 'Gruppenverzeichnis nicht ladbar', [ 'error' => $rows->get_error_message() ] );
			} else {
				$groups_repo = new GroupsRepository();
				foreach ( (array) $rows as $group ) {
					$gid = absint( $group['id'] ?? 0 );
					if ( $gid ) {
						$group_ids[]          = $gid;
						$group_names[ $gid ]  = (string) ( $group['name'] ?? '' );
						// Minidaten sichern (Name + CT-Farbe für Datums-Badges)
						// – nur wenn noch keine Zeile existiert, sonst würde
						// der Mini-Upsert GroupSync-Felder (Bild, Note …) leeren.
						if ( ! $groups_repo->get_by_group_id( $gid ) ) {
							$groups_repo->upsert( [
								'group_id' => $gid,
								'name'     => (string) ( $group['name'] ?? '' ),
								'color'    => ! empty( $group['information']['color'] ?? null )
									? sanitize_key( (string) $group['information']['color'] ) : null,
							] );
						}
					}
				}
			}
		}
		$post_type = $this->target_post_type();
		$seen_guids = [];

		foreach ( $group_ids as $group_id ) {
			$stats['groups_checked']++;
			try {
				$posts = $this->client->get_all_pages( '/groups/' . $group_id . '/posts', [ 'limit' => 50 ] );
			} catch ( \Throwable $e ) {
				$stats['errors']++;
				Logger::error( 'posts', 'Posts der Gruppe nicht ladbar', [ 'group' => $group_id, 'error' => $e->getMessage() ] );
				continue;
			}

			foreach ( (array) $posts as $post ) {
				// Redaktioneller Workflow: nur veröffentlichte, nicht gesperrte Beiträge.
				if ( ! empty( $post['isBanned'] ) ) {
					continue;
				}
				$published = (string) ( $post['publishedDate'] ?? '' );
				if ( '' === $published || strtotime( $published ) > time() ) {
					continue;
				}
				$guid = (string) ( $post['guid'] ?? '' );
				if ( '' === $guid ) {
					continue;
				}
				$stats['posts_found']++;
				$seen_guids[] = $guid;

				try {
					$result = $this->upsert_post( $post, (int) $group_id, $post_type, (string) ( $group_names[ (int) $group_id ] ?? '' ) );
					$stats[ 'posts_' . $result ]++;
				} catch ( \Throwable $e ) {
					$stats['errors']++;
					Logger::error( 'posts', 'Beitrag nicht importierbar', [ 'guid' => $guid, 'error' => $e->getMessage() ] );
				}
			}
		}

		// In CT gelöschte Beiträge: WP-Post in den Papierkorb, Mapping entfernen.
		foreach ( $this->repo->guid_wp_map() as $guid => $wp_id ) {
			if ( in_array( $guid, $seen_guids, true ) || ! $wp_id ) {
				continue;
			}
			wp_trash_post( $wp_id );
			$this->repo->delete_by_guid( (string) $guid );
			$stats['posts_removed']++;
		}

		// Abgelaufene Beiträge zurückziehen (kein Löschen – redaktionell reversibel).
		foreach ( $this->repo->expired() as $row ) {
			if ( 'publish' === get_post_status( (int) $row->wp_post_id ) ) {
				wp_update_post( [ 'ID' => (int) $row->wp_post_id, 'post_status' => 'draft' ] );
				$stats['posts_expired']++;
			}
		}

		SyncState::record( 'posts', $stats );
		return $stats;
	}

	/** @return 'created'|'updated'|'skipped' */
	private function upsert_post( array $post, int $group_id, string $post_type, string $group_name = '' ): string {
		$guid  = (string) $post['guid'];
		// fmt-Version im Hash: Änderungen der Block-Transformation lösen
		// damit automatisch ein Re-Import aus (sonst würde skipped).
		$hash  = md5( wp_json_encode( [
			'fmt' => 4,
			$post['title'] ?? '', $post['content'] ?? '', $post['images'] ?? [],
			$post['publishedDate'] ?? '', $post['expirationDate'] ?? null, $post_type,
		] ) );
		$row   = $this->repo->find_by_guid( $guid );
		$wp_id = $row ? (int) $row->wp_post_id : 0;

		// Fallback: Zuordnung über Post-Meta – fängt Fälle ab, in denen die
		// Mapping-Tabelle fehlt/neu ist (Re-Import ohne Repo-Zeile).
		if ( ! $wp_id ) {
			$found = get_posts( [
				'post_type'   => 'any',
				'post_status' => 'any',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => '_okcts_post_guid',
				'meta_value'  => $guid,
			] );
			$wp_id = (int) ( $found[0] ?? 0 );
		}

		if ( $row && $row->content_hash === $hash && $wp_id && get_post( $wp_id ) ) {
			return 'skipped';
		}

		$images     = array_values( array_filter( array_map( 'strval', (array) ( $post['images'] ?? [] ) ) ) );
		$meta       = (array) ( $post['imagesMeta'] ?? [] );
		$title      = (string) ( $post['title'] ?? '' );
		$published  = gmdate( 'Y-m-d H:i:s', strtotime( (string) $post['publishedDate'] ) );
		$expiration = ! empty( $post['expirationDate'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( (string) $post['expirationDate'] ) ) : null;

		// CT /images/-URLs liefern nur 150px-Thumbnails – Glide-Parameter
		// holen die volle Auflösung. Dedupe per Ziel-URL verhindert
		// Duplikate bei jedem Re-Import.
		$import = function ( string $url, int $idx ) use ( $title, $guid ) {
			$dl   = ImageImporter::hires_url( $url );
			$att  = ImageImporter::find_existing_image_by_url( $dl );
			if ( ! $att ) {
				// Eigener Dateiname: CT-Hash-URLs haben keine Extension und
				// erzeugen auf Windows teils kaputte Dateinamen.
				$res = ImageImporter::import_image( $dl, $title, 'ctpost-' . $guid, 'ctpost-' . substr( $guid, 0, 8 ) . '-' . $idx );
				$att = is_numeric( $res ) ? (int) $res : (int) ( $res['id'] ?? 0 );
			}
			return $att;
		};

		$featured_id = $images ? $import( $images[0], 1 ) : 0;

		// Liefert CT keine Bilder: erstes im Inhalt gefundenes Bild
		// (img-Tag oder direkte Bild-URL) als Beitragsbild nutzen.
		if ( ! $featured_id ) {
			$content_raw = (string) ( $post['content'] ?? '' );
			$found       = '';
			if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content_raw, $m ) ) {
				$found = html_entity_decode( (string) $m[1] );
			} elseif ( preg_match( '#https?://[^\s<>"\']+\.(?:jpe?g|png|webp|gif)(?:\?[^\s<>"\']*)?#i', $content_raw, $m ) ) {
				$found = (string) $m[0];
			}
			if ( '' !== $found ) {
				$featured_id = $import( $found, 1 );
			}
		}

		// Alle Bilder gehören in den Inhalt (sie sind der CT-Beitrag):
		// ein Bild = core/image, mehrere = core/gallery. Bilder zuerst – so
		// zeigt ChurchTools sie auch an (Flyer/Grafik führt den Beitrag an).
		// Das erste Bild ist zusätzlich Beitragsbild für Archive/Teaser; auf
		// der Einzelansicht wird es per post_thumbnail_html-Filter
		// unterdrückt (kein Doppel).
		$blocks = '';
		if ( $images ) {
			$inner = '';
			$ids   = [];
			foreach ( $images as $i => $url ) {
				$att_id = $import( $url, $i + 1 );
				if ( ! $att_id ) {
					continue;
				}
				$ids[]   = $att_id;
				$caption = trim( (string) ( $meta[ $i ]['annotation'] ?? '' ) );
				$inner  .= '<!-- wp:image {"id":' . $att_id . ',"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="' . esc_url( (string) wp_get_attachment_image_url( $att_id, 'large' ) ) . '" alt=""/>';
				if ( '' !== $caption ) {
					$inner .= '<figcaption class="wp-element-caption">' . esc_html( $caption ) . '</figcaption>';
				}
				$inner .= '</figure><!-- /wp:image -->';
			}
			if ( $ids ) {
				if ( count( $ids ) > 1 ) {
					$blocks .= '<!-- wp:gallery {"linkTo":"media"} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped">' . $inner . '</figure><!-- /wp:gallery -->' . "\n";
				} else {
					$blocks .= $inner;
				}
			}
		}

		// Text: Plaintext-Absätze zu core/paragraph-Blöcken.
		$text = trim( (string) ( $post['content'] ?? '' ) );
		if ( '' !== $text ) {
			foreach ( preg_split( '/\n\s*\n/', $text ) as $paragraph ) {
				$lines  = array_map( 'trim', explode( "\n", $paragraph ) );
				$linked = array_map( function ( $line ) {
					return make_clickable( esc_html( $line ) );
				}, $lines );
				$blocks .= '<!-- wp:paragraph --><p>' . implode( "<br>\n", $linked ) . '</p><!-- /wp:paragraph -->' . "\n";
			}
		}

		$postarr = [
			'post_title'   => $title,
			'post_content' => $blocks,
			'post_status'  => 'publish',
			'post_type'    => $post_type,
			'post_date'    => get_date_from_gmt( $published ),
		];

		if ( $wp_id && get_post( $wp_id ) ) {
			$postarr['ID'] = $wp_id;
			wp_update_post( $postarr );
			$result = 'updated';
		} else {
			$wp_id  = wp_insert_post( $postarr );
			$result = 'created';
		}

		if ( ! $wp_id || is_wp_error( $wp_id ) ) {
			throw new \RuntimeException( 'wp_insert/update_post fehlgeschlagen' );
		}

		if ( $featured_id ) {
			set_post_thumbnail( $wp_id, $featured_id );
		}
		// Verwaiste Attachments desselben Beitrags entfernen (z. B. alte
		// 150px-Versionen vor dem Hi-Res-Import oder in CT gelöschte Bilder).
		$used    = array_filter( array_merge( [ $featured_id ], $ids ?? [] ) );
		$orphans = get_posts( [
			'post_type'   => 'attachment',
			'numberposts' => -1,
			'post_status' => 'any',
			'meta_query'  => [ [ 'key' => '_okcts_event_id', 'value' => 'ctpost-' . $guid ] ],
			'fields'      => 'ids',
		] );
		foreach ( $orphans as $orphan_id ) {
			if ( ! in_array( (int) $orphan_id, array_map( 'intval', $used ), true ) ) {
				ImageImporter::delete_image( (int) $orphan_id );
			}
		}
		// CT-Gruppe als Taxonomie (CPT) bzw. WP-Kategorien bei Zieltyp „post".
		if ( 'post' === $post_type ) {
			$cat_ids = array_filter( array_map( 'absint', (array) Connection::instance()->get( 'posts_category_ids', [] ) ) );
			if ( $cat_ids ) {
				wp_set_post_categories( $wp_id, $cat_ids );
			}
		}
		if ( self::CPT === $post_type ) {
			$term = term_exists( 'ct-group-' . $group_id, self::TAX );
			if ( ! $term ) {
				$term = wp_insert_term( '' !== $group_name ? $group_name : 'Gruppe ' . $group_id, self::TAX, [ 'slug' => 'ct-group-' . $group_id ] );
			} elseif ( '' !== $group_name ) {
				// Alte Fallback-Benennung („Gruppe N") durch den echten Namen ersetzen.
				$term_obj = get_term( (int) $term['term_id'], self::TAX );
				if ( $term_obj && ! is_wp_error( $term_obj ) && 'Gruppe ' . $group_id === $term_obj->name ) {
					wp_update_term( (int) $term['term_id'], self::TAX, [ 'name' => $group_name ] );
				}
			}
			if ( ! is_wp_error( $term ) ) {
				wp_set_object_terms( $wp_id, [ (int) $term['term_id'] ], self::TAX );
			}
		}
		update_post_meta( $wp_id, '_okcts_post_guid', $guid );

		$this->repo->upsert( [
			'post_guid'       => $guid,
			'ct_post_id'      => (int) ( $post['id'] ?? 0 ),
			'ct_group_id'     => $group_id,
			'wp_post_id'      => $wp_id,
			'content_hash'    => $hash,
			'published_date'  => get_date_from_gmt( $published ),
			'expiration_date' => $expiration,
			'synced_at'       => current_time( 'mysql' ),
		] );

		return $result;
	}

	private function target_post_type(): string {
		$mode = (string) ( Connection::instance()->settings()['posts_target_type'] ?? 'cpt' );
		return match ( $mode ) {
			'post'  => 'post',
			'page'  => 'page',
			default => self::CPT,
		};
	}
}
