<?php
/**
 * Öffentliche API der Integration Suite (KONZEPT §5 Interop).
 *
 * Stabile Schnittstelle für Addons (z. B. oikode-ct-elementor) und
 * Themes – Addons greifen niemals direkt auf Repositories/Optionen zu.
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Presets;
use Oikode\CtSuite\Sync\CalendarsRepository;
use Oikode\CtSuite\Sync\EventsRepository;
use Oikode\CtSuite\Sync\GroupsRepository;
use Oikode\CtSuite\Sync\PostSync;

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'okcts_get_calendars' ) ) {
	/**
	 * Alle synchronisierten Kalender für Auswahlfelder.
	 *
	 * @return array<int, array{id:string, name:string, selected:bool}>
	 */
	function okcts_get_calendars(): array {
		$out = [];
		foreach ( ( new CalendarsRepository() )->all() as $cal ) {
			$out[] = [
				'id'       => (string) $cal->calendar_id,
				'name'     => (string) ( $cal->name_translated ?: $cal->name ),
				'selected' => ! empty( $cal->is_selected ),
			];
		}
		return $out;
	}
}

if ( ! function_exists( 'okcts_get_event_tags' ) ) {
	/**
	 * Alle verwendeten Termin-Tags (distinct).
	 *
	 * @return string[]
	 */
	function okcts_get_event_tags(): array {
		return array_map( 'strval', ( new EventsRepository() )->distinct_tags() );
	}
}

if ( ! function_exists( 'okcts_get_groups' ) ) {
	/**
	 * Alle synchronisierten CT-Gruppen für Auswahlfelder.
	 *
	 * @return array<int, array{id:string, name:string, selected:bool}>
	 */
	function okcts_get_groups(): array {
		$out = [];
		foreach ( ( new GroupsRepository() )->all() as $g ) {
			$out[] = [
				'id'       => (string) $g->group_id,
				'name'     => (string) $g->name,
				'selected' => ! empty( $g->is_selected ),
			];
		}
		return $out;
	}
}

if ( ! function_exists( 'okcts_get_upcoming_events' ) ) {
	/**
	 * Kommende Termine für Auswahlfelder (z. B. Einzeltermin/Countdown).
	 *
	 * @return array<int, array{id:int, label:string}>
	 */
	function okcts_get_upcoming_events( int $limit = 100 ): array {
		$events = ( new EventsRepository() )->upcoming_filtered(
			gmdate( 'Y-m-d H:i:s' ),
			gmdate( 'Y-m-d H:i:s', time() + YEAR_IN_SECONDS ),
			[ 'sort' => 'start_asc', 'limit' => $limit ]
		);
		$out = [];
		foreach ( (array) $events as $ev ) {
			$out[] = [
				'id'    => (int) $ev->id,
				'label' => sprintf( '%s – %s',
					wp_date( 'd.m.Y', strtotime( (string) ( $ev->start_datetime ?? 'now' ) ) ),
					(string) ( $ev->name ?? '' )
				),
			];
		}
		return $out;
	}
}

if ( ! function_exists( 'okcts_get_post_groups' ) ) {
	/**
	 * Beitrags-Gruppen (Taxonomie ct_gruppe) für Auswahlfelder.
	 *
	 * @return array<int, array{id:string, name:string}>  id = Term-Slug
	 */
	function okcts_get_post_groups(): array {
		$terms = get_terms( [
			'taxonomy'   => PostSync::TAX,
			'hide_empty' => false,
		] );
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return [];
		}
		return array_map(
			fn( $t ) => [ 'id' => (string) $t->slug, 'name' => (string) $t->name ],
			$terms
		);
	}
}

if ( ! function_exists( 'okcts_get_posts' ) ) {
	/**
	 * Importierte CT-Beiträge für Auswahlfelder (Einzel-Teaser).
	 *
	 * @return array<int, array{id:int, label:string}>
	 */
	function okcts_get_posts( int $limit = 100 ): array {
		$posts = get_posts( [
			'post_type'      => PostSync::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 500, $limit ) ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		] );
		return array_map(
			fn( $p ) => [
				'id'    => (int) $p->ID,
				'label' => sprintf( '%s – %s', get_the_date( 'd.m.Y', $p ), (string) $p->post_title ),
			],
			$posts
		);
	}
}

if ( ! function_exists( 'okcts_get_presets' ) ) {
	/**
	 * Gespeicherte Shortcode-Presets für Auswahlfelder.
	 *
	 * @return array<int, array{id:string, name:string}>
	 */
	function okcts_get_presets(): array {
		$out = [];
		foreach ( Presets::for_editor() as $p ) {
			$out[] = [ 'id' => (string) $p['id'], 'name' => (string) $p['name'] ];
		}
		return $out;
	}
}

if ( ! function_exists( 'okcts_render_preset' ) ) {
	/**
	 * Preset rendern (HTML). Unbekannte/gelöschte IDs liefern ''.
	 */
	function okcts_render_preset( string $id ): string {
		return do_shortcode( sprintf( '[okcts_preset id="%s"]', esc_attr( $id ) ) );
	}
}

if ( ! function_exists( 'okcts_module_enabled' ) ) {
	/**
	 * Modul aktiv? ('agenda'|'groups'|'posts'|'persons')
	 * Unbekannte Module gelten als aktiv (kein Flag → kein Gate).
	 */
	function okcts_module_enabled( string $module ): bool {
		static $known = [ 'agenda', 'groups', 'posts', 'persons' ];
		if ( ! in_array( $module, $known, true ) ) {
			return true;
		}
		return (bool) \Oikode\CtSuite\Api\Connection::instance()->get( $module . '_enabled', false );
	}
}
