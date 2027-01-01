<?php
/**
 * Blocks: Gutenberg-Block-Registrierung (Server-Seite).
 *
 * Block `oikode-ct-suite/events` rendert den Shortcode `[okcts_events]`
 * serverseitig; die Editor-Oberfläche liegt in assets/js/ok-ctsuite-blocks.js.
 * Blöcke: Liste, Raster, Kalender und Einzeltermin.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite;

use Oikode\CtSuite\Sync\CalendarsRepository;
use Oikode\CtSuite\Sync\EventsRepository;
use Oikode\CtSuite\Api\Connection;
use Oikode\CtSuite\Api\Logger;
use Oikode\CtSuite\Frontend\Shortcodes;

defined( 'ABSPATH' ) || exit;

final class Blocks {

	private static ?Blocks $instance = null;

	private function __construct() {}

	public static function instance(): Blocks {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'init', [ $this, 'register' ] );
		add_action( 'enqueue_block_assets', [ $this, 'enqueue_frontend_styles' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_styles' ] );
		add_filter( 'rest_pre_do_block_render_oikode-ct-suite/events', [ $this, 'catch_render_error' ], 10, 2 );
	}

	public function register(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		add_filter( 'block_categories_all', [ $this, 'register_category' ], 10, 2 );

		// Frontend-Interaktionen (Modal, Tooltip) zentral registrieren, damit sie
		// auch in der Editor-Vorschau als Dependency der Block-Skripte laden.
		$events_frontend_path = OKCTS_DIR . 'assets/js/ok-ctsuite-events.js';
		if ( is_readable( $events_frontend_path ) ) {
			wp_register_script(
				'ok-ctsuite-events',
				OKCTS_URL . 'assets/js/ok-ctsuite-events.js',
				[],
				(string) filemtime( $events_frontend_path ),
				true
			);
		}

		// Karussell-Frontend-Skript (layout="carousel") – ebenfalls Dependency,
		// damit es in der Editor-Vorschau mitlädt.
		$carousel_path = OKCTS_DIR . 'assets/js/ok-ctsuite-carousel.js';
		if ( is_readable( $carousel_path ) ) {
			wp_register_script(
				'ok-ctsuite-carousel',
				OKCTS_URL . 'assets/js/ok-ctsuite-carousel.js',
				[],
				(string) filemtime( $carousel_path ),
				true
			);
		}

		// Countdown-Timer-Skript – Dependency des Extra-Editor-Skripts,
		// damit der Timer auch in der Editor-Vorschau tickt.
		$countdown_path = OKCTS_DIR . 'assets/js/ok-ctsuite-countdown.js';
		if ( is_readable( $countdown_path ) ) {
			wp_register_script(
				'ok-ctsuite-countdown',
				OKCTS_URL . 'assets/js/ok-ctsuite-countdown.js',
				[],
				(string) filemtime( $countdown_path ),
				true
			);
		}

		// Gemeinsame Editor-UI-Bausteine (Tabs, Segmente, Filter, Farbümodus)
		// als Dependency aller Block-Editor-Skripte.
		$ui_script_path = OKCTS_DIR . 'assets/js/ok-ctsuite-block-ui.js';
		if ( is_readable( $ui_script_path ) ) {
			wp_register_script(
				'ok-ctsuite-block-ui',
				OKCTS_URL . 'assets/js/ok-ctsuite-block-ui.js',
				[ 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ],
				(string) filemtime( $ui_script_path ),
				false
			);
			// Die Block-Daten (Kalender/Tags/Termine/Presets) gehören an das
			// FRÜHESTE Script der Dependency-Kette: wp_localize_script druckt
			// sie erst vor dem jeweiligen Hauptscript – hingen sie an den
			// Block-Skripten selbst, läge block-ui.js (als Dependency schon
			// vorher ausgeführt) beim Lesen von okCtSuiteBlocks noch leer aus
			// („Keine Kalender synchronisiert" trotz synchronisierter Kalender).
			wp_localize_script( 'ok-ctsuite-block-ui', 'okCtSuiteBlocks', [
				'calendars' => $this->calendar_options(),
				'tags'      => $this->tag_options(),
				'presets'   => Presets::for_editor(),
				'events'    => $this->event_options(),
				'post_groups' => $this->post_group_options(),
				'posts'     => $this->post_options(),
				// Deaktivierte Module: Block bleibt registriert (kein
				// Invalid-Block-Fehler), ist aber nicht einfügbar.
				'modules'   => [
					'agenda' => (bool) Connection::instance()->get( 'agenda_enabled', false ),
					'groups' => (bool) Connection::instance()->get( 'groups_enabled', false ),
					'posts'  => (bool) Connection::instance()->get( 'posts_enabled', false ),
				],
			] );
		}

		$script_path = OKCTS_DIR . 'assets/js/ok-ctsuite-blocks.js';
		if ( ! is_readable( $script_path ) ) {
			return;
		}

		wp_register_script(
			'ok-ctsuite-blocks',
			OKCTS_URL . 'assets/js/ok-ctsuite-blocks.js',
			[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render', 'ok-ctsuite-events', 'ok-ctsuite-carousel', 'ok-ctsuite-block-ui' ],
			(string) filemtime( $script_path ),
			false
		);
		$calendar_script_path = OKCTS_DIR . 'assets/js/ok-ctsuite-calendar-blocks.js';
		if ( is_readable( $calendar_script_path ) ) {
			// Frontend-Interaktionen (Monatsnavigation, Tooltips) als Dependency,
			// damit sie im Editor garantiert mit dem Block-Script laden.
			$cal_frontend_path = OKCTS_DIR . 'assets/js/ok-ctsuite-calendar.js';
			if ( is_readable( $cal_frontend_path ) ) {
				wp_register_script(
					'ok-ctsuite-calendar',
					OKCTS_URL . 'assets/js/ok-ctsuite-calendar.js',
					[],
					(string) filemtime( $cal_frontend_path ),
					true
				);
				wp_localize_script( 'ok-ctsuite-calendar', 'okCtSuiteCalendar', [
					'rest_url' => esc_url_raw( rest_url( 'okcts/v1/calendar-month' ) ),
				] );
			}
			wp_register_script(
				'ok-ctsuite-calendar-blocks',
				OKCTS_URL . 'assets/js/ok-ctsuite-calendar-blocks.js',
				[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render', 'ok-ctsuite-calendar', 'ok-ctsuite-events', 'ok-ctsuite-block-ui' ],
				(string) filemtime( $calendar_script_path ),
				false
			);
		}

		$grid_script_path = OKCTS_DIR . 'assets/js/ok-ctsuite-grid-blocks.js';
		if ( is_readable( $grid_script_path ) ) {
			wp_register_script(
				'ok-ctsuite-grid-blocks',
				OKCTS_URL . 'assets/js/ok-ctsuite-grid-blocks.js',
				[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render', 'ok-ctsuite-events', 'ok-ctsuite-block-ui' ],
				(string) filemtime( $grid_script_path ),
				false
			);
		}

		$extra_script_path = OKCTS_DIR . 'assets/js/ok-ctsuite-extra-blocks.js';
		if ( is_readable( $extra_script_path ) ) {
			wp_register_script(
				'ok-ctsuite-extra-blocks',
				OKCTS_URL . 'assets/js/ok-ctsuite-extra-blocks.js',
				[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render', 'ok-ctsuite-events', 'ok-ctsuite-block-ui', 'ok-ctsuite-countdown' ],
				(string) filemtime( $extra_script_path ),
				false
			);
		}

		$post_script_path = OKCTS_DIR . 'assets/js/ok-ctsuite-post-blocks.js';
		if ( is_readable( $post_script_path ) ) {
			wp_register_script(
				'ok-ctsuite-post-blocks',
				OKCTS_URL . 'assets/js/ok-ctsuite-post-blocks.js',
				[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render', 'ok-ctsuite-block-ui', 'ok-ctsuite-carousel' ],
				(string) filemtime( $post_script_path ),
				false
			);
		}

		// Editor-Übersetzungen: WP lädt {domain}-{locale}-{md5(src)}.json aus languages/.
		foreach ( [
			'ok-ctsuite-block-ui',
			'ok-ctsuite-blocks',
			'ok-ctsuite-calendar-blocks',
			'ok-ctsuite-grid-blocks',
			'ok-ctsuite-extra-blocks',
			'ok-ctsuite-post-blocks',
		] as $ok_i18n_handle ) {
			wp_set_script_translations( $ok_i18n_handle, 'oikode-ct-suite', OKCTS_DIR . 'languages' );
		}

		// Gemeinsame Attribute für Liste + Karussell (identischer Render-Pfad).
		$events_attrs = [
			'limit'         => [ 'type' => 'number', 'default' => 5 ],
			'layout'        => [ 'type' => 'string', 'default' => 'list' ], // list | carousel (grid = eigener Block/Shortcode)
			'carousel_autoplay' => [ 'type' => 'number', 'default' => 0 ], // Sekunden, 0 = aus
			'carousel_variant' => [ 'type' => 'string', 'default' => 'cards' ], // cards | full | peek | minimal
			'columns'       => [ 'type' => 'number', 'default' => 3 ],
			'grid_style'    => [ 'type' => 'string', 'default' => 'modern' ],
			'archive'       => [ 'type' => 'boolean', 'default' => false ],
			'date_mode'     => [ 'type' => 'string', 'default' => 'now' ],
			'date_from'     => [ 'type' => 'string', 'default' => '' ],
			'date_to'       => [ 'type' => 'string', 'default' => '' ],
			'calendar'      => [ 'type' => 'string', 'default' => '' ],
			'sort'          => [ 'type' => 'string', 'default' => 'asc' ],
			'show_location' => [ 'type' => 'boolean', 'default' => true ],
			'show_map'      => [ 'type' => 'boolean', 'default' => true ],
			'show_time'     => [ 'type' => 'boolean', 'default' => true ],
			'show_calendar' => [ 'type' => 'boolean', 'default' => true ],
			'show_services' => [ 'type' => 'boolean', 'default' => false ],
			'show_agenda'   => [ 'type' => 'boolean', 'default' => false ],
			'show_image'    => [ 'type' => 'boolean', 'default' => false ],
			'time_range'    => [ 'type' => 'boolean', 'default' => false ],
			'month_separator' => [ 'type' => 'boolean', 'default' => true ],
			'tags'          => [ 'type' => 'string', 'default' => '' ],
			'show_tags'     => [ 'type' => 'boolean', 'default' => false ],
			'show_info'     => [ 'type' => 'boolean', 'default' => true ],
			'info_chars'    => [ 'type' => 'number', 'default' => 0 ],
			'info_source'   => [ 'type' => 'string', 'default' => '' ], // '' = Standard (both) | appointment | event | both | auto
			'color_primary' => [ 'type' => 'string', 'default' => '' ],
			'color_text'    => [ 'type' => 'string', 'default' => '' ],
			'color_bg'      => [ 'type' => 'string', 'default' => '' ],
			'radius'        => [ 'type' => 'number', 'default' => 0 ],
			'gap'           => [ 'type' => 'number', 'default' => 0 ],
			'custom_css'    => [ 'type' => 'string', 'default' => '' ],
			'event_info'    => [ 'type' => 'string', 'default' => '' ], // direct | icon | tooltip | click | none
			'event_action'  => [ 'type' => 'string', 'default' => '' ], // veraltet → event_info
			'use_calendar_colors' => [ 'type' => 'boolean', 'default' => true ],
			'color_mode'    => [ 'type' => 'string', 'default' => '' ],
			'style'         => [ 'type' => 'string', 'default' => 'modern' ],
			'class'         => [ 'type' => 'string', 'default' => '' ],
		];

		register_block_type( 'oikode-ct-suite/events', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [ 'limit' => 3 ] ],
			'category'         => 'oikode-ct',
			'supports'         => [
				'html'           => false,
				'customClassName' => true,
				'anchor'         => true,
			],
			'attributes'       => $events_attrs,
			'render_callback'  => [ $this, 'render_events' ],
			'editor_script'    => 'ok-ctsuite-blocks',
		] );

		// Karussell-Block: eigener Block, identische Attribute, erzwingt layout="carousel".
		$carousel_attrs                 = $events_attrs;
		$carousel_attrs['layout']       = [ 'type' => 'string', 'default' => 'carousel' ];
		$carousel_attrs['month_separator'] = [ 'type' => 'boolean', 'default' => false ];
		$carousel_attrs['show_image']       = [ 'type' => 'boolean', 'default' => true ];

		register_block_type( 'oikode-ct-suite/carousel', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [ 'limit' => 6 ] ],
			'title'            => esc_html__( 'ChurchTools: Carousel', 'oikode-ct-suite' ),
			'icon'             => 'slides',
			'category'         => 'oikode-ct',
			'supports'         => [
				'html'           => false,
				'customClassName' => true,
				'anchor'         => true,
			],
			'attributes'       => $carousel_attrs,
			'render_callback'  => [ $this, 'render_carousel_events' ],
			'editor_script'    => 'ok-ctsuite-blocks',
		] );

		register_block_type( 'oikode-ct-suite/calendar', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [] ],
			'category'         => 'oikode-ct',
			'supports'         => [
				'html'           => false,
				'customClassName' => true,
				'anchor'         => true,
			],
			'attributes'       => [
				'calendar'      => [ 'type' => 'string', 'default' => '' ],
				'view'          => [ 'type' => 'string', 'default' => 'month' ],
				'show_location' => [ 'type' => 'boolean', 'default' => true ],
			'show_map'      => [ 'type' => 'boolean', 'default' => true ],
				'show_time'     => [ 'type' => 'boolean', 'default' => true ],
				'info_icon'     => [ 'type' => 'boolean', 'default' => true ], // veraltet → event_info
				'event_info'    => [ 'type' => 'string', 'default' => '' ], // tooltip | click | icon | none
				'tags'          => [ 'type' => 'string', 'default' => '' ],
				'show_filter'   => [ 'type' => 'boolean', 'default' => false ],
				'show_calendar' => [ 'type' => 'boolean', 'default' => true ],
				'time_range'    => [ 'type' => 'boolean', 'default' => false ],
				'show_services' => [ 'type' => 'boolean', 'default' => true ],
				'show_agenda'   => [ 'type' => 'boolean', 'default' => false ],
				'info_source'   => [ 'type' => 'string', 'default' => '' ], // '' = Standard (both) | appointment | event | both | auto
				'color_mode'    => [ 'type' => 'string', 'default' => '' ],
				'use_calendar_colors' => [ 'type' => 'boolean', 'default' => true ],
				'color_primary' => [ 'type' => 'string', 'default' => '' ],
				'color_text'    => [ 'type' => 'string', 'default' => '' ],
				'color_bg'      => [ 'type' => 'string', 'default' => '' ],
				'radius'        => [ 'type' => 'number', 'default' => 0 ],
				'gap'           => [ 'type' => 'number', 'default' => 0 ],
				'custom_css'    => [ 'type' => 'string', 'default' => '' ],
				'class'         => [ 'type' => 'string', 'default' => '' ],
			],
			'render_callback'  => [ $this, 'render_calendar' ],
			'editor_script'    => 'ok-ctsuite-calendar-blocks',
		] );

		register_block_type( 'oikode-ct-suite/grid', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [ 'limit' => 6 ] ],
			'category'         => 'oikode-ct',
			'supports'         => [
				'html'           => false,
				'customClassName' => true,
				'anchor'         => true,
			],
			'attributes'       => [
				'limit'         => [ 'type' => 'number', 'default' => 5 ],
				'columns'       => [ 'type' => 'number', 'default' => 3 ],
				'grid_style'    => [ 'type' => 'string', 'default' => 'modern' ],
				'archive'       => [ 'type' => 'boolean', 'default' => false ],
				'date_mode'     => [ 'type' => 'string', 'default' => 'now' ],
			'date_from'     => [ 'type' => 'string', 'default' => '' ],
			'date_to'       => [ 'type' => 'string', 'default' => '' ],
				'calendar'      => [ 'type' => 'string', 'default' => '' ],
				'sort'          => [ 'type' => 'string', 'default' => 'asc' ],
				'show_location' => [ 'type' => 'boolean', 'default' => true ],
			'show_map'      => [ 'type' => 'boolean', 'default' => true ],
				'show_time'     => [ 'type' => 'boolean', 'default' => true ],
				'show_calendar' => [ 'type' => 'boolean', 'default' => true ],
				'show_services' => [ 'type' => 'boolean', 'default' => false ],
				'show_agenda'   => [ 'type' => 'boolean', 'default' => false ],
				'show_image'    => [ 'type' => 'boolean', 'default' => false ],
				'time_range'    => [ 'type' => 'boolean', 'default' => false ],
				'month_separator' => [ 'type' => 'boolean', 'default' => true ],
				'tags'          => [ 'type' => 'string', 'default' => '' ],
				'show_tags'     => [ 'type' => 'boolean', 'default' => false ],
				'show_info'     => [ 'type' => 'boolean', 'default' => true ],
				'info_chars'    => [ 'type' => 'number', 'default' => 0 ],
				'info_source'   => [ 'type' => 'string', 'default' => '' ], // '' = Standard (both) | appointment | event | both | auto
				'color_primary' => [ 'type' => 'string', 'default' => '' ],
				'color_text'    => [ 'type' => 'string', 'default' => '' ],
				'color_bg'      => [ 'type' => 'string', 'default' => '' ],
				'radius'        => [ 'type' => 'number', 'default' => 0 ],
				'gap'           => [ 'type' => 'number', 'default' => 0 ],
				'custom_css'    => [ 'type' => 'string', 'default' => '' ],
				'event_info'    => [ 'type' => 'string', 'default' => '' ], // direct | icon | tooltip | click | none
				'event_action'  => [ 'type' => 'string', 'default' => '' ], // veraltet → event_info
				'use_calendar_colors' => [ 'type' => 'boolean', 'default' => true ],
				'color_mode'    => [ 'type' => 'string', 'default' => '' ],
				'class'         => [ 'type' => 'string', 'default' => '' ],
			],
			'render_callback'  => [ $this, 'render_grid_events' ],
			'editor_script'    => 'ok-ctsuite-grid-blocks',
		] );

		$extra_attrs = [
			'calendar'      => [ 'type' => 'string', 'default' => '' ],
			'tags'          => [ 'type' => 'string', 'default' => '' ],
			'sort'          => [ 'type' => 'string', 'default' => 'asc' ],
			'archive'       => [ 'type' => 'boolean', 'default' => false ],
			'date_mode'     => [ 'type' => 'string', 'default' => 'now' ],
			'date_from'     => [ 'type' => 'string', 'default' => '' ],
			'date_to'       => [ 'type' => 'string', 'default' => '' ],
			'show_location' => [ 'type' => 'boolean', 'default' => true ],
			'show_map'      => [ 'type' => 'boolean', 'default' => true ],
			'show_time'     => [ 'type' => 'boolean', 'default' => true ],
			'show_calendar' => [ 'type' => 'boolean', 'default' => true ],
			'show_services' => [ 'type' => 'boolean', 'default' => false ],
			'show_agenda'   => [ 'type' => 'boolean', 'default' => false ],
			'show_image'    => [ 'type' => 'boolean', 'default' => true ],
			'show_info'     => [ 'type' => 'boolean', 'default' => true ],
			'info_chars'    => [ 'type' => 'number', 'default' => 0 ],
			'info_source'   => [ 'type' => 'string', 'default' => '' ], // '' = Standard (both) | appointment | event | both | auto
			'time_range'    => [ 'type' => 'boolean', 'default' => false ],
			'color_primary' => [ 'type' => 'string', 'default' => '' ],
			'color_text'    => [ 'type' => 'string', 'default' => '' ],
			'color_bg'      => [ 'type' => 'string', 'default' => '' ],
			'radius'        => [ 'type' => 'number', 'default' => 0 ],
			'custom_css'    => [ 'type' => 'string', 'default' => '' ],
			'class'         => [ 'type' => 'string', 'default' => '' ],
			'use_calendar_colors' => [ 'type' => 'boolean', 'default' => true ],
			'color_mode'    => [ 'type' => 'string', 'default' => '' ],
		];

		register_block_type( 'oikode-ct-suite/event', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [] ],
			'title'            => esc_html__( 'ChurchTools: Event', 'oikode-ct-suite' ),
			'icon'             => 'calendar-alt',
			'category'         => 'oikode-ct',
			'supports'         => [
				'html'           => false,
				'customClassName' => true,
				'anchor'         => true,
			],
			'attributes'       => array_merge( $extra_attrs, [
				'id'    => [ 'type' => 'number', 'default' => 0 ],
				'style' => [ 'type' => 'string', 'default' => 'card' ], // card | split | minimal
			] ),
			'render_callback'  => [ $this, 'render_single_event' ],
			'editor_script'    => 'ok-ctsuite-extra-blocks',
		] );

		// Countdown-Block: einzelner Termin mit Countdown-Timer.
		$countdown_attrs = array_merge( $extra_attrs, [
			'id'            => [ 'type' => 'number', 'default' => 0 ],
			'style'         => [ 'type' => 'string', 'default' => 'hero' ], // hero | card | minimal | ring | banner | split
			'show_location' => [ 'type' => 'boolean', 'default' => true ],
			'show_map'      => [ 'type' => 'boolean', 'default' => true ],
			'show_time'     => [ 'type' => 'boolean', 'default' => true ],
			'show_calendar' => [ 'type' => 'boolean', 'default' => true ],
			'show_image'    => [ 'type' => 'boolean', 'default' => true ],
			'time_range'    => [ 'type' => 'boolean', 'default' => false ],
			'show_services' => [ 'type' => 'boolean', 'default' => false ],
			'show_info'     => [ 'type' => 'boolean', 'default' => true ],
			'info_chars'    => [ 'type' => 'number', 'default' => 0 ],
		] );

		register_block_type( 'oikode-ct-suite/countdown', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [] ],
			'title'            => esc_html__( 'ChurchTools: Countdown', 'oikode-ct-suite' ),
			'icon'             => 'clock',
			'category'         => 'oikode-ct',
			'supports'         => [
				'html'           => false,
				'customClassName' => true,
				'anchor'         => true,
			],
			'attributes'       => $countdown_attrs,
			'render_callback'  => [ $this, 'render_countdown' ],
			'editor_script'    => 'ok-ctsuite-extra-blocks',
		] );

		// Agenda-Block: Ablauf (Agenda) eines Termins mit Liedern.
		register_block_type( 'oikode-ct-suite/agenda', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [] ],
			'title'            => esc_html__( 'ChurchTools: Agenda', 'oikode-ct-suite' ),
			'icon'             => 'list-view',
			'category'         => 'oikode-ct',
			'supports'         => [
				'html'           => false,
				'customClassName' => true,
				'anchor'         => true,
			],
			'attributes'       => [
				'event'        => [ 'type' => 'number', 'default' => 0 ], // 0 = automatisch (naechster Termin mit Agenda)
				'calendar'     => [ 'type' => 'string', 'default' => '' ],
				'title'        => [ 'type' => 'string', 'default' => '' ],
				'show_title'   => [ 'type' => 'boolean', 'default' => true ],
				'show_times'   => [ 'type' => 'boolean', 'default' => true ],
				'show_songs'   => [ 'type' => 'boolean', 'default' => true ],
				'show_headers' => [ 'type' => 'boolean', 'default' => true ],
				'show_before'  => [ 'type' => 'boolean', 'default' => false ],
				'show_note'    => [ 'type' => 'boolean', 'default' => true ],
				'types'        => [ 'type' => 'string', 'default' => '' ],
				'only'         => [ 'type' => 'string', 'default' => '' ],
				'exclude'      => [ 'type' => 'string', 'default' => '' ],
				'global_filter' => [ 'type' => 'boolean', 'default' => true ],
				'show_song_details' => [ 'type' => 'boolean', 'default' => false ],
				'show_duration' => [ 'type' => 'boolean', 'default' => false ],
				'color_primary' => [ 'type' => 'string', 'default' => '' ],
				'class'        => [ 'type' => 'string', 'default' => '' ],
			],
			'render_callback'  => [ $this, 'render_agenda' ],
			'editor_script'    => 'ok-ctsuite-extra-blocks',
		] );

		// Gruppen-Block: Verzeichnis der freigegebenen Gruppen.
		register_block_type( 'oikode-ct-suite/groups', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [] ],
			'title'            => esc_html__( 'ChurchTools: Groups', 'oikode-ct-suite' ),
			'icon'             => 'groups',
			'category'         => 'oikode-ct',
			'supports'         => [
				'html'           => false,
				'customClassName' => true,
				'anchor'         => true,
			],
			'attributes'       => [
				'ids'          => [ 'type' => 'string', 'default' => '' ],
				'layout'       => [ 'type' => 'string', 'default' => 'grid' ],
				'columns'      => [ 'type' => 'number', 'default' => 3 ],
				'show_image'   => [ 'type' => 'boolean', 'default' => true ],
				'show_note'    => [ 'type' => 'boolean', 'default' => true ],
				'note_chars'   => [ 'type' => 'number', 'default' => 160 ],
				'show_meeting' => [ 'type' => 'boolean', 'default' => true ],
				'show_leaders' => [ 'type' => 'boolean', 'default' => false ],
				'class'        => [ 'type' => 'string', 'default' => '' ],
			],
			'render_callback'  => [ $this, 'render_groups' ],
			'editor_script'    => 'ok-ctsuite-extra-blocks',
		] );

		// Preset-Block: rendert ein gespeichertes Preset (okcts_events-Attribute).
		register_block_type( 'oikode-ct-suite/preset', [
			'api_version'      => 3,
			'title'            => esc_html__( 'ChurchTools: Preset', 'oikode-ct-suite' ),
			'icon'             => 'star-filled',
			'category'         => 'oikode-ct',
			'supports'         => [
				'html'           => false,
				'customClassName' => true,
				'anchor'         => true,
			],
			'attributes'       => [
				'preset' => [ 'type' => 'string', 'default' => '' ],
				'class'  => [ 'type' => 'string', 'default' => '' ],
			],
			'render_callback'  => [ $this, 'render_preset' ],
			'editor_script'    => 'ok-ctsuite-extra-blocks',
		] );

		// ---------------------------------------------------------------
		// Beitrags-Blöcke: Liste / Raster / Karussell / Einzel-Teaser.
		// Gleiche Attribute, ein Render-Pfad ([okcts_beitraege]).
		// ---------------------------------------------------------------
		$bp_attrs = [
			'limit'         => [ 'type' => 'number', 'default' => 6 ],
			'style'         => [ 'type' => 'string', 'default' => 'card' ], // card | overlay | minimal
			'columns'       => [ 'type' => 'number', 'default' => 3 ],
			'group'         => [ 'type' => 'string', 'default' => '' ],   // ct_gruppe-Slugs (kommagetrennt)
			'offset'        => [ 'type' => 'number', 'default' => 0 ],
			'order'         => [ 'type' => 'string', 'default' => 'newest' ],
			'show_image'    => [ 'type' => 'boolean', 'default' => true ],
			'image_ratio'   => [ 'type' => 'string', 'default' => '16x9' ],
			'show_date'     => [ 'type' => 'boolean', 'default' => true ],
			'show_group'    => [ 'type' => 'boolean', 'default' => true ],
			'show_excerpt'  => [ 'type' => 'boolean', 'default' => true ],
			'excerpt_words' => [ 'type' => 'number', 'default' => 25 ],
			'read_more'     => [ 'type' => 'string', 'default' => '1' ],
			'title_tag'     => [ 'type' => 'string', 'default' => 'h3' ],
			'filter_group'  => [ 'type' => 'boolean', 'default' => false ],
			'filter_search' => [ 'type' => 'boolean', 'default' => false ],
			'filter_sort'   => [ 'type' => 'boolean', 'default' => false ],
			'pagination'    => [ 'type' => 'boolean', 'default' => false ],
			'heading'       => [ 'type' => 'string', 'default' => '' ],
			'show_archive_link' => [ 'type' => 'boolean', 'default' => false ],
			'color_mode'    => [ 'type' => 'string', 'default' => '' ], // '' | theme | group
			'color_primary' => [ 'type' => 'string', 'default' => '' ],
			'radius'        => [ 'type' => 'number', 'default' => 0 ],
			'gap'           => [ 'type' => 'number', 'default' => 0 ],
			'class'         => [ 'type' => 'string', 'default' => '' ],
		];

		register_block_type( 'oikode-ct-suite/beitraege-list', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [ 'limit' => 4 ] ],
			'title'            => esc_html__( 'ChurchTools: Posts list', 'oikode-ct-suite' ),
			'icon'             => 'excerpt-view',
			'category'         => 'oikode-ct',
			'supports'         => [ 'html' => false, 'customClassName' => true, 'anchor' => true ],
			'attributes'       => $bp_attrs,
			'render_callback'  => [ $this, 'render_beitraege_list' ],
			'editor_script'    => 'ok-ctsuite-post-blocks',
		] );

		register_block_type( 'oikode-ct-suite/beitraege-grid', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [ 'limit' => 6, 'columns' => 3 ] ],
			'title'            => esc_html__( 'ChurchTools: Posts grid', 'oikode-ct-suite' ),
			'icon'             => 'grid-view',
			'category'         => 'oikode-ct',
			'supports'         => [ 'html' => false, 'customClassName' => true, 'anchor' => true ],
			'attributes'       => $bp_attrs,
			'render_callback'  => [ $this, 'render_beitraege_grid' ],
			'editor_script'    => 'ok-ctsuite-post-blocks',
		] );

		$bp_carousel_attrs                      = $bp_attrs;
		$bp_carousel_attrs['carousel_autoplay'] = [ 'type' => 'number', 'default' => 0 ];

		register_block_type( 'oikode-ct-suite/beitraege-carousel', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [ 'limit' => 6, 'columns' => 3 ] ],
			'title'            => esc_html__( 'ChurchTools: Posts carousel', 'oikode-ct-suite' ),
			'icon'             => 'slides',
			'category'         => 'oikode-ct',
			'supports'         => [ 'html' => false, 'customClassName' => true, 'anchor' => true ],
			'attributes'       => $bp_carousel_attrs,
			'render_callback'  => [ $this, 'render_beitraege_carousel' ],
			'editor_script'    => 'ok-ctsuite-post-blocks',
		] );

		register_block_type( 'oikode-ct-suite/beitrag', [
			'api_version'      => 3,
			'example'          => [ 'attributes' => [ 'id' => 0 ] ],
			'title'            => esc_html__( 'ChurchTools: Post', 'oikode-ct-suite' ),
			'icon'             => 'media-text',
			'category'         => 'oikode-ct',
			'supports'         => [ 'html' => false, 'customClassName' => true, 'anchor' => true ],
			'attributes'       => [
				'id'            => [ 'type' => 'number', 'default' => 0 ], // 0 = neuester
				'group'         => [ 'type' => 'string', 'default' => '' ],
				'style'         => [ 'type' => 'string', 'default' => 'card' ], // card | overlay
				'image_ratio'   => [ 'type' => 'string', 'default' => 'original' ],
				'show_date'     => [ 'type' => 'boolean', 'default' => true ],
				'show_group'    => [ 'type' => 'boolean', 'default' => true ],
				'show_excerpt'  => [ 'type' => 'boolean', 'default' => true ],
				'excerpt_words' => [ 'type' => 'number', 'default' => 40 ],
				'read_more'     => [ 'type' => 'string', 'default' => '1' ],
				'title_tag'     => [ 'type' => 'string', 'default' => 'h2' ],
				'color_mode'    => [ 'type' => 'string', 'default' => '' ],
				'color_primary' => [ 'type' => 'string', 'default' => '' ],
				'radius'        => [ 'type' => 'number', 'default' => 0 ],
				'class'         => [ 'type' => 'string', 'default' => '' ],
			],
			'render_callback'  => [ $this, 'render_beitrag' ],
			'editor_script'    => 'ok-ctsuite-post-blocks',
		] );

	}

	public function register_category( array $categories ): array {
		// Gruppierung nach Plugin: ChurchTools (Termine/Gruppen) als
		// eigener Inserter-Bereich.
		$categories = array_values( array_filter(
			$categories,
			fn( $c ) => ! in_array( $c['slug'] ?? '', [ 'oikode-ct' ], true )
		) );
		$ok_icon = '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path fill="none" stroke="currentColor" stroke-width="1.5" d="M4 5h16v14H4z"/><path fill="none" stroke="currentColor" stroke-width="1.5" d="M4 9h16M8 3v4M16 3v4"/><circle cx="12" cy="14" r="2.5" fill="none" stroke="currentColor" stroke-width="1.5"/><path fill="none" stroke="currentColor" stroke-width="1.5" d="M12 14V11.5"/></svg>';
		array_unshift( $categories, [
			'slug'  => 'oikode-ct',
			'title' => __( 'oikode · ChurchTools', 'oikode-ct-suite' ),
			'icon'  => $ok_icon,
		] );
		return $categories;
	}

	/** @param array<string,mixed> $attributes */
	public function render_events( array $attributes ): string {
		Logger::info( 'block_render', 'Block-Render aufgerufen', [ 'attributes' => $attributes ] );
		try {
			$sort  = (string) ( $attributes['sort'] ?? 'asc' );
			$style = in_array( (string) ( $attributes['style'] ?? 'modern' ), [ 'modern', 'compact', 'minimal' ], true ) ? (string) ( $attributes['style'] ?? 'modern' ) : 'modern';
			$atts  = [
				'limit'         => max( 1, min( 100, (int) ( $attributes['limit'] ?? 5 ) ) ),
				'layout'        => in_array( strtolower( (string) ( $attributes['layout'] ?? 'list' ) ), [ 'grid', 'carousel' ], true )
					? strtolower( (string) ( $attributes['layout'] ?? 'list' ) ) : 'list',
				'carousel_autoplay' => max( 0, min( 60, (int) ( $attributes['carousel_autoplay'] ?? 0 ) ) ),
				'carousel_variant' => in_array( (string) ( $attributes['carousel_variant'] ?? 'cards' ), [ 'cards', 'full', 'peek', 'minimal' ], true ) ? (string) ( $attributes['carousel_variant'] ?? 'cards' ) : 'cards',
				'columns'       => max( 1, min( 4, (int) ( $attributes['columns'] ?? 3 ) ) ),
				'grid_style'    => in_array( (string) ( $attributes['grid_style'] ?? 'modern' ), [ 'modern', 'compact', 'minimal' ], true ) ? (string) ( $attributes['grid_style'] ?? 'modern' ) : 'modern',
				'archive'       => ! empty( $attributes['archive'] ) ? '1' : '0',
				'date_mode'     => in_array( strtolower( (string) ( $attributes['date_mode'] ?? 'now' ) ), [ 'now', 'day' ], true )
					? strtolower( (string) ( $attributes['date_mode'] ?? 'now' ) ) : 'now',
				'date_from'     => sanitize_text_field( (string) ( $attributes['date_from'] ?? '' ) ),
				'date_to'       => sanitize_text_field( (string) ( $attributes['date_to'] ?? '' ) ),
				'calendar'      => sanitize_text_field( (string) ( $attributes['calendar'] ?? '' ) ),
				'sort'          => in_array( $sort, [ 'asc', 'desc' ], true ) ? $sort : 'asc',
				'show_location' => ! empty( $attributes['show_location'] ) ? '1' : '0',
				'show_map'      => isset( $attributes['show_map'] ) && ! $attributes['show_map'] ? '0' : '1',
				'show_time'     => ! empty( $attributes['show_time'] ) ? '1' : '0',
				'show_calendar' => ! empty( $attributes['show_calendar'] ) ? '1' : '0',
				'show_services' => ! empty( $attributes['show_services'] ) ? '1' : '0',
				'show_agenda'   => ! empty( $attributes['show_agenda'] ) ? '1' : '0',
				'show_image'    => ! empty( $attributes['show_image'] ) ? '1' : '0',
				'time_range'    => ! empty( $attributes['time_range'] ) ? '1' : '0',
				'month_separator' => ! empty( $attributes['month_separator'] ) ? '1' : '0',
				'tags'          => sanitize_text_field( (string) ( $attributes['tags'] ?? '' ) ),
				'show_tags'     => ! empty( $attributes['show_tags'] ) ? '1' : '0',
				'show_info'     => ! empty( $attributes['show_info'] ) ? '1' : '0',
				'info_chars'    => max( 0, min( 2000, (int) ( $attributes['info_chars'] ?? 0 ) ) ),
				'info_source'   => in_array( strtolower( (string) ( $attributes['info_source'] ?? '' ) ), [ 'appointment', 'event', 'both', 'auto' ], true )
					? strtolower( (string) ( $attributes['info_source'] ?? '' ) ) : '',
				'color_primary' => sanitize_hex_color( (string) ( $attributes['color_primary'] ?? '' ) ) ?: '',
				'color_text'    => sanitize_hex_color( (string) ( $attributes['color_text'] ?? '' ) ) ?: '',
				'color_bg'      => sanitize_hex_color( (string) ( $attributes['color_bg'] ?? '' ) ) ?: '',
				'radius'        => max( 0, min( 40, (int) ( $attributes['radius'] ?? 0 ) ) ),
				'gap'           => max( 0, min( 80, (int) ( $attributes['gap'] ?? 0 ) ) ),
				'custom_css'    => trim( (string) ( $attributes['custom_css'] ?? '' ) ),
				'event_info'    => in_array( strtolower( (string) ( $attributes['event_info'] ?? '' ) ), [ 'direct', 'icon', 'tooltip', 'click', 'none' ], true )
					? strtolower( (string) ( $attributes['event_info'] ?? '' ) ) : '',
				'event_action'  => 'modal' === strtolower( (string) ( $attributes['event_action'] ?? '' ) ) ? 'modal' : '',
				'use_calendar_colors' => ! empty( $attributes['use_calendar_colors'] ) ? '1' : '0',
				'color_mode'    => in_array( strtolower( (string) ( $attributes['color_mode'] ?? '' ) ), [ 'calendar', 'theme', 'custom' ], true )
					? strtolower( (string) ( $attributes['color_mode'] ?? '' ) ) : '',
				'style'         => $style,
				'class'         => sanitize_html_class( (string) ( $attributes['class'] ?? '' ) ),
			];

			// Custom-CSS enthält beliebige Zeichen – separat übergeben statt im Shortcode-String.
			Shortcodes::set_pending_custom_css( $atts['custom_css'] );

			$html = do_shortcode( sprintf(
				'[%s limit="%d" layout="%s" carousel_autoplay="%d" carousel_variant="%s" columns="%d" grid_style="%s" archive="%s" date_mode="%s" calendar="%s" sort="%s" show_location="%s" show_map="%s" show_time="%s" show_calendar="%s" show_services="%s" show_agenda="%s" show_image="%s" time_range="%s" month_separator="%s" tags="%s" show_info="%s" info_chars="%d" info_source="%s" color_primary="%s" color_text="%s" color_bg="%s" radius="%d" gap="%d" event_info="%s" event_action="%s" use_calendar_colors="%s" color_mode="%s" style="%s" class="%s"]',
				'grid' === $atts['layout'] ? 'okcts_grid' : 'okcts_events',
				$atts['limit'],
				$atts['layout'],
				$atts['carousel_autoplay'],
				$atts['carousel_variant'],
				$atts['columns'],
				$atts['grid_style'],
				$atts['archive'],
				esc_attr( $atts['date_mode'] ),
				esc_attr( $atts['calendar'] ),
				$atts['sort'],
				$atts['show_location'],
				$atts['show_map'],
				$atts['show_time'],
				$atts['show_calendar'],
				$atts['show_services'],
				$atts['show_agenda'],
				$atts['show_image'],
				$atts['time_range'],
				$atts['month_separator'],
				esc_attr( $atts['tags'] ),
				$atts['show_info'],
				$atts['info_chars'],
				$atts['info_source'],
				$atts['color_primary'],
				$atts['color_text'],
				$atts['color_bg'],
				$atts['radius'],
				$atts['gap'],
				esc_attr( $atts['event_info'] ),
				$atts['event_action'],
				$atts['use_calendar_colors'],
				$atts['color_mode'],
				$atts['style'],
				esc_attr( $atts['class'] )
			) );
			Shortcodes::set_pending_custom_css( '' );
			Logger::info( 'block_render', 'Block-Render erfolgreich', [ 'html_length' => strlen( $html ) ] );
			return $html;
		} catch ( \Throwable $e ) {
			Logger::error( 'block_render', 'Block-Render fehlgeschlagen', [ 'error' => $e->getMessage() ] );
			return '<p class="error">' . esc_html( $e->getMessage() ) . '</p>';
		}
	}

	/** Countdown-Block: einzelner Termin mit Countdown-Timer. */
	public function render_countdown( array $attributes ): string {
		Logger::info( 'block_render', 'Countdown-Block-Render aufgerufen', [ 'attributes' => $attributes ] );
		try {
			$atts = [
				'id'            => max( 0, (int) ( $attributes['id'] ?? 0 ) ),
				'calendar'      => sanitize_text_field( (string) ( $attributes['calendar'] ?? '' ) ),
				'tags'          => sanitize_text_field( (string) ( $attributes['tags'] ?? '' ) ),
				'sort'          => in_array( (string) ( $attributes['sort'] ?? 'asc' ), [ 'asc', 'desc' ], true ) ? (string) ( $attributes['sort'] ?? 'asc' ) : 'asc',
				'archive'       => ! empty( $attributes['archive'] ) ? '1' : '0',
				'date_mode'     => in_array( strtolower( (string) ( $attributes['date_mode'] ?? 'now' ) ), [ 'now', 'day' ], true )
					? strtolower( (string) ( $attributes['date_mode'] ?? 'now' ) ) : 'now',
				'show_location' => ! empty( $attributes['show_location'] ) ? '1' : '0',
				'show_time'     => ! empty( $attributes['show_time'] ) ? '1' : '0',
				'show_calendar' => ! empty( $attributes['show_calendar'] ) ? '1' : '0',
				'show_services' => ! empty( $attributes['show_services'] ) ? '1' : '0',
				'show_image'    => ! empty( $attributes['show_image'] ) ? '1' : '0',
				'time_range'    => ! empty( $attributes['time_range'] ) ? '1' : '0',
				'show_info'     => ! empty( $attributes['show_info'] ) ? '1' : '0',
				'info_chars'    => max( 0, min( 2000, (int) ( $attributes['info_chars'] ?? 0 ) ) ),
				'info_source'   => in_array( strtolower( (string) ( $attributes['info_source'] ?? '' ) ), [ 'appointment', 'event', 'both', 'auto' ], true )
					? strtolower( (string) ( $attributes['info_source'] ?? '' ) ) : '',
				'color_primary' => sanitize_hex_color( (string) ( $attributes['color_primary'] ?? '' ) ) ?: '',
				'color_text'    => sanitize_hex_color( (string) ( $attributes['color_text'] ?? '' ) ) ?: '',
				'color_bg'      => sanitize_hex_color( (string) ( $attributes['color_bg'] ?? '' ) ) ?: '',
				'radius'        => max( 0, min( 40, (int) ( $attributes['radius'] ?? 0 ) ) ),
				'gap'           => max( 0, min( 80, (int) ( $attributes['gap'] ?? 0 ) ) ),
				'custom_css'    => trim( (string) ( $attributes['custom_css'] ?? '' ) ),
				'use_calendar_colors' => ! empty( $attributes['use_calendar_colors'] ) ? '1' : '0',
				'color_mode'    => in_array( strtolower( (string) ( $attributes['color_mode'] ?? '' ) ), [ 'calendar', 'theme', 'custom' ], true )
					? strtolower( (string) ( $attributes['color_mode'] ?? '' ) ) : '',
				'style'         => in_array( (string) ( $attributes['style'] ?? 'hero' ), [ 'hero', 'card', 'minimal', 'ring', 'banner', 'split' ], true ) ? (string) ( $attributes['style'] ?? 'hero' ) : 'hero',
				'class'         => sanitize_html_class( (string) ( $attributes['class'] ?? '' ) ),
			];

			Shortcodes::set_pending_custom_css( $atts['custom_css'] );
			$html = do_shortcode( sprintf(
				'[okcts_countdown id="%d" calendar="%s" tags="%s" sort="%s" archive="%s" date_mode="%s" show_location="%s" show_time="%s" show_calendar="%s" show_services="%s" show_image="%s" time_range="%s" show_info="%s" info_chars="%d" info_source="%s" color_primary="%s" color_text="%s" color_bg="%s" radius="%d" gap="%s" use_calendar_colors="%s" color_mode="%s" style="%s" class="%s"]',
				$atts['id'],
				esc_attr( $atts['calendar'] ),
				esc_attr( $atts['tags'] ),
				$atts['sort'],
				$atts['archive'],
				esc_attr( $atts['date_mode'] ),
				$atts['show_location'],
				$atts['show_time'],
				$atts['show_calendar'],
				$atts['show_services'],
				$atts['show_image'],
				$atts['time_range'],
				$atts['show_info'],
				$atts['info_chars'],
				$atts['info_source'],
				$atts['color_primary'],
				$atts['color_text'],
				$atts['color_bg'],
				$atts['radius'],
				$atts['gap'],
				$atts['use_calendar_colors'],
				esc_attr( $atts['color_mode'] ),
				$atts['style'],
				esc_attr( $atts['class'] )
			) );
			Shortcodes::set_pending_custom_css( '' );
			Logger::info( 'block_render', 'Countdown-Block-Render erfolgreich', [ 'html_length' => strlen( $html ) ] );
			return $html;
		} catch ( \Throwable $e ) {
			Logger::error( 'block_render', 'Countdown-Block-Render fehlgeschlagen', [ 'error' => $e->getMessage() ] );
			return '<p class="error">' . esc_html( $e->getMessage() ) . '</p>';
		}
	}

	/** Karussell-Block: layout="carousel" erzwingen, Rest wie events. */
	/** @param array<string,mixed> $attributes */
	public function render_agenda( array $attributes ): string {
		try {
			$event    = max( 0, (int) ( $attributes['event'] ?? 0 ) );
			$calendar = sanitize_text_field( (string) ( $attributes['calendar'] ?? '' ) );
			$title    = sanitize_text_field( (string) ( $attributes['title'] ?? '' ) );
			$class    = sanitize_html_class( (string) ( $attributes['class'] ?? '' ) );
			$bool     = static fn( $k ) => ! empty( $attributes[ $k ] ) ? '1' : '0';

			$sc = sprintf(
				'[okcts_agenda event="%d" calendar="%s" title="%s" show_title="%s" show_times="%s" show_songs="%s" show_headers="%s" show_before="%s" show_note="%s" types="%s" only="%s" exclude="%s" global_filter="%s" show_song_details="%s" show_duration="%s" class="%s"]',
				$event,
				esc_attr( $calendar ),
				esc_attr( $title ),
				$bool( 'show_title' ),
				$bool( 'show_times' ),
				$bool( 'show_songs' ),
				$bool( 'show_headers' ),
				$bool( 'show_before' ),
				$bool( 'show_note' ),
				esc_attr( sanitize_text_field( (string) ( $attributes['types'] ?? '' ) ) ),
				esc_attr( sanitize_text_field( (string) ( $attributes['only'] ?? '' ) ) ),
				esc_attr( sanitize_text_field( (string) ( $attributes['exclude'] ?? '' ) ) ),
				$bool( 'global_filter' ),
				$bool( 'show_song_details' ),
				$bool( 'show_duration' ),
				esc_attr( $class )
			);

			if ( ! empty( $attributes['color_primary'] ) ) {
				$color = sanitize_hex_color( (string) $attributes['color_primary'] );
				if ( $color ) {
					$html  = do_shortcode( $sc );
					$style = '--okcts-primary:' . $color . ';';
					return $html ? '<div style="' . esc_attr( $style ) . '">' . $html . '</div>' : '';
				}
			}

			return do_shortcode( $sc );
		} catch ( \Throwable $e ) {
			Logger::error( 'block_render', 'Agenda-Block-Render fehlgeschlagen', [ 'error' => $e->getMessage() ] );
			return '';
		}
	}

	/** @param array<string,mixed> $attributes */
	public function render_groups( array $attributes ): string {
		try {
			$bool = static fn( $k ) => ! empty( $attributes[ $k ] ) ? '1' : '0';
			$sc   = sprintf(
				'[okcts_groups ids="%s" layout="%s" columns="%d" show_image="%s" show_note="%s" note_chars="%d" show_meeting="%s" show_leaders="%s" class="%s"]',
				esc_attr( sanitize_text_field( (string) ( $attributes['ids'] ?? '' ) ) ),
				'list' === (string) ( $attributes['layout'] ?? '' ) ? 'list' : 'grid',
				max( 1, min( 4, (int) ( $attributes['columns'] ?? 3 ) ) ),
				$bool( 'show_image' ),
				$bool( 'show_note' ),
				max( 0, (int) ( $attributes['note_chars'] ?? 160 ) ),
				$bool( 'show_meeting' ),
				$bool( 'show_leaders' ),
				esc_attr( sanitize_html_class( (string) ( $attributes['class'] ?? '' ) ) )
			);
			return do_shortcode( $sc );
		} catch ( \Throwable $e ) {
			Logger::error( 'block_render', 'Gruppen-Block-Render fehlgeschlagen', [ 'error' => $e->getMessage() ] );
			return '';
		}
	}

	/** Preset-Block: rendert das gespeicherte Preset als okcts_preset-Shortcode. */
	public function render_preset( array $attributes ): string {
		try {
			$id    = (string) ( $attributes['preset'] ?? '' );
			$class = sanitize_html_class( (string) ( $attributes['class'] ?? '' ) );
			return do_shortcode( sprintf( '[okcts_preset id="%s" class="%s"]', esc_attr( $id ), esc_attr( $class ) ) );
		} catch ( \Throwable $e ) {
			Logger::error( 'block_render', 'Preset-Block-Render fehlgeschlagen', [ 'error' => $e->getMessage() ] );
			return '';
		}
	}

	/** Beitragsliste → [okcts_beitraege layout="list"]. */
	public function render_beitraege_list( array $attributes ): string {
		return $this->render_beitraege( $attributes, 'list' );
	}

	/** Beitragsraster → [okcts_beitraege layout="grid"]. */
	public function render_beitraege_grid( array $attributes ): string {
		return $this->render_beitraege( $attributes, 'grid' );
	}

	/** Beitragskarussell → [okcts_beitraege layout="carousel"]. */
	public function render_beitraege_carousel( array $attributes ): string {
		return $this->render_beitraege( $attributes, 'carousel' );
	}

	/** Einzel-Teaser → [okcts_beitrag]. */
	public function render_beitrag( array $attributes ): string {
		try {
			return do_shortcode( '[okcts_beitrag' . self::atts_string( [
				'id'            => (int) ( $attributes['id'] ?? 0 ),
				'group'         => (string) ( $attributes['group'] ?? '' ),
				'style'         => (string) ( $attributes['style'] ?? 'card' ),
				'image_ratio'   => (string) ( $attributes['image_ratio'] ?? 'original' ),
				'show_date'     => ! empty( $attributes['show_date'] ) ? '1' : '0',
				'show_group'    => ! empty( $attributes['show_group'] ) ? '1' : '0',
				'show_excerpt'  => ! empty( $attributes['show_excerpt'] ) ? '1' : '0',
				'excerpt_words' => (int) ( $attributes['excerpt_words'] ?? 40 ),
				'read_more'     => (string) ( $attributes['read_more'] ?? '1' ),
				'title_tag'     => (string) ( $attributes['title_tag'] ?? 'h2' ),
				'color_mode'    => (string) ( $attributes['color_mode'] ?? '' ),
				'color_primary' => (string) ( $attributes['color_primary'] ?? '' ),
				'radius'        => (int) ( $attributes['radius'] ?? 0 ),
				'class'         => (string) ( $attributes['class'] ?? '' ),
			] ) . ']' );
		} catch ( \Throwable $e ) {
			Logger::error( 'block_render', 'Beitrag-Block-Render fehlgeschlagen', [ 'error' => $e->getMessage() ] );
			return '';
		}
	}

	/** Gemeinsamer Render-Pfad der drei Beitrags-Blöcke. */
	private function render_beitraege( array $attributes, string $layout ): string {
		try {
			$filter = [];
			foreach ( [ 'group' => 'filter_group', 'search' => 'filter_search', 'sort' => 'filter_sort' ] as $name => $attr ) {
				if ( ! empty( $attributes[ $attr ] ) ) {
					$filter[] = $name;
				}
			}
			return do_shortcode( '[okcts_beitraege' . self::atts_string( [
				'layout'            => $layout,
				'limit'             => (int) ( $attributes['limit'] ?? 6 ),
				'style'             => (string) ( $attributes['style'] ?? 'card' ),
				'columns'           => (int) ( $attributes['columns'] ?? 3 ),
				'group'             => (string) ( $attributes['group'] ?? '' ),
				'offset'            => (int) ( $attributes['offset'] ?? 0 ),
				'order'             => (string) ( $attributes['order'] ?? 'newest' ),
				'show_image'        => ! empty( $attributes['show_image'] ) ? '1' : '0',
				'image_ratio'       => (string) ( $attributes['image_ratio'] ?? '16x9' ),
				'show_date'         => ! empty( $attributes['show_date'] ) ? '1' : '0',
				'show_group'        => ! empty( $attributes['show_group'] ) ? '1' : '0',
				'show_excerpt'      => ! empty( $attributes['show_excerpt'] ) ? '1' : '0',
				'excerpt_words'     => (int) ( $attributes['excerpt_words'] ?? 25 ),
				'read_more'         => (string) ( $attributes['read_more'] ?? '1' ),
				'title_tag'         => (string) ( $attributes['title_tag'] ?? 'h3' ),
				'filter'            => implode( ',', $filter ),
				'pagination'        => ! empty( $attributes['pagination'] ) ? '1' : '0',
				'heading'           => (string) ( $attributes['heading'] ?? '' ),
				'show_archive_link' => ! empty( $attributes['show_archive_link'] ) ? '1' : '0',
				'carousel_autoplay' => (int) ( $attributes['carousel_autoplay'] ?? 0 ),
				'color_mode'        => (string) ( $attributes['color_mode'] ?? '' ),
				'color_primary'     => (string) ( $attributes['color_primary'] ?? '' ),
				'radius'            => (int) ( $attributes['radius'] ?? 0 ),
				'gap'               => (int) ( $attributes['gap'] ?? 0 ),
				'class'             => (string) ( $attributes['class'] ?? '' ),
			] ) . ']' );
		} catch ( \Throwable $e ) {
			Logger::error( 'block_render', 'Beitrags-Block-Render fehlgeschlagen', [ 'error' => $e->getMessage() ] );
			return '';
		}
	}

	/**
	 * Attribut-Map → ` key="value"`-String für den Shortcode.
	 * Leere Werte werden weggelassen.
	 *
	 * @param array<string,string|int> $atts
	 */
	private static function atts_string( array $atts ): string {
		$out = '';
		foreach ( $atts as $k => $v ) {
			$v = (string) $v;
			if ( '' === $v ) {
				continue;
			}
			$out .= ' ' . $k . '="' . esc_attr( $v ) . '"';
		}
		return $out;
	}

	/** ct_gruppe-Terme als Optionen für die Gruppen-Checkboxen. */
	private function post_group_options(): array {
		$terms = get_terms( [ 'taxonomy' => \Oikode\CtSuite\Sync\PostSync::TAX, 'hide_empty' => false ] );
		$out   = [];
		foreach ( (array) $terms as $t ) {
			if ( $t instanceof \WP_Term ) {
				$out[] = [ 'value' => (string) $t->slug, 'label' => (string) $t->name ];
			}
		}
		return $out;
	}

	/** ct_beitrag-Posts als Optionen für den Beitrag-Block (id=0 = neuester). */
	private function post_options(): array {
		$posts = get_posts( [
			'post_type'      => \Oikode\CtSuite\Sync\PostSync::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
		] );
		$out   = [];
		foreach ( (array) $posts as $p ) {
			$out[] = [
				'id'    => (int) $p->ID,
				'label' => get_the_date( 'd.m.Y', $p ) . ' – ' . (string) $p->post_title,
			];
		}
		return $out;
	}

	public function render_carousel_events( array $attributes ): string {
		$attributes['layout'] = 'carousel';
		return $this->render_events( $attributes );
	}

	/** Grid-Block: immer layout="grid", grid_style wird auf style abgebildet (minimal blendet Dienste aus). */
	public function render_grid_events( array $attributes ): string {
		$attributes['layout'] = 'grid';
		$attributes['style']  = $attributes['grid_style'] ?? 'modern';
		return $this->render_events( $attributes );
	}

	/**
	 * Gemeinsame Attribut-Übersetzung für die Detail-Blöcke
	 * (event) → Shortcode-Attribut-Array.
	 */
	private function detail_atts( array $attributes ): array {
		return [
			'id'             => max( 0, (int) ( $attributes['id'] ?? 0 ) ),
			'calendar'       => sanitize_text_field( (string) ( $attributes['calendar'] ?? '' ) ),
			'tags'           => sanitize_text_field( (string) ( $attributes['tags'] ?? '' ) ),
			'sort'           => in_array( (string) ( $attributes['sort'] ?? 'asc' ), [ 'asc', 'desc' ], true )
				? (string) ( $attributes['sort'] ?? 'asc' ) : 'asc',
			'archive'        => ! empty( $attributes['archive'] ) ? '1' : '0',
			'date_mode'      => in_array( strtolower( (string) ( $attributes['date_mode'] ?? 'now' ) ), [ 'now', 'day' ], true )
				? strtolower( (string) ( $attributes['date_mode'] ?? 'now' ) ) : 'now',
			'show_location'  => ! empty( $attributes['show_location'] ) ? '1' : '0',
			'show_time'      => ! empty( $attributes['show_time'] ) ? '1' : '0',
			'show_calendar'  => ! empty( $attributes['show_calendar'] ) ? '1' : '0',
			'show_services'  => ! empty( $attributes['show_services'] ) ? '1' : '0',
			'show_agenda'    => ! empty( $attributes['show_agenda'] ) ? '1' : '0',
			'show_image'     => ! empty( $attributes['show_image'] ) ? '1' : '0',
			'show_info'      => ! empty( $attributes['show_info'] ) ? '1' : '0',
			'info_chars'     => max( 0, min( 2000, (int) ( $attributes['info_chars'] ?? 0 ) ) ),
			'info_source'    => in_array( strtolower( (string) ( $attributes['info_source'] ?? '' ) ), [ 'appointment', 'event', 'both', 'auto' ], true )
				? strtolower( (string) ( $attributes['info_source'] ?? '' ) ) : '',
			'time_range'     => ! empty( $attributes['time_range'] ) ? '1' : '0',
			'color_primary'  => sanitize_hex_color( (string) ( $attributes['color_primary'] ?? '' ) ) ?: '',
			'color_text'     => sanitize_hex_color( (string) ( $attributes['color_text'] ?? '' ) ) ?: '',
			'color_bg'       => sanitize_hex_color( (string) ( $attributes['color_bg'] ?? '' ) ) ?: '',
			'radius'         => max( 0, min( 40, (int) ( $attributes['radius'] ?? 0 ) ) ),
			'custom_css'     => trim( (string) ( $attributes['custom_css'] ?? '' ) ),
			'class'          => sanitize_html_class( (string) ( $attributes['class'] ?? '' ) ),
			'use_calendar_colors' => ! empty( $attributes['use_calendar_colors'] ) ? '1' : '0',
			'color_mode'     => in_array( strtolower( (string) ( $attributes['color_mode'] ?? '' ) ), [ 'calendar', 'theme', 'custom' ], true )
				? strtolower( (string) ( $attributes['color_mode'] ?? '' ) ) : '',
		];
	}

	/** Baut die gemeinsame Shortcode-Attribut-Zeichenkette für detail-Blöcke. */
	private function detail_sc_string( string $name, array $atts, array $extra = [] ): string {
		$atts = array_merge( $atts, $extra );
		unset( $atts['custom_css'] ); // läuft über pending_custom_css, nicht im Shortcode-String
		$parts = [];
		foreach ( $atts as $k => $v ) {
			$parts[] = $k . '="' . esc_attr( (string) $v ) . '"';
		}
		return '[' . $name . ' ' . implode( ' ', $parts ) . ']';
	}

	/** @param array<string,mixed> $attributes */
	public function render_single_event( array $attributes ): string {
		try {
			$style = in_array( (string) ( $attributes['style'] ?? 'card' ), [ 'card', 'split', 'minimal' ], true )
				? (string) $attributes['style'] : 'card';
			$atts  = $this->detail_atts( $attributes );
			Shortcodes::set_pending_custom_css( $atts['custom_css'] );
			$html  = do_shortcode( $this->detail_sc_string( 'okcts_event', $atts, [ 'style' => $style ] ) );
			Shortcodes::set_pending_custom_css( '' );
			return $html;
		} catch ( \Throwable $e ) {
			Logger::error( 'block_render', 'Event-Block-Render fehlgeschlagen', [ 'error' => $e->getMessage() ] );
			return '<p class="error">' . esc_html( $e->getMessage() ) . '</p>';
		}
	}

	/** @param array<string,mixed> $attributes */
	public function render_calendar( array $attributes ): string {
		Logger::info( 'block_render', 'Calendar-Block-Render aufgerufen', [ 'attributes' => $attributes ] );
		try {
			$atts = [
				'calendar'      => sanitize_text_field( (string) ( $attributes['calendar'] ?? '' ) ),
				'view'          => in_array( strtolower( (string) ( $attributes['view'] ?? 'month' ) ), [ 'month', 'week', 'day' ], true )
					? strtolower( (string) ( $attributes['view'] ?? 'month' ) ) : 'month',
				'show_location' => ! empty( $attributes['show_location'] ) ? '1' : '0',
				'show_map'      => isset( $attributes['show_map'] ) && ! $attributes['show_map'] ? '0' : '1',
				'show_time'     => ! empty( $attributes['show_time'] ) ? '1' : '0',
				'info_icon'     => ! empty( $attributes['info_icon'] ) ? '1' : '0',
				'event_info'    => in_array( strtolower( (string) ( $attributes['event_info'] ?? '' ) ), [ 'direct', 'tooltip', 'click', 'icon', 'none' ], true )
					? strtolower( (string) ( $attributes['event_info'] ?? '' ) ) : '',
				'tags'          => sanitize_text_field( (string) ( $attributes['tags'] ?? '' ) ),
				'show_filter'   => ! empty( $attributes['show_filter'] ) ? '1' : '0',
				'show_calendar' => ! empty( $attributes['show_calendar'] ) ? '1' : '0',
				'time_range'    => ! empty( $attributes['time_range'] ) ? '1' : '0',
				'show_services' => ! empty( $attributes['show_services'] ) ? '1' : '0',
				'show_agenda'   => ! empty( $attributes['show_agenda'] ) ? '1' : '0',
				'info_source'   => in_array( strtolower( (string) ( $attributes['info_source'] ?? '' ) ), [ 'appointment', 'event', 'both', 'auto' ], true )
					? strtolower( (string) ( $attributes['info_source'] ?? '' ) ) : '',
				'color_mode'    => in_array( strtolower( (string) ( $attributes['color_mode'] ?? '' ) ), [ 'calendar', 'theme', 'custom' ], true )
					? strtolower( (string) ( $attributes['color_mode'] ?? '' ) ) : '',
				'use_calendar_colors' => ! empty( $attributes['use_calendar_colors'] ) ? '1' : '0',
				'color_primary' => sanitize_hex_color( (string) ( $attributes['color_primary'] ?? '' ) ) ?: '',
				'color_text'    => sanitize_hex_color( (string) ( $attributes['color_text'] ?? '' ) ) ?: '',
				'color_bg'      => sanitize_hex_color( (string) ( $attributes['color_bg'] ?? '' ) ) ?: '',
				'radius'        => max( 0, min( 40, (int) ( $attributes['radius'] ?? 0 ) ) ),
				'gap'           => max( 0, min( 20, (int) ( $attributes['gap'] ?? 0 ) ) ),
				'custom_css'    => trim( (string) ( $attributes['custom_css'] ?? '' ) ),
				'class'         => sanitize_html_class( (string) ( $attributes['class'] ?? '' ) ),
			];

			Shortcodes::set_pending_custom_css( $atts['custom_css'] );

			$html = do_shortcode( sprintf(
				'[okcts_calendar calendar="%s" view="%s" show_location="%s" show_map="%s" show_time="%s" info_icon="%s" event_info="%s" tags="%s" show_filter="%s" show_calendar="%s" time_range="%s" show_services="%s" show_agenda="%s" info_source="%s" color_mode="%s" use_calendar_colors="%s" color_primary="%s" color_text="%s" color_bg="%s" radius="%d" gap="%d" class="%s"]',
				esc_attr( $atts['calendar'] ),
				esc_attr( $atts['view'] ),
				$atts['show_location'],
				$atts['show_map'],
				$atts['show_time'],
				$atts['info_icon'],
				esc_attr( $atts['event_info'] ),
				esc_attr( $atts['tags'] ),
				esc_attr( $atts['show_filter'] ),
				$atts['show_calendar'],
				$atts['time_range'],
				$atts['show_services'],
				$atts['show_agenda'],
				esc_attr( $atts['info_source'] ),
				esc_attr( $atts['color_mode'] ),
				$atts['use_calendar_colors'],
				$atts['color_primary'],
				$atts['color_text'],
				$atts['color_bg'],
				$atts['radius'],
				$atts['gap'],
				esc_attr( $atts['class'] )
			) );
			Shortcodes::set_pending_custom_css( '' );
			return $html;
		} catch ( \Throwable $e ) {
			Logger::error( 'block_render', 'Calendar-Block-Render fehlgeschlagen', [ 'error' => $e->getMessage() ] );
			return '<p class="error">' . esc_html( $e->getMessage() ) . '</p>';
		}
	}

	/** @return array<int,array{label:string,value:string}> */
	private function calendar_options(): array {
		$options = [];
		foreach ( ( new CalendarsRepository() )->all() as $cal ) {
			$options[] = [
				'label' => (string) ( $cal->name_translated ?: $cal->name ),
				'value' => (string) $cal->calendar_id,
			];
		}
		return $options;
	}

	/** @return array<int,array{label:string,value:string}> */
	private function tag_options(): array {
		$options = [];
		foreach ( ( new EventsRepository() )->distinct_tags() as $tag ) {
			$options[] = [ 'label' => $tag, 'value' => $tag ];
		}
		return $options;
	}

	/**
	 * Zukünftige Termine als Dropdown-Optionen für den
	 * Termin-Block (Auswahl per id-Attribut).
	 *
	 * @return array<int,array{id:int,label:string}>
	 */
	private function event_options(): array {
		$events = ( new EventsRepository() )->upcoming_filtered(
			gmdate( 'Y-m-d H:i:s' ),
			gmdate( 'Y-m-d H:i:s', time() + YEAR_IN_SECONDS ),
			[ 'sort' => 'start_asc', 'limit' => 100 ]
		);
		$options = [];
		foreach ( $events as $e ) {
			$date = Time::format( (string) $e->start_datetime, 'date' );
			$time = Time::format( (string) $e->start_datetime, 'time' );
			$options[] = [
				'id'        => (int) $e->id,
				'calendar'  => (string) $e->calendar_id,
				'tags'      => EventsRepository::normalize_tags( (string) ( $e->tags ?? '' ) ),
				'label'     => trim( $date . ' ' . $time ) . ' – ' . (string) $e->title,
			];
		}
		return $options;
	}

	/** Fängt Fehler beim REST-Render ab und loggt sie. */
	public function catch_render_error( $pre_render, $block ) {
		Logger::info( 'block_render', 'REST-Render aufgerufen', [ 'block' => $block ] );
		return $pre_render;
	}

	/** Kompakte Sidebar-Styles nur im Editor. */
	public function enqueue_editor_styles(): void {
		$path = OKCTS_DIR . 'assets/css/ok-ctsuite-editor.css';
		if ( is_readable( $path ) ) {
			wp_enqueue_style(
				'ok-ctsuite-editor',
				OKCTS_URL . 'assets/css/ok-ctsuite-editor.css',
				[],
				(string) filemtime( $path )
			);
		}

		// Nicht-iframete Editoren (Meta-Boxen vorhanden) lassen enqueue_block_assets
		// nicht greifen → Frontend-Styles zusätzlich ins Editor-Dokument laden,
		// damit die SSR-Vorschau identisch zum Frontend aussieht.
		foreach ( [ 'ok-ctsuite-frontend', 'ok-ctsuite-carousel' ] as $handle ) {
			$css = OKCTS_DIR . 'assets/css/' . $handle . '.css';
			if ( is_readable( $css ) ) {
				wp_enqueue_style( $handle, OKCTS_URL . 'assets/css/' . $handle . '.css', [], (string) filemtime( $css ) );
			}
		}
		if ( wp_script_is( 'ok-ctsuite-carousel', 'registered' ) ) {
			wp_enqueue_script( 'ok-ctsuite-carousel' );
		}

		// ok-ctsuite-calendar.js wird als Dependency des Kalender-Block-Skripts geladen.
	}

	/** Lädt Frontend-Styles und -Skripte auch im Gutenberg-Editor-Iframe. */
	public function enqueue_frontend_styles(): void {
		$style_path = OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css';
		if ( is_readable( $style_path ) ) {
			wp_enqueue_style(
				'ok-ctsuite-frontend',
				OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',
				[],
				(string) filemtime( $style_path )
			);
		}

		$carousel_style_path = OKCTS_DIR . 'assets/css/ok-ctsuite-carousel.css';
		if ( is_readable( $carousel_style_path ) ) {
			wp_enqueue_style(
				'ok-ctsuite-carousel',
				OKCTS_URL . 'assets/css/ok-ctsuite-carousel.css',
				[ 'ok-ctsuite-frontend' ],
				(string) filemtime( $carousel_style_path )
			);
		}

		// Interaktions-Skripte (Modal/Tooltip, Kalender-Navigation, Karussell)
		// im Editor-Iframe, damit die SSR-Vorschau vollständig funktioniert.
		foreach ( [ 'ok-ctsuite-events', 'ok-ctsuite-calendar', 'ok-ctsuite-carousel', 'ok-ctsuite-countdown' ] as $handle ) {
			if ( wp_script_is( $handle, 'registered' ) ) {
				wp_enqueue_script( $handle );
			}
		}
	}
}
