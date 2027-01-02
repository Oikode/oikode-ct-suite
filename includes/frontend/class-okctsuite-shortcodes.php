<?php
/**
 * Shortcodes: Frontend-Ausgabe der synchronisierten ChurchTools-Daten.
 *
 * Aktuell implementiert: [okcts_events] (Liste), [okcts_grid] (Raster),
 * [okcts_calendar] (Monat/Woche/Tag).
 *
 * Alt-Pendant: churchtools_events / cts_* (churchtools-suite) – die
 * Attribute sind bewusst verschlankt und werden schrittweise erweitert.
 *
 * @package Oikode\CtSuite
 */

namespace Oikode\CtSuite\Frontend;

use Oikode\CtSuite\Sync\AgendasRepository;
use Oikode\CtSuite\Sync\CalendarsRepository;
use Oikode\CtSuite\Sync\EventsRepository;
use Oikode\CtSuite\Sync\EventServicesRepository;
use Oikode\CtSuite\Sync\GroupsRepository;
use Oikode\CtSuite\Image\ImageHelper;
use Oikode\CtSuite\Time;

defined( 'ABSPATH' ) || exit;

final class Shortcodes {

	private static ?Shortcodes $instance = null;

	private function __construct() {}

	public static function instance(): Shortcodes {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run(): void {
		add_action( 'init', [ $this, 'register' ] );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
	}

	/** Vom Block-Renderer gesetztes Custom-CSS (umgeht Shortcode-String-Escaping). */
	public static ?string $pending_custom_css = null;

	public static function set_pending_custom_css( string $css ): void {
		self::$pending_custom_css = $css;
	}

	public function register(): void {
		add_shortcode( 'okcts_events', [ $this, 'events' ] );
		add_shortcode( 'okcts_grid', [ $this, 'grid' ] );
		add_shortcode( 'okcts_calendar', [ $this, 'calendar' ] );
		add_shortcode( 'okcts_event', [ $this, 'event' ] );
		add_shortcode( 'okcts_countdown', [ $this, 'countdown' ] );
		add_shortcode( 'okcts_agenda', [ $this, 'agenda' ] );
		add_shortcode( 'okcts_groups', [ $this, 'groups' ] );
		add_shortcode( 'okcts_preset', [ $this, 'preset' ] );
		add_shortcode( 'okcts_beitraege', [ $this, 'beitraege' ] );
		add_shortcode( 'okcts_beitrag', [ $this, 'beitrag' ] );
	}

	/**
	 * [okcts_preset id="uuid" class="extra"]
	 * Rendert ein gespeichertes Preset (Preset-Manager) als okcts_events.
	 */
	public function preset( array $atts = [] ): string {
		$atts   = shortcode_atts( [ 'id' => '', 'class' => '' ], $atts, 'okcts_preset' );
		$preset = \Oikode\CtSuite\Presets::all()[ (string) $atts['id'] ] ?? null;
		if ( null === $preset ) {
			return '';
		}
		$p_atts = (array) $preset['atts'];
		$class  = sanitize_html_class( (string) $atts['class'] );
		if ( '' !== $class ) {
			$p_atts['class'] = trim( (string) ( $p_atts['class'] ?? '' ) . ' ' . $class );
		}
		self::set_pending_custom_css( (string) ( $p_atts['custom_css'] ?? '' ) );
		$html = do_shortcode( \Oikode\CtSuite\Presets::to_shortcode( $p_atts ) );
		self::set_pending_custom_css( '' );
		return $html;
	}

	public function register_rest_routes(): void {
		register_rest_route( 'okcts/v1', '/calendar-month', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'rest_calendar_month' ],
			'permission_callback' => '__return_true',
			'args'                => [
				'view'        => [ 'type' => 'string', 'default' => 'month' ],
				'date'        => [ 'type' => 'string', 'default' => '' ],
				'calendar'     => [ 'type' => 'string', 'default' => '' ],
				'show_location' => [ 'type' => 'string', 'default' => '1' ],
				'show_time'    => [ 'type' => 'string', 'default' => '1' ],
				'color_mode'   => [ 'type' => 'string', 'default' => '' ],
				'use_calendar_colors' => [ 'type' => 'string', 'default' => '1' ],
				'event_info'   => [ 'type' => 'string', 'default' => 'icon' ],
				'tags'         => [ 'type' => 'string', 'default' => '' ],
				'show_calendar' => [ 'type' => 'string', 'default' => '1' ],
				'time_range'   => [ 'type' => 'string', 'default' => '0' ],
				'show_services' => [ 'type' => 'string', 'default' => '1' ],
			],
		] );
	}

	/**
	 * [okcts_grid limit="6" columns="3" grid_style="modern"]
	 * Raster-Anzeige – eigene Shortcode-Variante von okcts_events (layout="grid").
	 */
	public function grid( array $atts = [], ?string $content = null, string $tag = '' ): string {
		$atts['layout'] = 'grid';
		return $this->events( $atts, $content, 'okcts_grid' );
	}

	/**
	 * [okcts_events limit="5" calendar="1,2" sort="asc" show_location="1"]
	 * Liste kommender Termine aus den synchronisierten Daten.
	 */
	public function events( array $atts = [], ?string $content = null, string $tag = '' ): string {
		$raw_atts = $atts;
		$atts = shortcode_atts( [
			'limit'           => 5,
			'calendar'        => '',
			'sort'            => 'asc',
			'archive'         => '0', // '1' = nur vergangene Termine (Archiv)
			'date_mode'       => 'now', // 'now' = ab/bis jetzt, 'day' = ab/bis heute 0:00 Uhr
			'date_from'       => '', // freies Start-Datum (Y-m-d) – übersteuert date_mode
			'date_to'         => '', // freies End-Datum (Y-m-d, inkl. Tagesende)
			'show_location'   => '1',
			'show_map'        => '1',
			'show_time'       => '1',
			'show_calendar'   => '1',
			'show_services'   => '0',
			'show_agenda'     => '0', // '1' = Agenda-Punkte im Detail-Modal
			'show_image'      => '0',
			'time_range'      => '0', // '1' = „von – bis" mit Endzeit
			'month_separator' => '1',
			'tags'            => '', // kommagetrennt, ODER-Filter
			'show_tags'       => '0', // '1' = Event-Tags als Badges (Grid/Karussell)
			'show_info'       => '1', // Beschreibung/Detailinfos
			'info_source'     => 'both', // appointment | event | both | auto
			'info_chars'      => '0', // max. Zeichen der Beschreibung (0 = 20 Wörter)
			'style'           => 'modern', // modern | compact | minimal (nur layout="list")
			'layout'          => 'list', // list | grid | carousel
			'grid_style'      => 'modern', // modern | compact | minimal (nur layout="grid")
			'carousel_autoplay' => '0', // Autoplay-Intervall in Sekunden (0 = aus)
			'carousel_variant' => 'cards', // cards | full | peek | minimal
			'columns'         => 3, // Grid-Spalten (1–4)
			'color_primary'   => '', // Akzentfarbe (Datumsbox, Punkte)
			'color_text'      => '', // Textfarbe
			'color_bg'        => '', // Karten-Hintergrund
			'radius'          => '', // Eckenradius in px (0 = Standard)
			'gap'             => '', // Abstand zwischen Terminen in px (0 = Standard 16px)
			'custom_css'      => '', // eigenes CSS (auf diesen Block begrenzt)
			'event_info'      => '', // direct | icon | tooltip | click | none
			'event_action'    => '', // veraltet → event_info ('modal' = click)
			'use_calendar_colors' => '1', // Kal.-Farben (Rückwärtskompatibilität → color_mode)
			'color_mode'      => '', // calendar | theme | custom (leer = ableiten)
			'class'           => '',
		], $atts, 'okcts_events' );

		$want_limit = max( 1, min( 100, (int) $atts['limit'] ) );
		[ $events, $calendar_names, $calendar_rows ] = $this->fetch_events_context( $atts, $want_limit );

		if ( empty( $events ) ) {
			return '';
		}

		$dummy_url = OKCTS_URL . 'assets/images/fallback-event-image.jpg';

		$style          = in_array( (string) $atts['style'], [ 'modern', 'compact', 'minimal' ], true ) ? (string) $atts['style'] : 'modern';
		// Layout wird später bestimmt (nach CSS-Loading).
		$grid_style     = in_array( (string) $atts['grid_style'], [ 'modern', 'compact', 'minimal' ], true ) ? (string) $atts['grid_style'] : 'modern';
		$columns        = max( 1, min( 4, (int) $atts['columns'] ) );
		// Im Grid ist das Bild Standard (außer explizit show_image="0").
		$show_image_eff = '1' === (string) $atts['show_image']
			|| ( in_array( strtolower( (string) $atts['layout'] ), [ 'grid', 'carousel' ], true ) && ! isset( $raw_atts['show_image'] ) );

		// Info-Modus: direct = Infos inline, icon/tooltip/click = Interaktion, none = keine Info.
		$ei = strtolower( trim( (string) $atts['event_info'] ) );
		if ( ! in_array( $ei, [ 'direct', 'icon', 'tooltip', 'click', 'none' ], true ) ) {
			$ei = 'modal' === strtolower( (string) $atts['event_action'] ) ? 'click' : 'direct';
		}
		$atts['event_info'] = $ei;
		if ( 'none' === $ei ) {
			$atts['show_info'] = '0';
		}

		// Dienste laden (falls angezeigt oder für Modal-Details nötig).
		// Im Minimal-Stil werden Dienste grundsätzlich nicht angezeigt.
		$event_action   = in_array( $ei, [ 'click', 'icon' ], true ) ? 'modal' : '';
		$color_mode     = in_array( strtolower( (string) $atts['color_mode'] ), [ 'calendar', 'theme', 'custom' ], true )
			? strtolower( (string) $atts['color_mode'] )
			: ( '1' === (string) $atts['use_calendar_colors'] ? 'calendar' : 'theme' );
		$event_services = [];
		if ( ( '1' === (string) $atts['show_services'] && 'minimal' !== $style ) || 'modal' === $event_action ) {
			$event_ids = array_map( fn( $e ) => (int) $e->id, $events );
			$event_services = ( new EventServicesRepository() )->by_event_ids( $event_ids );
		}

		// Agenda-Items für das Detail-Modal (nur wenn angefordert + Modul an).
		$event_agendas = [];
		if ( 'modal' === $event_action && '1' === (string) $atts['show_agenda']
			&& ! empty( \Oikode\CtSuite\Api\Connection::instance()->settings()['agenda_enabled'] ) ) {
			$event_agendas = ( new AgendasRepository() )->items_for_local_events(
				array_map( fn( $e ) => (int) $e->id, $events )
			);
		}

		// Design-Optionen → CSS-Variablen auf dem Wrapper.
		$css_vars  = [];
		$primary   = sanitize_hex_color( (string) $atts['color_primary'] );
		$text_col  = sanitize_hex_color( (string) $atts['color_text'] );
		$bg_col    = sanitize_hex_color( (string) $atts['color_bg'] );
		$radius_px = (int) $atts['radius'];
		// Individuelle Farben gelten nur im Modus „custom" (Kalenderfarben/Theme ignorieren sie).
		if ( 'custom' === $color_mode && '' !== $primary ) {
			$css_vars['--okcts-date-bg']   = $primary;
			$css_vars['--okcts-accent']    = $primary;
			$css_vars['--okcts-date-fg']   = self::is_light_hex( $primary ) ? '#1f2937' : '#ffffff';
			$css_vars['--okcts-on-accent'] = self::is_light_hex( $primary ) ? '#1f2937' : '#ffffff';
		}
		if ( 'custom' === $color_mode && '' !== $text_col ) {
			$css_vars['--okcts-text'] = $text_col;
		}
		if ( 'custom' === $color_mode && '' !== $bg_col ) {
			$css_vars['--okcts-bg'] = $bg_col;
		}
		if ( $radius_px > 0 ) {
			$css_vars['--okcts-radius'] = min( 40, $radius_px ) . 'px';
		}
		$gap_px = (int) $atts['gap'];
		if ( $gap_px > 0 ) {
			$css_vars['--okcts-gap'] = min( 80, $gap_px ) . 'px';
		}

		$custom_css = trim( (string) ( self::$pending_custom_css ?? $atts['custom_css'] ) );
		self::$pending_custom_css = null;
		$uid        = 'okcts-c-' . substr( md5( $style . '|' . wp_json_encode( $css_vars ) . '|' . $custom_css ), 0, 10 );

		// Layout vor CSS-Loading bestimmen (Karussell-CSS nur bei layout="carousel").
		$layout         = in_array( strtolower( (string) $atts['layout'] ), [ 'grid', 'carousel' ], true )
			? strtolower( (string) $atts['layout'] ) : 'list';
		$is_carousel    = 'carousel' === $layout;
		$carousel_autoplay = max( 0, min( 60, (int) $atts['carousel_autoplay'] ) );
		$grid_style     = in_array( (string) $atts['grid_style'], [ 'modern', 'compact', 'minimal' ], true ) ? (string) $atts['grid_style'] : 'modern';
		$columns        = max( 1, min( 4, (int) $atts['columns'] ) );

		$wrapper = trim( 'okcts-events-wrapper okcts-events-list okcts-style-' . $style . ' ' . $uid . ' ' . sanitize_html_class( (string) $atts['class'] ) );

		wp_enqueue_style(
			'ok-ctsuite-frontend',
			OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',
			[],
			(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css' )
		);

		if ( $is_carousel ) {
			wp_enqueue_style(
				'ok-ctsuite-carousel',
				OKCTS_URL . 'assets/css/ok-ctsuite-carousel.css',
				[ 'ok-ctsuite-frontend' ],
				(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-carousel.css' )
			);
		}

		$style_attr = '';
		if ( ! empty( $css_vars ) ) {
			$pairs = [];
			foreach ( $css_vars as $k => $v ) {
				$pairs[] = $k . ':' . $v;
			}
			$style_attr = ' style="' . esc_attr( implode( ';', $pairs ) ) . '"';
		}

		// Grid-Layout → eigener Renderer (gleiche Daten, anderes Markup).
		if ( 'grid' === $layout ) {
			return self::render_grid_html(
				$events, $atts, $calendar_names, $calendar_rows, $event_services,
				$style_attr, $uid, $custom_css, $event_action, $color_mode,
				$columns, $show_image_eff, $dummy_url, $grid_style, $event_agendas
			);
		}

		$out = '';

		// Karussell → eigener Renderer (Bild-Karten wie im Raster, N pro Ansicht).
		if ( $is_carousel ) {
			return self::render_carousel_html(
				$events, $atts, $calendar_names, $calendar_rows, $event_services,
				$style_attr, $uid, $custom_css, $event_action, $color_mode,
				$columns, $show_image_eff, $dummy_url, $carousel_autoplay, $event_agendas
			);
		}

		$out .= '<div class="' . esc_attr( $wrapper ) . '"' . $style_attr . '>';
		$out .= '<ul class="okcts-events-items">';
		$last_month = '';
		foreach ( $events as $event ) {
			// Monatstrenner (z. B. „November 2026") – im Karussell ausgeblendet.
			if ( '1' === (string) $atts['month_separator'] ) {
				$month_label = Time::month_year( (string) $event->start_datetime );
				if ( '' !== $month_label && $month_label !== $last_month ) {
					$last_month = $month_label;
					$out .= '<li class="okcts-month-separator"><span class="okcts-month-label">' . esc_html( $month_label ) . '</span></li>';
				}
			}
			// Datum in Tag + 3-Buchstaben-Monat für Date-Box.
			[ $ok_dt_day, $ok_dt_month ] = self::event_date_box( $event ); // „Nov"

			// Kalenderfarbe aus ChurchTools (Badge-Punkt + optional Datumsbox).
			$cal_id    = (string) $event->calendar_id;
			$cal_row   = $calendar_rows[ $cal_id ] ?? null;
			$cal_color = $cal_row && ! empty( $cal_row->color ) ? (string) $cal_row->color : '';
			$item_vars = [];
			if ( '' !== $cal_color && 'calendar' === $color_mode ) {
				$item_vars['--okcts-cal-color'] = $cal_color;
				$item_vars['--okcts-date-bg']   = $cal_color;
				$item_vars['--okcts-date-fg']   = self::is_light_hex( $cal_color ) ? '#1f2937' : '#ffffff';
			}
			$item_style = '';
			if ( ! empty( $item_vars ) ) {
				$pairs = [];
				foreach ( $item_vars as $k => $v ) {
					$pairs[] = $k . ':' . $v;
				}
				$item_style = ' style="' . esc_attr( implode( ';', $pairs ) ) . '"';
			}

			// Info-Modus: Tooltip-Text oder Info-Icon.
			$tip_attr = '';
			if ( 'tooltip' === $ei ) {
				$tip_parts = [ (string) $event->title ];
				if ( '1' === (string) $atts['show_time'] ) {
					$tt = self::event_time_text( $event, '1' === (string) $atts['time_range'] );
					if ( '' !== $tt ) {
						$tip_parts[] = $tt;
					}
				}
				if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
					$tip_parts[] = (string) $event->location_name;
				}
				if ( '1' === (string) $atts['show_calendar'] && ! empty( $calendar_names[ $cal_id ] ) ) {
					$tip_parts[] = $calendar_names[ $cal_id ];
				}
				$tip_attr = ' data-okcts-tooltip="' . esc_attr( implode( ' • ', $tip_parts ) ) . '"';
			}
			$info_icon = 'icon' === $ei ? self::info_icon_html() : '';

			$out .= '<li class="okcts-event-item' . ( 'modal' === $event_action ? ' okcts-event-clickable' : '' ) . '"'
				. ( 'modal' === $event_action ? ' data-okcts-trigger role="button" tabindex="0"' : '' )
				. $tip_attr . $item_style . '>';

			// Optionales Bild (Event → Kalender, ohne Dummy).
			if ( '1' === (string) $atts['show_image'] ) {
				$img_url = ImageHelper::get_image_url( $event, $calendar_rows[ (string) $event->calendar_id ] ?? null, 'medium' );
				if ( '' !== $img_url && $img_url !== $dummy_url ) {
					$out .= '<div class="okcts-event-image">';
					$out .= '<img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( (string) $event->title ) . '" loading="lazy">';
					$out .= '</div>';
				}
			}

			$out .= '<div class="okcts-event-date">';
			$out .= '<span class="okcts-date-day">' . esc_html( $ok_dt_day ) . '</span>';
			$out .= '<span class="okcts-date-month">' . esc_html( $ok_dt_month ) . '</span>';
			$out .= '</div>';
			$out .= '<div class="okcts-event-content">';
			$out .= '<h3 class="okcts-event-title">' . esc_html( (string) $event->title ) . $info_icon . '</h3>';
			if ( '1' === (string) $atts['show_info'] && 'minimal' !== $style ) {
				$info_parts = self::event_info_parts( $event, (string) ( $atts['info_source'] ?? 'both' ) );
				if ( $info_parts ) {
					$info_chars = (int) $atts['info_chars'];
					$plain_text = wp_strip_all_tags( implode( "\n\n", $info_parts ) );
					$out .= '<p class="okcts-event-description">' . esc_html( $info_chars > 0
						? mb_strimwidth( $plain_text, 0, $info_chars, '…' )
						: wp_trim_words( $plain_text, 20 ) ) . '</p>';
				}
			}
			$out .= '<div class="okcts-event-meta">';
			if ( '1' === (string) $atts['show_time'] ) {
				$out .= '<span class="okcts-event-meta-item">';
				$out .= '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 16 14"/></svg>';
				$out .= '<span class="okcts-event-time">' . esc_html( self::event_time_text( $event, '1' === (string) $atts['time_range'] ) ) . '</span>';
				$out .= '</span>';
			}
			if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
				$out .= '<span class="okcts-event-meta-item">';
				$out .= '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-17 13H3v5h18v-5z"/><path d="M7 18h10"/></svg>';
				$out .= '<span class="okcts-event-location">' . esc_html( (string) $event->location_name ) . '</span>';
				$out .= '</span>';
			}
			if ( '1' === (string) $atts['show_calendar'] && ! empty( $calendar_names[ (string) $event->calendar_id ] ) ) {
				$out .= '<span class="okcts-event-calendar">' . esc_html( $calendar_names[ (string) $event->calendar_id ] ) . '</span>';
			}
			$out .= '</div>';

			$out .= '</div>'; // .okcts-event-content

			// Dienste rechts anzeigen (falls aktiviert, Stil erlaubt und vorhanden).
			// Gruppiert nach Dienst: „Name: Person1, Person2".
			if ( '1' === (string) $atts['show_services'] && 'minimal' !== $style ) {
				$out .= self::render_services_html( $event_services[ (int) $event->id ] ?? [] );
			}

			// Versteckter Detail-Block für das Klick-Modal.
			if ( 'modal' === $event_action ) {
				$out .= self::render_event_detail( $event, $calendar_names, $calendar_rows, $event_services[ (int) $event->id ] ?? [], $dummy_url, (string) ( $atts['info_source'] ?? 'both' ), '1' === (string) ( $atts['show_map'] ?? '1' ), $event_agendas[ (int) $event->id ] ?? [] );
			}

			$out .= '</li>';
		}
		$out .= '</ul>';

		// Modal-Container (einmal pro Shortcode-Aufruf).
		if ( 'modal' === $event_action ) {
			$out .= '<div class="okcts-modal" hidden>';
			$out .= '<div class="okcts-modal-backdrop"></div>';
			$out .= '<div class="okcts-modal-dialog" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Event details', 'oikode-ct-suite' ) . '">';
			$out .= '<button type="button" class="okcts-modal-close" aria-label="' . esc_attr__( 'Close', 'oikode-ct-suite' ) . '">'
				. '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>'
				. '</button>';
			$out .= '<div class="okcts-modal-content"></div>';
			$out .= '</div></div>';

			wp_enqueue_script(
				'ok-ctsuite-events',
				OKCTS_URL . 'assets/js/ok-ctsuite-events.js',
				[],
				(string) filemtime( OKCTS_DIR . 'assets/js/ok-ctsuite-events.js' ),
				true
			);
		} elseif ( 'tooltip' === $ei ) {
			// Tooltip-Modus: gleiches Skript (Tooltip-Delegation) nötig.
			wp_enqueue_script(
				'ok-ctsuite-events',
				OKCTS_URL . 'assets/js/ok-ctsuite-events.js',
				[],
				(string) filemtime( OKCTS_DIR . 'assets/js/ok-ctsuite-events.js' ),
				true
			);
		}
		$out .= '</div>'; // .okcts-events-wrapper

		// Eigenes CSS, automatisch auf diesen Block-Beleg (.okcts-c-…) begrenzt.
		if ( '' !== $custom_css ) {
			$safe_css = str_replace( [ '</style', '<style' ], '', $custom_css );
			$out     .= '<style id="okcts-custom-' . esc_attr( $uid ) . '">' . self::scope_css( $safe_css, '.' . $uid ) . '</style>';
		}

		return $out;
	}

	/**
	 * Karussell-Renderer: Bild-Karten (grid_card_html) als Slides,
	 * $per_view Karten pro Ansicht, Pfeile + Punkte, optional Autoplay.
	 */
	private static function render_carousel_html(
		array $events,
		array $atts,
		array $calendar_names,
		array $calendar_rows,
		array $event_services,
		string $style_attr,
		string $uid,
		string $custom_css,
		string $event_action,
		string $color_mode,
		int $per_view,
		bool $show_image,
		string $dummy_url,
		int $autoplay,
		array $event_agendas = []
	): string {
		// Varianten: full = 1 Slide pro Ansicht, peek = nächste Slide blinzelt rein,
		// minimal = kompakte Karten ohne Bild.
		$variant = in_array( (string) ( $atts['carousel_variant'] ?? '' ), [ 'cards', 'full', 'peek', 'minimal' ], true )
			? (string) $atts['carousel_variant'] : 'cards';
		if ( 'full' === $variant ) {
			$per_view = 1;
		}
		if ( 'minimal' === $variant ) {
			$show_image = false;
		}
		$pv_css  = 'peek' === $variant ? '1.3' : (string) max( 1, $per_view );
		$wrapper = trim( 'okcts-events-wrapper okcts-carousel okcts-carousel-' . $variant . ' okcts-grid-style-' . ( (string) $atts['grid_style'] ?: 'modern' ) . ' ' . $uid . ' ' . sanitize_html_class( (string) $atts['class'] ) );
		$vars    = '--okcts-per-view:' . $pv_css;
		$style   = '' !== $style_attr ? substr( $style_attr, 0, -1 ) . ';' . $vars . '"' : ' style="' . $vars . '"';
		$data    = $autoplay > 0 ? ' data-okcts-autoplay="' . $autoplay . '"' : '';

		$out  = '<div class="' . esc_attr( $wrapper ) . '"' . $style . $data . ' role="region" aria-roledescription="carousel" tabindex="0">';
		$out .= '<div class="okcts-carousel-viewport"><div class="okcts-carousel-track">';
		foreach ( $events as $event ) {
			$out .= '<div class="okcts-carousel-slide" role="group" aria-roledescription="slide">'
				. self::grid_card_html( $event, $atts, $calendar_names, $calendar_rows, $event_services, $event_action, $color_mode, $show_image, $dummy_url, $event_agendas[ (int) $event->id ] ?? [] )
				. '</div>';
		}
		$out .= '</div></div>';
		$arrow = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="%s"/></svg>';
		$out .= '<button type="button" class="okcts-carousel-btn okcts-carousel-prev" aria-label="' . esc_attr__( 'Previous event', 'oikode-ct-suite' ) . '">' . sprintf( $arrow, '15 18 9 12 15 6' ) . '</button>';
		$out .= '<button type="button" class="okcts-carousel-btn okcts-carousel-next" aria-label="' . esc_attr__( 'Next event', 'oikode-ct-suite' ) . '">' . sprintf( $arrow, '9 18 15 12 9 6' ) . '</button>';
		$out .= '<div class="okcts-carousel-dots" hidden></div>';
		$out .= '</div>';

		if ( 'modal' === $event_action ) {
			$out .= '<div class="okcts-modal" hidden><div class="okcts-modal-backdrop"></div>'
				. '<div class="okcts-modal-dialog" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Event details', 'oikode-ct-suite' ) . '">'
				. '<button type="button" class="okcts-modal-close" aria-label="' . esc_attr__( 'Close', 'oikode-ct-suite' ) . '"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>'
				. '<div class="okcts-modal-content"></div></div></div>';
		}
		foreach ( [ 'ok-ctsuite-events', 'ok-ctsuite-carousel' ] as $h ) {
			wp_enqueue_script( $h, OKCTS_URL . 'assets/js/' . $h . '.js', [], (string) filemtime( OKCTS_DIR . 'assets/js/' . $h . '.js' ), true );
		}

		if ( '' !== $custom_css ) {
			$safe_css = str_replace( [ '</style', '<style' ], '', $custom_css );
			$out     .= '<style id="okcts-custom-' . esc_attr( $uid ) . '">' . self::scope_css( $safe_css, '.' . $uid ) . '</style>';
		}
		return $out;
	}

	/**
	 * Grid-Renderer: Karten mit Bild oben, Datum-Badge, Titel, Meta.
	 * Nutzt dieselben Daten/Optionen wie die Liste (Filter, Modal, Farben).
	 */
	private static function render_grid_html(
		array $events,
		array $atts,
		array $calendar_names,
		array $calendar_rows,
		array $event_services,
		string $style_attr,
		string $uid,
		string $custom_css,
		string $event_action,
		string $color_mode,
		int $columns,
		bool $show_image,
		string $dummy_url,
		string $grid_style,
		array $event_agendas = []
	): string {
		$wrapper = trim( 'okcts-events-wrapper okcts-grid okcts-grid-cols-' . $columns . ' okcts-grid-style-' . $grid_style . ' ' . $uid . ' ' . sanitize_html_class( (string) $atts['class'] ) );

		// Spaltenzahl als CSS-Variable (responsive Breakpoints im Stylesheet).
		$grid_style = '' !== $style_attr
			? substr( $style_attr, 0, -1 ) . ';--okcts-cols:' . $columns . '"'
			: ' style="--okcts-cols:' . $columns . '"';

		$out  = '<div class="' . esc_attr( $wrapper ) . '"' . $grid_style . '>';
		$out .= '<div class="okcts-grid-items">';
		$last_month = '';

		foreach ( $events as $event ) {
			// Monatstrenner (überspannt alle Spalten).
			if ( '1' === (string) $atts['month_separator'] ) {
				$month_label = Time::month_year( (string) $event->start_datetime );
				if ( '' !== $month_label && $month_label !== $last_month ) {
					$last_month = $month_label;
					$out .= '<div class="okcts-grid-separator"><span class="okcts-grid-separator-label">' . esc_html( $month_label ) . '</span></div>';
				}
			}

			$out .= self::grid_card_html( $event, $atts, $calendar_names, $calendar_rows, $event_services, $event_action, $color_mode, $show_image, $dummy_url, $event_agendas[ (int) $event->id ] ?? [] );
		}

		$out .= '</div></div>';

		// Modal-Container + JS (wie Liste).
		if ( 'modal' === $event_action ) {
			$out .= '<div class="okcts-modal" hidden>';
			$out .= '<div class="okcts-modal-backdrop"></div>';
			$out .= '<div class="okcts-modal-dialog" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Event details', 'oikode-ct-suite' ) . '">';
			$out .= '<button type="button" class="okcts-modal-close" aria-label="' . esc_attr__( 'Close', 'oikode-ct-suite' ) . '">'
				. '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>'
				. '</button>';
			$out .= '<div class="okcts-modal-content"></div>';
			$out .= '</div></div>';

			wp_enqueue_script(
				'ok-ctsuite-events',
				OKCTS_URL . 'assets/js/ok-ctsuite-events.js',
				[],
				(string) filemtime( OKCTS_DIR . 'assets/js/ok-ctsuite-events.js' ),
				true
			);
		} elseif ( 'tooltip' === (string) ( $atts['event_info'] ?? 'direct' ) ) {
			wp_enqueue_script(
				'ok-ctsuite-events',
				OKCTS_URL . 'assets/js/ok-ctsuite-events.js',
				[],
				(string) filemtime( OKCTS_DIR . 'assets/js/ok-ctsuite-events.js' ),
				true
			);
		}

		// Eigenes CSS, automatisch auf diesen Block-Beleg begrenzt.
		if ( '' !== $custom_css ) {
			$safe_css = str_replace( [ '</style', '<style' ], '', $custom_css );
			$out     .= '<style id="okcts-custom-' . esc_attr( $uid ) . '">' . self::scope_css( $safe_css, '.' . $uid ) . '</style>';
		}

		return $out;
	}

	/**
	 * Einzelne Grid-Karte (wird von okcts_grid genutzt).
	 */
	private static function grid_card_html(
		object $event,
		array $atts,
		array $calendar_names,
		array $calendar_rows,
		array $event_services,
		string $event_action,
		string $color_mode,
		bool $show_image,
		string $dummy_url,
		array $agenda_items = []
	): string {
		$cal_id    = (string) $event->calendar_id;
		$cal_row   = $calendar_rows[ $cal_id ] ?? null;
		$cal_color = $cal_row && ! empty( $cal_row->color ) ? (string) $cal_row->color : '';
		$item_vars = [];
		if ( '' !== $cal_color && 'calendar' === $color_mode ) {
			$item_vars['--okcts-cal-color'] = $cal_color;
			$item_vars['--okcts-date-bg']   = $cal_color;
			$item_vars['--okcts-date-fg']   = self::is_light_hex( $cal_color ) ? '#1f2937' : '#ffffff';
		}
		$item_style = '';
		if ( ! empty( $item_vars ) ) {
			$pairs = [];
			foreach ( $item_vars as $k => $v ) {
				$pairs[] = $k . ':' . $v;
			}
			$item_style = ' style="' . esc_attr( implode( ';', $pairs ) ) . '"';
		}

		// Info-Modus: Tooltip-Text oder Info-Icon.
		$ei_grid  = (string) ( $atts['event_info'] ?? 'direct' );
		$tip_attr = '';
		if ( 'tooltip' === $ei_grid ) {
			$tip_parts = [ (string) $event->title ];
			if ( '1' === (string) $atts['show_time'] ) {
				$tt = self::event_time_text( $event, '1' === (string) $atts['time_range'] );
				if ( '' !== $tt ) {
					$tip_parts[] = $tt;
				}
			}
			if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
				$tip_parts[] = (string) $event->location_name;
			}
			if ( '1' === (string) $atts['show_calendar'] && ! empty( $calendar_names[ $cal_id ] ) ) {
				$tip_parts[] = $calendar_names[ $cal_id ];
			}
			$tip_attr = ' data-okcts-tooltip="' . esc_attr( implode( ' • ', $tip_parts ) ) . '"';
		}
		$info_icon = 'icon' === $ei_grid ? self::info_icon_html() : '';

		$out = '<article class="okcts-grid-item' . ( 'modal' === $event_action ? ' okcts-grid-clickable' : '' ) . '"'
			. ( 'modal' === $event_action ? ' data-okcts-trigger role="button" tabindex="0"' : '' )
			. $tip_attr . $item_style . '>';

		// Mediathek: Bild oder farbiger Platzhalter mit Datum.
		$img_url = '';
		if ( $show_image ) {
			$img_url = ImageHelper::get_image_url( $event, $calendar_rows[ $cal_id ] ?? null, 'medium_large' );
			if ( $img_url === $dummy_url ) {
				$img_url = '';
			}
		}
		[ $ok_dt_day, $ok_dt_month ] = self::event_date_box( $event );

		if ( '' !== $img_url ) {
			$out .= '<div class="okcts-grid-media">';
			$out .= '<img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( (string) $event->title ) . '" loading="lazy">';
			$out .= '<span class="okcts-grid-badge"><b>' . esc_html( $ok_dt_day ) . '</b> ' . esc_html( $ok_dt_month ) . '</span>';
			$out .= '</div>';
		} else {
			$out .= '<div class="okcts-grid-media okcts-grid-media-empty">';
			$out .= '<span class="okcts-grid-date-big"><b>' . esc_html( $ok_dt_day ) . '</b><i>' . esc_html( $ok_dt_month ) . '</i></span>';
			$out .= '</div>';
		}

		// Körper: Titel, Meta, Beschreibung, Dienste.
		$out .= '<div class="okcts-grid-body">';
		$out .= '<h3 class="okcts-grid-title">' . esc_html( (string) $event->title ) . $info_icon . '</h3>';

		$out .= '<div class="okcts-grid-meta">';
		if ( '1' === (string) $atts['show_time'] ) {
			$time_txt = self::event_time_text( $event, '1' === (string) $atts['time_range'] );
			if ( '' !== $time_txt ) {
				$out .= '<span class="okcts-grid-meta-item">' . esc_html( $time_txt ) . '</span>';
			}
		}
		if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
			$out .= '<span class="okcts-grid-meta-item">' . esc_html( (string) $event->location_name ) . '</span>';
		}
		if ( '1' === (string) $atts['show_calendar'] && ! empty( $calendar_names[ $cal_id ] ) ) {
			$out .= '<span class="okcts-event-calendar">' . esc_html( $calendar_names[ $cal_id ] ) . '</span>';
		}
		$out .= '</div>';

		if ( '1' === (string) ( $atts['show_tags'] ?? '0' ) ) {
			$event_tags = EventsRepository::normalize_tags( (string) ( $event->tags ?? '' ) );
			if ( $event_tags ) {
				$out .= '<div class="okcts-grid-tags">';
				foreach ( $event_tags as $ok_tag ) {
					$out .= '<span class="okcts-tag">' . esc_html( $ok_tag ) . '</span>';
				}
				$out .= '</div>';
			}
		}

		if ( '1' === (string) $atts['show_info'] ) {
			$info_parts = self::event_info_parts( $event, (string) ( $atts['info_source'] ?? 'both' ) );
			if ( $info_parts ) {
				$info_chars = (int) $atts['info_chars'];
				$plain_text = wp_strip_all_tags( implode( "\n\n", $info_parts ) );
				$out .= '<p class="okcts-grid-desc">' . esc_html( $info_chars > 0
					? mb_strimwidth( $plain_text, 0, $info_chars, '…' )
					: wp_trim_words( $plain_text, 20 ) ) . '</p>';
			}
		}

		if ( '1' === (string) $atts['show_services'] && 'minimal' !== (string) $atts['style'] ) {
			$services_html = self::render_services_html( $event_services[ (int) $event->id ] ?? [] );
			if ( '' !== $services_html ) {
				$out .= '<div class="okcts-grid-services">' . $services_html . '</div>';
			}
		}

		$out .= '</div>'; // .okcts-grid-body

		if ( 'modal' === $event_action ) {
			$out .= self::render_event_detail( $event, $calendar_names, $calendar_rows, $event_services[ (int) $event->id ] ?? [], $dummy_url, (string) ( $atts['info_source'] ?? 'both' ), '1' === (string) ( $atts['show_map'] ?? '1' ), $agenda_items );
		}

		return $out . '</article>';
	}

	/** ODER-Tag-Filter: Event passt, wenn mindestens ein Filter-Tag trifft. */
	private static function filter_events_by_tags( array $events, array $tag_filter ): array {
		return array_values( array_filter( $events, function ( $e ) use ( $tag_filter ) {
			$event_tags = array_map( 'mb_strtolower', EventsRepository::normalize_tags( (string) ( $e->tags ?? '' ) ) );
			foreach ( $tag_filter as $t ) {
				if ( in_array( mb_strtolower( $t ), $event_tags, true ) ) {
					return true;
				}
			}
			return false;
		} ) );
	}

	/** Helle Hex-Farbe? (für Kontrast-Text auf Farbflächen). */
	private static function is_light_hex( string $hex ): bool {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return false;
		}
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );
		return ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) > 150;
	}

	/**
	 * [okcts_countdown id="0" style="hero" show_image="1"]
	 * Einzelner Termin mit Countdown-Timer (Tage, Stunden, Minuten, Sekunden).
	 * Nutzt dieselbe Fetch-Logik wie okcts_event, rendert aber das data-target für den JS-Timer.
	 */
	public function countdown( array $atts = [], ?string $content = null, string $tag = '' ): string {
		$atts = shortcode_atts( [
			'id'            => 0,
			'calendar'      => '',
			'tags'          => '',
			'sort'          => 'asc',
			'archive'       => '0',
			'date_mode'     => 'now',
			'show_location' => '1',
			'show_time'     => '1',
			'show_calendar' => '1',
			'show_services' => '0',
			'show_image'    => '1',
			'time_range'    => '0',
			'show_info'     => '1',
			'info_source'   => 'both',
			'info_chars'    => '0',
			'color_primary' => '',
			'color_text'    => '',
			'color_bg'      => '',
			'radius'        => '',
			'gap'           => '',
			'custom_css'    => '',
			'use_calendar_colors' => '1',
			'color_mode'    => '',
			'style'         => 'hero', // hero | card | minimal | ring | banner | split
			'class'         => '',
		], $atts, 'okcts_countdown' );

		[ $events, $calendar_names, $calendar_rows ] = $this->fetch_events_context( $atts, 1 );
		if ( empty( $events ) ) {
			return '';
		}
		$event = $events[0];

		$style = in_array( (string) $atts['style'], [ 'hero', 'card', 'minimal', 'ring', 'banner', 'split' ], true ) ? (string) $atts['style'] : 'hero';
		$cal_id = (string) $event->calendar_id;
		$cal_row = $calendar_rows[ $cal_id ] ?? null;
		$cal_color = $cal_row && ! empty( $cal_row->color ) ? (string) $cal_row->color : '';

		// CSS-Variablen
		$css_vars = [];
		$color_mode = in_array( strtolower( (string) $atts['color_mode'] ), [ 'calendar', 'theme', 'custom' ], true )
			? strtolower( (string) $atts['color_mode'] )
			: ( '1' === (string) $atts['use_calendar_colors'] ? 'calendar' : 'theme' );
		if ( 'custom' === $color_mode ) {
			if ( '' !== sanitize_hex_color( (string) $atts['color_primary'] ) ) {
				$css_vars['--okcts-accent'] = sanitize_hex_color( (string) $atts['color_primary'] );
				$css_vars['--okcts-on-accent'] = self::is_light_hex( $css_vars['--okcts-accent'] ) ? '#1f2937' : '#ffffff';
			}
			if ( '' !== sanitize_hex_color( (string) $atts['color_text'] ) ) {
				$css_vars['--okcts-text'] = sanitize_hex_color( (string) $atts['color_text'] );
			}
			if ( '' !== sanitize_hex_color( (string) $atts['color_bg'] ) ) {
				$css_vars['--okcts-bg'] = sanitize_hex_color( (string) $atts['color_bg'] );
			}
		}
		if ( '' !== $cal_color && 'calendar' === $color_mode ) {
			$css_vars['--okcts-accent'] = $cal_color;
			$css_vars['--okcts-on-accent'] = self::is_light_hex( $cal_color ) ? '#1f2937' : '#ffffff';
		}
		$radius_px = (int) $atts['radius'];
		if ( $radius_px > 0 ) {
			$css_vars['--okcts-radius'] = min( 40, $radius_px ) . 'px';
		}
		$gap_px = (int) $atts['gap'];
		if ( $gap_px > 0 ) {
			$css_vars['--okcts-gap'] = min( 80, $gap_px ) . 'px';
		}

		$custom_css = trim( (string) ( self::$pending_custom_css ?? $atts['custom_css'] ) );
		self::$pending_custom_css = null;
		$uid = 'okcts-c-' . substr( md5( $style . '|' . wp_json_encode( $css_vars ) . '|' . $custom_css ), 0, 10 );

		$wrapper = trim( 'okcts-countdown-wrapper okcts-style-' . $style . ' ' . $uid . ' ' . sanitize_html_class( (string) $atts['class'] ) );

		wp_enqueue_style(
			'ok-ctsuite-frontend',
			OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',
			[],
			(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css' )
		);

		$style_attr = '';
		if ( ! empty( $css_vars ) ) {
			$pairs = [];
			foreach ( $css_vars as $k => $v ) {
				$pairs[] = $k . ':' . $v;
			}
			$style_attr = ' style="' . esc_attr( implode( ';', $pairs ) ) . '"';
		}

		// data-target für den Countdown-Timer (ISO-String der Startzeit).
		$target_iso = gmdate( 'c', strtotime( (string) $event->start_datetime ) );

		$img_url = '1' === (string) $atts['show_image']
			? ImageHelper::get_image_url( $event, $cal_row, 'large' )
			: '';
		$dummy_url = OKCTS_URL . 'assets/images/fallback-event-image.jpg';

		[ $ok_dt_day, $ok_dt_month ] = self::event_date_box( $event );

		$out = '<div class="' . esc_attr( $wrapper ) . '"' . $style_attr . ' data-okcts-target="' . esc_attr( $target_iso ) . '">';

		if ( 'hero' === $style ) {
			// Hero: Bild oder Akzent-Fläche; helle Glas-Karten, Timer links.
			$has_image = ( $img_url && $img_url !== $dummy_url );
			$bg_style  = $has_image
				? 'background-image:url(' . esc_url( $img_url ) . ');'
				: '';
			$out .= '<div class="okcts-countdown-hero' . ( $has_image ? ' okcts-has-image' : '' ) . '" style="' . esc_attr( $bg_style ) . '">';
			$out .= '<div class="okcts-countdown-hero-inner">';
			$out .= $this->countdown_timer_html( [ __( 'Days', 'oikode-ct-suite' ), __( 'Hrs', 'oikode-ct-suite' ), __( 'Min', 'oikode-ct-suite' ), __( 'Sec', 'oikode-ct-suite' ) ] );
			$out .= '<div class="okcts-countdown-content">';
			$out .= '<h3 class="okcts-countdown-title">' . esc_html( (string) $event->title ) . '</h3>';
			if ( '1' === (string) $atts['show_time'] ) {
				$time_txt = self::event_time_text( $event, '1' === (string) $atts['time_range'] );
				$out .= '<p class="okcts-countdown-time">' . esc_html( $time_txt ) . '</p>';
			}
			if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
				$out .= '<p class="okcts-countdown-location">' . esc_html( (string) $event->location_name ) . '</p>';
			}
			$out .= '</div></div></div>';
		} elseif ( 'ring' === $style ) {
			// Ring: zentrierte Kreise, Bild optional darüber – klassischer Countdown-Look.
			$out .= '<div class="okcts-countdown-ring">';
			if ( $img_url && $img_url !== $dummy_url ) {
				$out .= '<div class="okcts-countdown-ring-img"><img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( (string) $event->title ) . '" loading="lazy"></div>';
			}
			$out .= $this->countdown_timer_html( [ __( 'Days', 'oikode-ct-suite' ), __( 'Hrs', 'oikode-ct-suite' ), __( 'Min', 'oikode-ct-suite' ), __( 'Sec', 'oikode-ct-suite' ) ] );
			$out .= '<div class="okcts-countdown-ring-info">';
			$out .= '<h3 class="okcts-countdown-title">' . esc_html( (string) $event->title ) . '</h3>';
			if ( '1' === (string) $atts['show_time'] ) {
				$time_txt = self::event_time_text( $event, '1' === (string) $atts['time_range'] );
				$out .= '<p class="okcts-countdown-time">' . esc_html( $time_txt ) . '</p>';
			}
			if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
				$out .= '<p class="okcts-countdown-location">' . esc_html( (string) $event->location_name ) . '</p>';
			}
			$out .= '</div></div>';
		} elseif ( 'banner' === $style ) {
			// Banner: schmale Leiste – Datum links, Titel/Zeit Mitte, Timer rechts.
			$out .= '<div class="okcts-countdown-banner">';
			$out .= '<div class="okcts-countdown-banner-date"><span class="okcts-cd-day">' . esc_html( $ok_dt_day ) . '</span><span class="okcts-cd-month">' . esc_html( $ok_dt_month ) . '</span></div>';
			$out .= '<div class="okcts-countdown-banner-info">';
			$out .= '<span class="okcts-countdown-title">' . esc_html( (string) $event->title ) . '</span>';
			$meta_bits = [];
			if ( '1' === (string) $atts['show_time'] ) {
				$meta_bits[] = self::event_time_text( $event, '1' === (string) $atts['time_range'] );
			}
			if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
				$meta_bits[] = (string) $event->location_name;
			}
			if ( ! empty( $meta_bits ) ) {
				$out .= '<span class="okcts-countdown-time">' . esc_html( implode( ' · ', $meta_bits ) ) . '</span>';
			}
			$out .= '</div>';
			$out .= $this->countdown_timer_html( [ __( 'D', 'oikode-ct-suite' ), __( 'H', 'oikode-ct-suite' ), __( 'M', 'oikode-ct-suite' ), __( 'S', 'oikode-ct-suite' ) ] );
			$out .= '</div>';
		} elseif ( 'split' === $style ) {
			// Split: Bild links, Timer + Infos rechts (oder Akzent-Panel ohne Bild).
			$has_image = ( $img_url && $img_url !== $dummy_url );
			$out .= '<div class="okcts-countdown-split">';
			if ( $has_image ) {
				$out .= '<div class="okcts-countdown-image"><img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( (string) $event->title ) . '" loading="lazy"></div>';
			} else {
				$out .= '<div class="okcts-countdown-image okcts-countdown-image-empty"><span class="okcts-cd-day">' . esc_html( $ok_dt_day ) . '</span><span class="okcts-cd-month">' . esc_html( $ok_dt_month ) . '</span></div>';
			}
			$out .= '<div class="okcts-countdown-split-body">';
			$out .= '<h3 class="okcts-countdown-title">' . esc_html( (string) $event->title ) . '</h3>';
			if ( '1' === (string) $atts['show_time'] ) {
				$time_txt = self::event_time_text( $event, '1' === (string) $atts['time_range'] );
				$out .= '<p class="okcts-countdown-time">' . esc_html( $time_txt ) . '</p>';
			}
			if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
				$out .= '<p class="okcts-countdown-location">' . esc_html( (string) $event->location_name ) . '</p>';
			}
			$out .= $this->countdown_timer_html( [ __( 'Days', 'oikode-ct-suite' ), __( 'Hrs', 'oikode-ct-suite' ), __( 'Min', 'oikode-ct-suite' ), __( 'Sec', 'oikode-ct-suite' ) ] );
			$out .= '</div></div>';
		} else {
			// Card / Minimal: kompakte Darstellung mit Timer links/oben.
			$out .= '<div class="okcts-countdown-card">';
			if ( 'minimal' !== $style && $img_url && $img_url !== $dummy_url ) {
				$out .= '<div class="okcts-countdown-image"><img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( (string) $event->title ) . '" loading="lazy"></div>';
			}
			$out .= '<div class="okcts-countdown-main">';
			$out .= $this->countdown_timer_html( [ __( 'D', 'oikode-ct-suite' ), __( 'H', 'oikode-ct-suite' ), __( 'M', 'oikode-ct-suite' ), __( 'S', 'oikode-ct-suite' ) ] );
			$out .= '<h3 class="okcts-countdown-title">' . esc_html( (string) $event->title ) . '</h3>';
			if ( '1' === (string) $atts['show_time'] ) {
				$time_txt = self::event_time_text( $event, '1' === (string) $atts['time_range'] );
				$out .= '<p class="okcts-countdown-time">' . esc_html( $time_txt ) . '</p>';
			}
			if ( '1' === (string) $atts['show_calendar'] && ! empty( $calendar_names[ $cal_id ] ) ) {
				$out .= '<p class="okcts-countdown-calendar">' . esc_html( $calendar_names[ $cal_id ] ) . '</p>';
			}
			$out .= '</div></div>';
		}

		$out .= '</div>';

		// Countdown-JS laden.
		wp_enqueue_script(
			'ok-ctsuite-countdown',
			OKCTS_URL . 'assets/js/ok-ctsuite-countdown.js',
			[],
			(string) filemtime( OKCTS_DIR . 'assets/js/ok-ctsuite-countdown.js' ),
			true
		);

		// Eigenes CSS.
		if ( '' !== $custom_css ) {
			$safe_css = str_replace( [ '</style', '<style' ], '', $custom_css );
			$out .= '<style id="okcts-custom-' . esc_attr( $uid ) . '">' . self::scope_css( $safe_css, '.' . $uid ) . '</style>';
		}

		return $out;
	}

	/** Timer-Markup: 4 Blöcke (Tage/Std/Min/Sek) mit übersetzbaren Labels. */
	private function countdown_timer_html( array $labels ): string {
		$units = [ 'days', 'hours', 'minutes', 'seconds' ];
		$out   = '<div class="okcts-countdown-timer">';
		foreach ( $units as $i => $unit ) {
			$label = isset( $labels[ $i ] ) ? (string) $labels[ $i ] : '';
			$init  = 'days' === $unit ? '0' : '00';
			$out  .= '<div class="okcts-timer-block"><span class="okcts-timer-value okcts-timer-' . esc_attr( $unit ) . '">' . esc_html( $init ) . '</span><span class="okcts-timer-label">' . esc_html( $label ) . '</span></div>';
		}
		$out .= '</div>';
		return $out;
	}

	/**
	 * [okcts_calendar calendar="1,2" show_location="1" show_time="1"]
	 * Monatskalender mit Termin-Badges.
	 */
	public function calendar( array $atts = [], ?string $content = null, string $tag = '' ): string {
		$atts = shortcode_atts( [
			'calendar'      => '',
			'show_location' => '1',
			'show_map'      => '1',
			'show_time'     => '1',
			'view'          => 'month', // month | week | day
			'date'          => '', // Anker-Datum Y-m-d (Default: heute)
			'event_action'  => 'modal', // veraltet → event_info
			'info_icon'     => '1', // veraltet → event_info
			'event_info'    => '', // tooltip | click | icon | none – eine Info-Art pro Termin
			'tags'           => '', // kommagetrennt, ODER-Filter (wie okcts_events)
			'show_filter'    => '0', // '1' = Besucher-Filterleiste (Kategorie-Chips pro Kalender)
			'show_calendar'  => '1', // Kalendername in Tagesansicht/Tooltip
			'time_range'     => '0', // '1' = Endzeit in Badge/Tooltip („von – bis")
			'show_services'  => '1', // Dienste im Detail-Modal
			'show_agenda'    => '0', // Agenda-Punkte im Detail-Modal
			'color_mode'    => '',
			'use_calendar_colors' => '1',
			'color_primary' => '',
			'color_text'    => '',
			'color_bg'      => '',
			'radius'        => '',
			'gap'           => '',
			'custom_css'    => '',
			'class'         => '',
		], $atts, 'okcts_calendar' );

		$view   = in_array( strtolower( (string) $atts['view'] ), [ 'month', 'week', 'day' ], true )
			? strtolower( (string) $atts['view'] ) : 'month';
		$anchor = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $atts['date'] )
			? (string) $atts['date'] : wp_date( 'Y-m-d' );
		// Info-Modus: genau eine Info-Art pro Termin (tooltip | click | icon).
		$ei = strtolower( trim( (string) $atts['event_info'] ) );
		if ( ! in_array( $ei, [ 'direct', 'tooltip', 'click', 'icon', 'none' ], true ) ) {
			// Rückwärtskompatibel über event_action/info_icon.
			if ( 'modal' !== strtolower( (string) $atts['event_action'] ) ) {
				$ei = 'tooltip';
			} elseif ( '1' !== (string) $atts['info_icon'] ) {
				$ei = 'click';
			} else {
				$ei = 'icon';
			}
		}
		$atts['event_info'] = $ei;
		$event_action = in_array( $ei, [ 'click', 'icon' ], true ) ? 'modal' : '';

		// Zeitraum je nach View bestimmen (lokale Tagesgrenzen → UTC,
		// da start_datetime in der DB als UTC gespeichert ist).
		if ( 'week' === $view ) {
			$week_start = gmdate( 'Y-m-d', strtotime( 'monday this week', strtotime( $anchor ) ) );
			[ $from, $to ] = self::day_window_utc( $week_start, gmdate( 'Y-m-d', strtotime( $week_start . ' +6 days' ) ) );
		} elseif ( 'day' === $view ) {
			[ $from, $to ] = self::day_window_utc( $anchor, $anchor );
		} else {
			$month_start = substr( $anchor, 0, 7 ) . '-01';
			[ $from, $to ] = self::day_window_utc( $month_start, gmdate( 'Y-m-t', strtotime( $month_start ) ) );
		}

		$events = $this->fetch_range_events( $from, $to, $atts, 'start_asc', 1000, true );
		[ $calendar_names, $calendar_rows ] = $this->calendar_maps();

		$color_mode = in_array( strtolower( (string) $atts['color_mode'] ), [ 'calendar', 'theme', 'custom' ], true )
			? strtolower( (string) $atts['color_mode'] )
			: ( '1' === (string) $atts['use_calendar_colors'] ? 'calendar' : 'theme' );

		// Dienste für Modal-Details laden.
		$event_services = [];
		$dummy_url      = OKCTS_URL . 'assets/images/fallback-event-image.jpg';
		if ( 'modal' === $event_action && '1' === (string) $atts['show_services'] && ! empty( $events ) ) {
			$event_ids       = array_map( fn( $e ) => (int) $e->id, $events );
			$event_services  = ( new EventServicesRepository() )->by_event_ids( $event_ids );
		}

		// Agenda-Items für das Detail-Modal (nur wenn angefordert + Modul an).
		$event_agendas = [];
		if ( 'modal' === $event_action && '1' === (string) $atts['show_agenda'] && ! empty( $events )
			&& ! empty( \Oikode\CtSuite\Api\Connection::instance()->settings()['agenda_enabled'] ) ) {
			$event_agendas = ( new AgendasRepository() )->items_for_local_events(
				array_map( fn( $e ) => (int) $e->id, $events )
			);
		}

		// CSS-Variablen für Design
		$css_vars = [];
		if ( 'custom' === $color_mode ) {
			if ( ! empty( $atts['color_primary'] ) ) {
				$css_vars['--okcts-accent']    = sanitize_hex_color( $atts['color_primary'] );
				$css_vars['--okcts-on-accent'] = self::is_light_hex( $css_vars['--okcts-accent'] ) ? '#1f2937' : '#ffffff';
			}
			if ( ! empty( $atts['color_text'] ) ) {
				$css_vars['--okcts-text'] = sanitize_hex_color( $atts['color_text'] );
			}
			if ( ! empty( $atts['color_bg'] ) ) {
				$css_vars['--okcts-bg'] = sanitize_hex_color( $atts['color_bg'] );
			}
		}
		$radius_px = (int) $atts['radius'];
		if ( $radius_px > 0 ) {
			$css_vars['--okcts-radius'] = min( 40, $radius_px ) . 'px';
		}
		$gap_px = (int) $atts['gap'];
		if ( $gap_px > 0 ) {
			$css_vars['--okcts-gap'] = min( 20, $gap_px ) . 'px';
		}

		$custom_css = trim( (string) ( self::$pending_custom_css ?? $atts['custom_css'] ) );
		self::$pending_custom_css = null;
		$uid        = 'okcts-cal-' . substr( md5( wp_json_encode( $atts ) . '|' . $custom_css ), 0, 10 );

		$wrapper = trim( 'okcts-calendar-wrapper ' . $uid . ' ' . sanitize_html_class( (string) $atts['class'] ) );
		$style_attr = '';
		if ( ! empty( $css_vars ) ) {
			$pairs = [];
			foreach ( $css_vars as $k => $v ) {
				$pairs[] = $k . ':' . $v;
			}
			$style_attr = ' style="' . esc_attr( implode( ';', $pairs ) ) . '"';
		}

		wp_enqueue_style(
			'ok-ctsuite-frontend',
			OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',
			[],
			(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css' )
		);
		wp_enqueue_script( 'ok-ctsuite-calendar' );

		$out  = '<div class="' . esc_attr( $wrapper ) . '"' . $style_attr . '>';
		$out .= '<div class="okcts-calendar" data-okcts-calendar-uid="' . esc_attr( $uid ) . '"'
			. ' data-okcts-calendar-ids="' . esc_attr( $atts['calendar'] ) . '"'
			. ' data-okcts-show-time="' . esc_attr( $atts['show_time'] ) . '"'
			. ' data-okcts-show-location="' . esc_attr( $atts['show_location'] ) . '"'
			. ' data-okcts-show-map="' . esc_attr( $atts['show_map'] ?? '1' ) . '"'
			. ' data-okcts-color-mode="' . esc_attr( $atts['color_mode'] ) . '"'
			. ' data-okcts-use-cal-colors="' . esc_attr( $atts['use_calendar_colors'] ) . '"'
			. ' data-okcts-event-info="' . esc_attr( $atts['event_info'] ) . '"'
			. ' data-okcts-tags="' . esc_attr( $atts['tags'] ) . '"'
			. ' data-okcts-show-calendar="' . esc_attr( $atts['show_calendar'] ) . '"'
			. ' data-okcts-time-range="' . esc_attr( $atts['time_range'] ) . '"'
			. ' data-okcts-show-services="' . esc_attr( $atts['show_services'] ) . '">';
		$out .= '<div class="okcts-calendar-header">';
		$out .= '<button type="button" class="okcts-calendar-nav-button okcts-calendar-prev" aria-label="' . esc_attr__( 'Back', 'oikode-ct-suite' ) . '">';
		$out .= '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>';
		$out .= '</button>';
		$out .= '<h3 class="okcts-calendar-title">' . esc_html( self::calendar_title( $view, $anchor ) ) . '</h3>';
		$out .= '<div class="okcts-calendar-header-right">';
		// View-Umschalter (Monat / Woche / Tag)
		$out .= '<div class="okcts-calendar-views">';
		foreach ( [ 'month' => __( 'Month', 'oikode-ct-suite' ), 'week' => __( 'Week', 'oikode-ct-suite' ), 'day' => __( 'Day', 'oikode-ct-suite' ) ] as $v => $vlabel ) {
			$out .= '<button type="button" class="okcts-calendar-view-btn' . ( $v === $view ? ' active' : '' ) . '" data-okcts-view="' . esc_attr( $v ) . '">' . esc_html( $vlabel ) . '</button>';
		}
		$out .= '</div>';
		$out .= '<button type="button" class="okcts-calendar-nav-button okcts-calendar-next" aria-label="' . esc_attr__( 'Next', 'oikode-ct-suite' ) . '">';
		$out .= '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>';
		$out .= '</button>';
		$out .= '</div>';
		$out .= '</div>';
		$out .= self::calendar_filter_html( $atts, $calendar_rows );
		$out .= '<div class="okcts-calendar-body" data-okcts-view="' . esc_attr( $view ) . '" data-okcts-date="' . esc_attr( $anchor ) . '">';

		if ( 'week' === $view ) {
			$out .= self::render_week_grid( $events, $atts, $calendar_names, $calendar_rows, $color_mode, $anchor, $event_services, $event_action, $dummy_url, $event_agendas );
		} elseif ( 'day' === $view ) {
			$out .= self::render_day_list( $events, $atts, $calendar_names, $calendar_rows, $color_mode, $anchor, $event_services, $event_action, $dummy_url, $event_agendas );
		} else {
			$out .= '<div class="okcts-calendar-grid">';
			$out .= self::render_month_grid( $events, $atts, $calendar_names, $calendar_rows, $color_mode, substr( $anchor, 0, 7 ), $event_services, $event_action, $dummy_url, $event_agendas );
			$out .= '</div>';
		}
		$out .= '</div></div>'; // body + calendar

		// Modal-Container (einmal pro Kalender).
		if ( 'modal' === $event_action ) {
			$out .= '<div class="okcts-modal" hidden>';
			$out .= '<div class="okcts-modal-backdrop"></div>';
			$out .= '<div class="okcts-modal-dialog" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Event details', 'oikode-ct-suite' ) . '">';
			$out .= '<button type="button" class="okcts-modal-close" aria-label="' . esc_attr__( 'Close', 'oikode-ct-suite' ) . '">'
				. '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>'
				. '</button>';
			$out .= '<div class="okcts-modal-content"></div>';
			$out .= '</div></div>';
			wp_enqueue_script(
				'ok-ctsuite-events',
				OKCTS_URL . 'assets/js/ok-ctsuite-events.js',
				[],
				(string) filemtime( OKCTS_DIR . 'assets/js/ok-ctsuite-events.js' ),
				true
			);
		}

		$out .= '</div>'; // wrapper

		if ( '' !== $custom_css ) {
			$safe_css = str_replace( [ '</style', '<style' ], '', $custom_css );
			$out     .= '<style id="okcts-custom-' . esc_attr( $uid ) . '">' . self::scope_css( $safe_css, '.' . $uid ) . '</style>';
		}

		return $out;
	}

	/**
	 * Besucher-Filterleiste: aufklappbare Kategorie-Chips (ein Chip pro
	 * Kalender im Scope, Farbpunkt = Kalenderfarbe). Alle Chips starten
	 * aktiv; das JS toggelt und lädt den Kalender per REST nach.
	 *
	 * @param array $atts          Shortcode-Attribute (bereits gemerged).
	 * @param array $calendar_rows Rows aus calendar_maps() (Objekte mit
	 *                             calendar_id, name, name_translated, color).
	 */
	private static function calendar_filter_html( array $atts, array $calendar_rows ): string {
		if ( '1' !== (string) ( $atts['show_filter'] ?? '0' ) || empty( $calendar_rows ) ) {
			return '';
		}
		$scope = array_filter( array_map( 'trim', explode( ',', (string) $atts['calendar'] ) ) );
		$out   = '<div class="okcts-cal-filter">';
		$out  .= '<button type="button" class="okcts-cal-filter-toggle" aria-expanded="true">';
		$out  .= '<span class="okcts-cal-filter-title">' . esc_html__( 'Filter by category', 'oikode-ct-suite' ) . '</span>';
		$out  .= '<span class="okcts-cal-filter-count" hidden></span>';
		$out  .= '<svg class="okcts-cal-filter-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';
		$out  .= '</button>';
		$out  .= '<div class="okcts-cal-filter-panel">';
		$n = 0;
		foreach ( $calendar_rows as $row ) {
			$cid = (string) ( $row->calendar_id ?? '' );
			if ( '' === $cid || ( $scope && ! in_array( $cid, $scope, true ) ) ) {
				continue;
			}
			$label = (string) ( $row->name_translated ?: ( $row->name ?? $cid ) );
			$dot   = sanitize_hex_color( (string) ( $row->color ?? '' ) ) ?: 'var(--okcts-accent,#3b82f6)';
			$out  .= '<button type="button" class="okcts-cal-filter-chip active" data-okcts-cal-id="' . esc_attr( $cid ) . '" aria-pressed="true">'
				. '<span class="okcts-cal-filter-dot" style="background:' . esc_attr( $dot ) . '"></span>'
				. '<span class="okcts-cal-filter-label">' . esc_html( $label ) . '</span>'
				. '</button>';
			$n++;
		}
		$out .= '</div></div>';
		return $n > 1 ? $out : '';
	}

	/**
	 * Kalender-Maps (ID => Name, ID => Row) für die Detail-Shortcodes.
	 *
	 * @return array{0:array,1:array}
	 */
	private function calendar_maps(): array {
		$names = [];
		$rows  = [];
		foreach ( ( new CalendarsRepository() )->all() as $cal ) {
			$names[ (string) $cal->calendar_id ] = (string) ( $cal->name_translated ?: $cal->name );
			$rows[ (string) $cal->calendar_id ]  = $cal;
		}
		return [ $names, $rows ];
	}

	/**
	 * Gemeinsame Event-Abfrage für die Detail-Shortcodes
	 * (okcts_event):
	 * Datumssfenster, Kalender- und Tag-Filter wie in okcts_events.
	 *
	 * @return array{0:object[],1:array,2:array} [events, calendar_names, calendar_rows]
	 */
	/**
	 * Site-Datum („Y-m-d" oder „Y-m-d H:i[:s]") → UTC-Grenze.
	 * mode 'start' = Tagesbeginn, 'end' = Tagesende (bei reiner Datumsangabe).
	 */
	private static function site_day_to_utc( string $raw, string $mode ): ?string {
		$raw = trim( $raw );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/', $raw ) ) {
			return null;
		}
		$has_time = str_contains( $raw, ' ' ) || str_contains( $raw, 'T' );
		if ( $has_time ) {
			$norm = str_replace( 'T', ' ', $raw );
			if ( substr_count( $norm, ':' ) < 2 ) {
				$norm .= ':00';
			}
		} else {
			$norm = $raw . ( 'end' === $mode ? ' 23:59:59' : ' 00:00:00' );
		}
		$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $norm, wp_timezone() );
		if ( ! $dt ) {
			return null;
		}
		return $dt->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	private function fetch_events_context( array $atts, int $limit ): array {
		$is_archive = '1' === (string) ( $atts['archive'] ?? '0' );
		$date_mode  = 'day' === (string) ( $atts['date_mode'] ?? 'now' ) ? 'day' : 'now';
		if ( 'day' === $date_mode ) {
			// „Heute"-Grenze in Site-Zeitzone, Vergleichswerte in UTC.
			$today_utc = ( new \DateTimeImmutable( 'today', wp_timezone() ) )
				->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
			if ( $is_archive ) {
				$from = gmdate( 'Y-m-d 00:00:00', time() - YEAR_IN_SECONDS );
				$to   = $today_utc;
			} else {
				$from = $today_utc;
				$to   = gmdate( 'Y-m-d H:i:s', time() + YEAR_IN_SECONDS );
			}
		} else {
			if ( $is_archive ) {
				$from = gmdate( 'Y-m-d H:i:s', time() - YEAR_IN_SECONDS );
				$to   = gmdate( 'Y-m-d H:i:s' );
			} else {
				$from = gmdate( 'Y-m-d H:i:s' );
				$to   = gmdate( 'Y-m-d H:i:s', time() + YEAR_IN_SECONDS );
			}
		}
		// Expliziter Zeitraum übersteuert date_mode/archive (Site-Tage → UTC).
		$has_range  = false;
		$range_from = self::site_day_to_utc( (string) ( $atts['date_from'] ?? '' ), 'start' );
		$range_to   = self::site_day_to_utc( (string) ( $atts['date_to'] ?? '' ), 'end' );
		if ( null !== $range_from || null !== $range_to ) {
			$has_range = true;
			$from      = $range_from ?? gmdate( 'Y-m-d 00:00:00', 0 );
			$to        = $range_to ?? gmdate( 'Y-m-d H:i:s', time() + 5 * YEAR_IN_SECONDS );
		}

		$tag_filter   = array_values( array_filter( array_map( 'trim', explode( ',', (string) ( $atts['tags'] ?? '' ) ) ) ) );
		$sort         = 'desc' === strtolower( (string) ( $atts['sort'] ?? 'asc' ) ) ? 'start_desc' : 'start_asc';
		$fetch_limit  = ! empty( $tag_filter ) ? 100 : max( 1, min( 100, $limit ) );

		// Mehrtägige Termine, die ins Fenster hineinragen bzw. bereits
		// laufen, mit einbeziehen.
		$events = $this->fetch_range_events( $from, $to, $atts, $sort, $fetch_limit, true );

		if ( ! empty( $tag_filter ) ) {
			$events = array_slice( $events, 0, $limit );
		}

		[ $calendar_names, $calendar_rows ] = $this->calendar_maps();
		return [ $events, $calendar_names, $calendar_rows ];
	}

	/**
	 * Events im Zeitraum mit Kalender- (UND) und Tag-Filter (ODER,
	 * PHP-seitig auf JSON-Tags). Sortierung/Limit parametrisiert.
	 *
	 * @return object[]
	 */
	private function fetch_range_events( string $from, string $to, array $atts, string $sort = 'start_asc', int $limit = 1000, bool $overlap = false ): array {
		$calendar_ids = array_values( array_filter( array_map( 'trim', explode( ',', (string) ( $atts['calendar'] ?? '' ) ) ) ) );
		$tag_filter   = array_values( array_filter( array_map( 'trim', explode( ',', (string) ( $atts['tags'] ?? '' ) ) ) ) );

		$events = ( new EventsRepository() )->upcoming_filtered( $from, $to, [
			'calendar_ids' => $calendar_ids,
			'sort'         => $sort,
			'limit'        => $limit,
			'overlap'      => $overlap,
		] );

		if ( ! empty( $tag_filter ) ) {
			$events = self::filter_events_by_tags( $events, $tag_filter );
		}
		return $events;
	}

	/**
	 * Einzelnen Termin auflösen: per `id` (DB-ID) oder erster Treffer
	 * der Filter-ABfrage (Standard: nächster kommender Termin).
	 */
	private function resolve_single_event( array $atts ): ?object {
		$id = (int) ( $atts['id'] ?? 0 );
		if ( $id > 0 ) {
			$event = ( new EventsRepository() )->get_by_id( $id );
			return $event ?: null;
		}
		[ $events ] = $this->fetch_events_context( $atts, 1 );
		return $events[0] ?? null;
	}

	/**
	 * [okcts_event id="12" style="card"]
	 * Einzelner Termin – Standard: der nächste kommende (bzw. erster Treffer
	 * der Filter). Varianten: card | split | minimal.
	 */
	public function event( array $atts = [], ?string $content = null, string $tag = '' ): string {
		$atts = shortcode_atts( [
			'id'             => 0,
			'calendar'       => '',
			'tags'           => '',
			'sort'           => 'asc',
			'archive'        => '0',
			'date_mode'      => 'now',
			'style'          => 'card', // card | split | minimal
			'show_image'     => '1',
			'show_location'  => '1',
			'show_map'       => '1',
			'show_time'      => '1',
			'time_range'     => '0',
			'show_calendar'  => '1',
			'show_services'  => '0',
			'show_agenda'    => '0', // Agenda-Punkte in der Karte
			'show_info'      => '1',
			'info_source'   => 'both',
			'info_chars'     => '0',
			'color_mode'     => '',
			'use_calendar_colors' => '1',
			'color_primary'  => '',
			'color_text'     => '',
			'color_bg'       => '',
			'radius'         => '',
			'gap'            => '',
			'custom_css'     => '',
			'class'          => '',
		], $atts, 'okcts_event' );

		$event = $this->resolve_single_event( $atts );
		if ( ! $event ) {
			return '';
		}

		[ $calendar_names, $calendar_rows ] = $this->calendar_maps();
		$cal_id    = (string) $event->calendar_id;
		$cal_row   = $calendar_rows[ $cal_id ] ?? null;
		$cal_name  = $calendar_names[ $cal_id ] ?? '';
		$style     = in_array( (string) $atts['style'], [ 'card', 'split', 'minimal' ], true ) ? (string) $atts['style'] : 'card';
		$dummy_url = OKCTS_URL . 'assets/images/fallback-event-image.jpg';
		$img_url   = '1' === (string) $atts['show_image'] && 'minimal' !== $style
			? ImageHelper::get_image_url( $event, $cal_row, 'large' )
			: '';
		if ( $img_url === $dummy_url ) {
			$img_url = '';
		}

		$event_services = [];
		if ( '1' === (string) $atts['show_services'] ) {
			$event_services = ( new EventServicesRepository() )->by_event_ids( [ (int) $event->id ] );
		}

		$agenda_items = [];
		if ( '1' === (string) $atts['show_agenda']
			&& ! empty( \Oikode\CtSuite\Api\Connection::instance()->settings()['agenda_enabled'] ) ) {
			$agenda_items = ( new AgendasRepository() )->items_for_local_events( [ (int) $event->id ] )[ (int) $event->id ] ?? [];
		}

		// Design-Variablen (wie in okcts_events).
		$color_mode = in_array( strtolower( (string) $atts['color_mode'] ), [ 'calendar', 'theme', 'custom' ], true )
			? strtolower( (string) $atts['color_mode'] )
			: ( '1' === (string) $atts['use_calendar_colors'] ? 'calendar' : 'theme' );
		$css_vars   = [];
		$primary    = sanitize_hex_color( (string) $atts['color_primary'] );
		$text_col   = sanitize_hex_color( (string) $atts['color_text'] );
		$bg_col     = sanitize_hex_color( (string) $atts['color_bg'] );
		if ( 'custom' === $color_mode && '' !== $primary ) {
			$css_vars['--okcts-date-bg']   = $primary;
			$css_vars['--okcts-accent']    = $primary;
			$css_vars['--okcts-date-fg']   = self::is_light_hex( $primary ) ? '#1f2937' : '#ffffff';
			$css_vars['--okcts-on-accent'] = self::is_light_hex( $primary ) ? '#1f2937' : '#ffffff';
		}
		if ( 'custom' === $color_mode && '' !== $text_col ) {
			$css_vars['--okcts-text'] = $text_col;
		}
		if ( 'custom' === $color_mode && '' !== $bg_col ) {
			$css_vars['--okcts-bg'] = $bg_col;
		}
		if ( (int) $atts['radius'] > 0 ) {
			$css_vars['--okcts-radius'] = min( 40, (int) $atts['radius'] ) . 'px';
		}
		if ( (int) $atts['gap'] > 0 ) {
			$css_vars['--okcts-gap'] = min( 80, (int) $atts['gap'] ) . 'px';
		}

		$custom_css   = trim( (string) ( self::$pending_custom_css ?? $atts['custom_css'] ) );
		self::$pending_custom_css = null;
		$uid          = 'okcts-e-' . substr( md5( $style . '|' . wp_json_encode( $css_vars ) . '|' . $custom_css ), 0, 10 );
		$style_attr   = '';
		if ( ! empty( $css_vars ) ) {
			$pairs = [];
			foreach ( $css_vars as $k => $v ) {
				$pairs[] = $k . ':' . $v;
			}
			$style_attr = ' style="' . esc_attr( implode( ';', $pairs ) ) . '"';
		}

		wp_enqueue_style(
			'ok-ctsuite-frontend',
			OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',
			[],
			(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css' )
		);

		$out = '<div class="okcts-events-wrapper okcts-single okcts-single-' . esc_attr( $style ) . ' ' . esc_attr( $uid ) . ' ' . sanitize_html_class( (string) $atts['class'] ) . '"' . $style_attr . '>';
		$out .= self::render_single_event_card( $event, $atts, $calendar_names, $cal_row, $cal_name, $img_url, $event_services, $style, $dummy_url, $agenda_items );
		$out .= '</div>';

		if ( '' !== $custom_css ) {
			$safe_css = str_replace( [ '</style', '<style' ], '', $custom_css );
			$out     .= '<style id="okcts-custom-' . esc_attr( $uid ) . '">' . self::scope_css( $safe_css, '.' . $uid ) . '</style>';
		}

		return $out;
	}

	/**
	 * Render-Helper für okcts_event: eine Event-Karte in den Varianten
	 * card | split | minimal.
	 */
	private static function render_single_event_card(
		object $event,
		array $atts,
		array $calendar_names,
		$cal_row,
		string $cal_name,
		string $img_url,
		array $event_services,
		string $style,
		string $dummy_url,
		array $agenda_items = []
	): string {
		$cal_id    = (string) $event->calendar_id;
		$cal_color = $cal_row && ! empty( $cal_row->color ) ? (string) $cal_row->color : '';

		[ $day, $month ] = self::event_date_box( $event );
		$year  = Time::format( (string) $event->start_datetime, 'date' );
		if ( self::is_multi_day( $event ) ) {
			$year .= ' – ' . self::local_date_format( self::local_event_end_date( $event ) );
		}

		$time_txt = self::event_time_text( $event, '1' === (string) $atts['time_range'] );

		$meta = [];
		if ( '1' === (string) $atts['show_time'] && '' !== $time_txt ) {
			$meta[] = $time_txt;
		}
		if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
			$meta[] = (string) $event->location_name;
		}
		if ( '1' === (string) $atts['show_calendar'] && '' !== $cal_name ) {
			$meta[] = $cal_name;
		}

		$desc = '';
		if ( '1' === (string) $atts['show_info'] ) {
			$info_parts = self::event_info_parts( $event, (string) ( $atts['info_source'] ?? 'both' ) );
			if ( $info_parts ) {
				$info_chars = (int) $atts['info_chars'];
				$plain_text = wp_strip_all_tags( implode( "\n\n", $info_parts ) );
				$desc       = $info_chars > 0
					? mb_strimwidth( $plain_text, 0, $info_chars, '…' )
					: wp_trim_words( $plain_text, 30 );
			}
		}

		$item_vars = [];
		if ( '' !== $cal_color && 'calendar' === (string) ( $atts['color_mode'] ?? '' ) || ( '' === (string) ( $atts['color_mode'] ?? '' ) && '1' === (string) $atts['use_calendar_colors'] && '' !== $cal_color ) ) {
			$item_vars['--okcts-cal-color'] = $cal_color;
			$item_vars['--okcts-date-bg']   = $cal_color;
			$item_vars['--okcts-date-fg']   = self::is_light_hex( $cal_color ) ? '#1f2937' : '#ffffff';
		}
		$item_style = '';
		if ( ! empty( $item_vars ) ) {
			$pairs = [];
			foreach ( $item_vars as $k => $v ) {
				$pairs[] = $k . ':' . $v;
			}
			$item_style = ' style="' . esc_attr( implode( ';', $pairs ) ) . '"';
		}

		$media = '';
		if ( '' !== $img_url ) {
			$media = '<div class="okcts-single-media"><img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( (string) $event->title ) . '" loading="lazy">'
				. '<span class="okcts-single-date"><b>' . esc_html( $day ) . '</b><i>' . esc_html( $month ) . '</i></span></div>';
		} else {
			$media = '<div class="okcts-single-media okcts-single-media-empty">'
				. '<span class="okcts-single-date-big"><b>' . esc_html( $day ) . '</b><i>' . esc_html( $month ) . ' ' . esc_html( $year ) . '</i></span></div>';
		}

		$body  = '<div class="okcts-single-body">';
		$body .= '<h3 class="okcts-single-title">' . esc_html( (string) $event->title ) . '</h3>';
		if ( ! empty( $meta ) ) {
			$body .= '<div class="okcts-single-meta">';
			foreach ( $meta as $m ) {
				$body .= '<span class="okcts-single-meta-item">' . esc_html( $m ) . '</span>';
			}
			$body .= '</div>';
		}
		if ( '' !== $desc ) {
			$body .= '<p class="okcts-single-desc">' . esc_html( $desc ) . '</p>';
		}
		if ( '1' === (string) $atts['show_services'] ) {
			$services_html = self::render_services_html( $event_services[ (int) $event->id ] ?? [] );
			if ( '' !== $services_html ) {
				$body .= '<div class="okcts-single-services">' . $services_html . '</div>';
			}
		}
		$body .= self::render_detail_agenda( $agenda_items );
		$body .= '</div>';

		if ( 'split' === $style ) {
			return '<article class="okcts-single-card okcts-single-split"' . $item_style . '>' . $media . $body . '</article>';
		}
		if ( 'minimal' === $style ) {
			return '<article class="okcts-single-card okcts-single-minimal"' . $item_style . '>' . $body . '</article>';
		}
		return '<article class="okcts-single-card"' . $item_style . '>' . $media . $body . '</article>';
	}

	/**
	 * Monatsraster-Inneres (Wochentag-Header + Tage) für einen 'Y-m'-Monat.
	 * Wird vom Shortcode und vom REST-Endpoint (Monatsnavigation) genutzt.
	 */
	private static function render_month_grid(
		array $events,
		array $atts,
		array $calendar_names,
		array $calendar_rows,
		string $color_mode,
		string $month,
		array $event_services = [],
		string $event_action = '',
		string $dummy_url = '',
		array $event_agendas = []
	): string {
		$month_start = $month . '-01 00:00:00';
		$first_day   = (int) gmdate( 'N', strtotime( $month_start ) ); // 1=Mo, 7=So
		$days_in_month = (int) gmdate( 't', strtotime( $month_start ) );
		$today       = wp_date( 'Y-m-d' );

		$out = '';
		// Wochentags-Header
		$weekday_names = [ 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ];
		foreach ( $weekday_names as $wd ) {
			$out .= '<div class="okcts-calendar-weekday">' . esc_html( $wd ) . '</div>';
		}
		// Vorherige Tage (Leerzellen)
		for ( $i = 1; $i < $first_day; $i++ ) {
			$out .= '<div class="okcts-calendar-day okcts-calendar-day-empty"></div>';
		}
		// Tage des Monats
		for ( $d = 1; $d <= $days_in_month; $d++ ) {
			$date = sprintf( '%s-%02d', $month, $d );
			$is_today = $date === $today;
			$out .= '<div class="okcts-calendar-day' . ( $is_today ? ' okcts-calendar-day-today' : '' ) . '">';
			$out .= '<div class="okcts-calendar-date">' . $d . '</div>';
			$day_events = array_filter( $events, function ( $e ) use ( $date ) {
				return self::event_covers_date( $e, $date );
			} );
			$ev_index = 0;
			foreach ( $day_events as $event ) {
				$ev_index++;
				$ev_extra  = $ev_index > 2 ? ' okcts-calendar-event-extra' : '';
				$cal_id    = (string) $event->calendar_id;
				$cal_row   = $calendar_rows[ $cal_id ] ?? null;
				$cal_color = $cal_row && ! empty( $cal_row->color ) ? (string) $cal_row->color : '';
				$cal_name  = $calendar_names[ $cal_id ] ?? '';
				$time_txt  = self::event_time_text( $event, '1' === (string) ( $atts['time_range'] ?? '0' ) );
				$style     = '';
				if ( '' !== $cal_color && 'calendar' === $color_mode ) {
					$style = ' style="background:' . esc_attr( $cal_color ) . ';color:' . ( self::is_light_hex( $cal_color ) ? '#1f2937' : '#ffffff' ) . '"';
				}
				$tooltip_parts = [ (string) $event->title ];
				if ( '1' === (string) $atts['show_time'] && '' !== $time_txt ) {
					$tooltip_parts[] = $time_txt;
				}
				if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
					$tooltip_parts[] = (string) $event->location_name;
				}
				if ( '1' === (string) ( $atts['show_calendar'] ?? '1' ) && ! empty( $cal_name ) ) {
					$tooltip_parts[] = $cal_name;
				}
				$tooltip_text = implode( ' • ', $tooltip_parts );
				$ei_mode      = (string) ( $atts['event_info'] ?? 'icon' );
				$clickable    = 'modal' === $event_action ? ' okcts-event-clickable' : '';
				$tip_attr     = 'tooltip' === $ei_mode ? ' data-okcts-tooltip="' . esc_attr( $tooltip_text ) . '"' : '';
				$info_icon    = 'icon' === $ei_mode ? self::info_icon_html() : '';
				$out .= '<div class="okcts-calendar-event' . $clickable . $ev_extra . '"' . $style . $tip_attr . ( 'modal' === $event_action ? ' role="button" tabindex="0"' : '' ) . '>';
				$out .= '<span class="okcts-calendar-event-title">' . esc_html( (string) $event->title ) . '</span>';
				if ( '1' === (string) $atts['show_time'] && '' !== $time_txt ) {
					$out .= '<span class="okcts-calendar-event-time">' . esc_html( $time_txt ) . '</span>';
				}
				if ( 'direct' === $ei_mode && '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
					$out .= '<span class="okcts-calendar-event-loc">' . esc_html( (string) $event->location_name ) . '</span>';
				}
				$out .= $info_icon;
				if ( 'modal' === $event_action ) {
					$out .= self::render_event_detail( $event, $calendar_names, $calendar_rows, $event_services[ (int) $event->id ] ?? [], $dummy_url, (string) ( $atts['info_source'] ?? 'both' ), '1' === (string) ( $atts['show_map'] ?? '1' ), $event_agendas[ (int) $event->id ] ?? [] );
				}
				$out .= '</div>';
			}
			if ( count( $day_events ) > 2 ) {
				$out .= '<div class="okcts-calendar-more" role="button" tabindex="0" title="' . esc_attr__( 'Show all events of the day', 'oikode-ct-suite' ) . '">+' . ( count( $day_events ) - 2 ) . '</div>';
			}
			$out .= '</div>';
		}
		// Nachfolgende Tage (Leerzellen)
		$remaining = ( $first_day - 1 + $days_in_month ) % 7;
		if ( $remaining > 0 ) {
			for ( $i = $remaining; $i < 7; $i++ ) {
				$out .= '<div class="okcts-calendar-day okcts-calendar-day-empty"></div>';
			}
		}
		return $out;
	}

	/** Titel je nach View: Monat+Jahr, Wochenbereich oder Wochentag+Datum. */
	private static function calendar_title( string $view, string $anchor ): string {
		if ( 'week' === $view ) {
			$week_start = gmdate( 'Y-m-d', strtotime( 'monday this week', strtotime( $anchor ) ) );
			$week_end   = gmdate( 'Y-m-d', strtotime( $week_start . ' +6 days' ) );
			$fmt        = 'd.';
			$start_lbl  = wp_date( 'd.', strtotime( $week_start ) );
			$end_lbl    = wp_date( 'd. F Y', strtotime( $week_end ) );
			return $start_lbl . ' – ' . $end_lbl;
		}
		if ( 'day' === $view ) {
			return wp_date( 'l, d. F Y', strtotime( $anchor ) );
		}
		return Time::month_year( substr( $anchor, 0, 7 ) . '-15 12:00:00' );
	}

	/**
	 * Lokaler Tag (Y-m-d, Site-Zeitzone) → UTC-Fenster für die DB-Abfrage.
	 * start_datetime wird UTC gespeichert; Tagesgrenzen sind lokal.
	 *
	 * @return array{0:string, 1:string} [from, to] in UTC 'Y-m-d H:i:s'
	 */
	private static function day_window_utc( string $start_date, string $end_date ): array {
		$tz   = wp_timezone();
		$utc  = new \DateTimeZone( 'UTC' );
		$from = ( new \DateTimeImmutable( $start_date . ' 00:00:00', $tz ) )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
		$to   = ( new \DateTimeImmutable( $end_date . ' 23:59:59', $tz ) )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
		return [ $from, $to ];
	}

	/** Kalendertag eines Events in Site-Zeitzone (start_datetime ist UTC). */
	private static function local_event_date( object $event ): string {
		return wp_date( 'Y-m-d', strtotime( (string) $event->start_datetime ) );
	}

	/**
	 * Kalendertag des Event-Endes in Site-Zeitzone. Ein Ende exakt um
	 * 00:00 Uhr (lokal) zählt zum Vortag (CT-Konvention).
	 */
	private static function local_event_end_date( object $event ): string {
		$end_ts = strtotime( (string) ( $event->end_datetime ?: $event->start_datetime ) );
		return wp_date( 'Y-m-d', '00:00:00' === wp_date( 'H:i:s', $end_ts ) ? $end_ts - 60 : $end_ts );
	}

	/** Läuft ein Event über mehrere Kalendertage (Site-Zeitzone)? */
	private static function is_multi_day( object $event ): bool {
		return ! empty( $event->end_datetime ) && self::local_event_end_date( $event ) > self::local_event_date( $event );
	}

	/**
	 * Datumskasten-Werte [Tageslabel, Monatslabel] für Badges/Listen.
	 * Mehrtägige Termine: „12–14" + „Dez", monatsübergreifend
	 * „30.–2." + „Dez–Jan", jahresübergreifend „30.12.–2.1." + „".
	 *
	 * @return string[]
	 */
	private static function event_date_box( object $event ): array {
		$day   = Time::day_num( (string) $event->start_datetime );
		$month = Time::month_abbr( (string) $event->start_datetime );
		if ( ! self::is_multi_day( $event ) ) {
			return [ $day, $month ];
		}
		$start_d = self::local_event_date( $event );
		$end_d   = self::local_event_end_date( $event );
		$end_day = (string) (int) substr( $end_d, 8, 2 );
		if ( substr( $start_d, 0, 7 ) === substr( $end_d, 0, 7 ) ) {
			return [ $day . '–' . $end_day, $month ];
		}
		if ( substr( $start_d, 0, 4 ) === substr( $end_d, 0, 4 ) ) {
			return [ $day . '.–' . $end_day . '.', $month . '–' . self::month_abbr_local( $end_d ) ];
		}
		return [
			(int) substr( $start_d, 8, 2 ) . '.' . (int) substr( $start_d, 5, 2 ) . '.–'
				. (int) substr( $end_d, 8, 2 ) . '.' . (int) substr( $end_d, 5, 2 ) . '.',
			'',
		];
	}

	/** Datumsbereich mehrtägiger Termine, kompakt („12.12. – 14.12."). */
	private static function event_date_range_text( object $event ): string {
		$start_d = self::local_event_date( $event );
		$end_d   = self::local_event_end_date( $event );
		$range   = (int) substr( $start_d, 8, 2 ) . '.' . (int) substr( $start_d, 5, 2 ) . '.';
		if ( substr( $start_d, 0, 4 ) !== substr( $end_d, 0, 4 ) ) {
			$range .= substr( $start_d, 0, 4 );
		}
		$range .= ' – ' . (int) substr( $end_d, 8, 2 ) . '.' . (int) substr( $end_d, 5, 2 ) . '.';
		if ( substr( $start_d, 0, 4 ) !== substr( $end_d, 0, 4 ) ) {
			$range .= substr( $end_d, 0, 4 );
		}
		return $range;
	}

	/** Monatskürzel zu einem lokalen Y-m-d-Datum. */
	private static function month_abbr_local( string $ymd ): string {
		$names = [ '', 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' ];
		return $names[ (int) substr( $ymd, 5, 2 ) ] ?? '';
	}

	/** Wochentag-Kurzform zu einem lokalen Y-m-d-Datum („Mo", „So" …). */
	private static function weekday_abbr_local( string $ymd ): string {
		return wp_date( 'D', strtotime( $ymd . ' 12:00:00' ) );
	}

	/** Datum im Site-Format zu einem lokalen Y-m-d-Datum. */
	private static function local_date_format( string $ymd ): string {
		return wp_date( (string) get_option( 'date_format', 'd.m.Y' ), strtotime( $ymd . ' 12:00:00' ) );
	}

	/**
	 * Belegt ein Event den Kalendertag $date (Site-Zeitzone)?
	 * Mehrtägige Termine erscheinen an jedem betroffenen Tag. Ein Ende
	 * exakt um 00:00 Uhr zählt zum Vortag (CT-Konvention).
	 */
	private static function event_covers_date( object $event, string $date ): bool {
		$start = self::local_event_date( $event );
		if ( $date < $start ) {
			return false;
		}
		return $date <= self::local_event_end_date( $event );
	}

	/**
	 * Wochenansicht: 7 Spalten (Mo–So) mit Terminen.
	 */
	private static function render_week_grid(
		array $events,
		array $atts,
		array $calendar_names,
		array $calendar_rows,
		string $color_mode,
		string $anchor,
		array $event_services = [],
		string $event_action = '',
		string $dummy_url = '',
		array $event_agendas = []
	): string {
		$week_start = gmdate( 'Y-m-d', strtotime( 'monday this week', strtotime( $anchor ) ) );
		$today      = wp_date( 'Y-m-d' );
		$weekday_full = [ __( 'Monday', 'oikode-ct-suite' ), __( 'Tuesday', 'oikode-ct-suite' ), __( 'Wednesday', 'oikode-ct-suite' ), __( 'Thursday', 'oikode-ct-suite' ), __( 'Friday', 'oikode-ct-suite' ), __( 'Saturday', 'oikode-ct-suite' ), __( 'Sunday', 'oikode-ct-suite' ) ];

		$out = '<div class="okcts-week-grid">';
		for ( $i = 0; $i < 7; $i++ ) {
			$date = gmdate( 'Y-m-d', strtotime( $week_start . " +{$i} days" ) );
			$is_today = $date === $today;
			$day_events = array_values( array_filter( $events, function ( $e ) use ( $date ) {
				return self::event_covers_date( $e, $date );
			} ) );
			$out .= '<div class="okcts-week-day' . ( $is_today ? ' okcts-week-day-today' : '' ) . '">';
			$out .= '<div class="okcts-week-day-header">';
			$out .= '<span class="okcts-week-day-name">' . esc_html( $weekday_full[ $i ] ) . '</span>';
			$out .= '<span class="okcts-week-day-num">' . esc_html( wp_date( 'j.', strtotime( $date ) ) ) . '</span>';
			$out .= '</div>';
			$out .= '<div class="okcts-week-day-events">';
			foreach ( $day_events as $event ) {
				$out .= self::render_calendar_event( $event, $atts, $calendar_names, $calendar_rows, $color_mode, $event_services, $event_action, $dummy_url, 'week', $event_agendas[ (int) $event->id ] ?? [] );
			}
			if ( empty( $day_events ) ) {
				$out .= '<div class="okcts-week-empty">–</div>';
			}
			$out .= '</div></div>';
		}
		return $out . '</div>';
	}

	/**
	 * Tagesansicht: chronologische Event-Liste des Anker-Tages.
	 */
	private static function render_day_list(
		array $events,
		array $atts,
		array $calendar_names,
		array $calendar_rows,
		string $color_mode,
		string $anchor,
		array $event_services = [],
		string $event_action = '',
		string $dummy_url = '',
		array $event_agendas = []
	): string {
		$day_events = array_values( array_filter( $events, function ( $e ) use ( $anchor ) {
			return self::event_covers_date( $e, $anchor );
		} ) );
		if ( empty( $day_events ) ) {
			return '<div class="okcts-day-empty">' . esc_html__( 'No events on this day.', 'oikode-ct-suite' ) . '</div>';
		}
		$out = '<div class="okcts-day-list">';
		foreach ( $day_events as $event ) {
			$out .= self::render_calendar_event( $event, $atts, $calendar_names, $calendar_rows, $color_mode, $event_services, $event_action, $dummy_url, 'day', $event_agendas[ (int) $event->id ] ?? [] );
		}
		return $out . '</div>';
	}

	/**
	 * Einzelnes Kalender-Event (Badge für Monat/Woche, Karte für Tag).
	 */
	private static function render_calendar_event(
		object $event,
		array $atts,
		array $calendar_names,
		array $calendar_rows,
		string $color_mode,
		array $event_services,
		string $event_action,
		string $dummy_url,
		string $context = 'month',
		array $agenda_items = []
	): string {
		$cal_id    = (string) $event->calendar_id;
		$cal_row   = $calendar_rows[ $cal_id ] ?? null;
		$cal_color = $cal_row && ! empty( $cal_row->color ) ? (string) $cal_row->color : '';
		$cal_name  = $calendar_names[ $cal_id ] ?? '';
		$time_txt  = self::event_time_text( $event, '1' === (string) ( $atts['time_range'] ?? '0' ) );

		$tooltip_parts = [ (string) $event->title ];
		if ( '1' === (string) $atts['show_time'] && '' !== $time_txt ) {
			$tooltip_parts[] = $time_txt;
		}
		if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
			$tooltip_parts[] = (string) $event->location_name;
		}
		if ( '1' === (string) ( $atts['show_calendar'] ?? '1' ) && ! empty( $cal_name ) ) {
			$tooltip_parts[] = $cal_name;
		}
		$tooltip_text = implode( ' • ', $tooltip_parts );

		$style = '';
		if ( 'day' !== $context && '' !== $cal_color && 'calendar' === $color_mode ) {
			$style = ' style="background:' . esc_attr( $cal_color ) . ';color:' . ( self::is_light_hex( $cal_color ) ? '#1f2937' : '#ffffff' ) . '"';
		}
		$clickable = 'modal' === $event_action ? ' okcts-event-clickable' : '';
		$ei_mode   = (string) ( $atts['event_info'] ?? 'icon' );
		$tip_attr  = 'tooltip' === $ei_mode ? ' data-okcts-tooltip="' . esc_attr( $tooltip_text ) . '"' : '';
		$info_icon = 'icon' === $ei_mode ? self::info_icon_html() : '';

		if ( 'day' === $context ) {
			// Tagesansicht: größere Karte mit allen Infos.
			$time_range = self::event_time_text( $event, true );
			$out  = '<div class="okcts-day-event' . $clickable . '"' . ( 'modal' === $event_action ? ' role="button" tabindex="0"' : '' ) . '>';
			$out .= '<div class="okcts-day-event-time">' . esc_html( $time_range ) . '</div>';
			$out .= '<div class="okcts-day-event-body">';
			$out .= '<div class="okcts-day-event-title">' . esc_html( (string) $event->title ) . $info_icon . '</div>';
			$out .= '<div class="okcts-day-event-meta">';
			if ( '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
				$out .= '<span>' . esc_html( (string) $event->location_name ) . '</span>';
			}
			if ( '1' === (string) ( $atts['show_calendar'] ?? '1' ) && ! empty( $cal_name ) ) {
				$out .= '<span class="okcts-event-calendar">' . esc_html( $cal_name ) . '</span>';
			}
			$out .= '</div></div>';
			if ( 'modal' === $event_action ) {
				$out .= self::render_event_detail( $event, $calendar_names, $calendar_rows, $event_services[ (int) $event->id ] ?? [], $dummy_url, (string) ( $atts['info_source'] ?? 'both' ), '1' === (string) ( $atts['show_map'] ?? '1' ), $agenda_items );
			}
			return $out . '</div>';
		}

		// Monat/Woche: kompaktes Badge.
		$out  = '<div class="okcts-calendar-event' . $clickable . '"' . $style . $tip_attr . ( 'modal' === $event_action ? ' role="button" tabindex="0"' : '' ) . '>';
		$out .= '<span class="okcts-calendar-event-title">' . esc_html( (string) $event->title ) . '</span>';
		if ( '1' === (string) $atts['show_time'] && '' !== $time_txt ) {
			$out .= '<span class="okcts-calendar-event-time">' . esc_html( $time_txt ) . '</span>';
		}
		if ( 'direct' === $ei_mode && '1' === (string) $atts['show_location'] && ! empty( $event->location_name ) ) {
			$out .= '<span class="okcts-calendar-event-loc">' . esc_html( (string) $event->location_name ) . '</span>';
		}
		$out .= $info_icon;
		if ( 'modal' === $event_action ) {
			$out .= self::render_event_detail( $event, $calendar_names, $calendar_rows, $event_services[ (int) $event->id ] ?? [], $dummy_url, (string) ( $atts['info_source'] ?? 'both' ), '1' === (string) ( $atts['show_map'] ?? '1' ), $agenda_items );
		}
		return $out . '</div>';
	}

	/**
	 * Uhrzeit-Text eines Events, optional mit Endzeit („18:00 – 21:30 Uhr").
	 * Mehrtägige Termine zeigen den Datumsbereich („12.12. – 14.12."),
	 * optional mit Uhrzeiten angehängt.
	 */
	private static function event_time_text( object $event, bool $with_end ): string {
		$t = Time::format( (string) $event->start_datetime, 'time' );
		if ( self::is_multi_day( $event ) ) {
			$range = self::event_date_range_text( $event );
			if ( $with_end ) {
				$range .= ' · ' . $t . ' – ' . Time::format( (string) $event->end_datetime, 'time' );
			}
			return $range;
		}
		if ( $with_end && ! empty( $event->end_datetime ) ) {
			$t .= ' – ' . Time::format( (string) $event->end_datetime, 'time' );
		}
		return $t;
	}

	/**
	 * Kleines Info-Icon (Alternative zum Mouseover-Tooltip).
	 */
	private static function info_icon_html(): string {
		return '<span class="okcts-cal-info" aria-hidden="true"><svg viewBox="0 0 24 24" width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="11" x2="12" y2="16"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg></span>';
	}

	/**
	 * REST-Endpoint: Kalendardaten für die Navigation (Monat/Woche/Tag).
	 * GET /wp-json/okcts/v1/calendar-month?view=month|week|day&date=YYYY-MM-DD&...
	 */
	public function rest_calendar_month( \WP_REST_Request $request ): \WP_REST_Response {
		$view   = in_array( strtolower( (string) $request->get_param( 'view' ) ), [ 'month', 'week', 'day' ], true )
			? strtolower( (string) $request->get_param( 'view' ) ) : 'month';
		$anchor = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $request->get_param( 'date' ) )
			? (string) $request->get_param( 'date' ) : wp_date( 'Y-m-d' );
		$atts = [
			'calendar'      => sanitize_text_field( (string) $request->get_param( 'calendar' ) ),
			'show_location' => $request->get_param( 'show_location' ) ? '1' : '0',
			'show_map'      => null === $request->get_param( 'show_map' ) || $request->get_param( 'show_map' ) ? '1' : '0',
			'show_time'     => $request->get_param( 'show_time' ) ? '1' : '0',
			'color_mode'    => sanitize_text_field( (string) $request->get_param( 'color_mode' ) ),
			'use_calendar_colors' => $request->get_param( 'use_calendar_colors' ) ? '1' : '0',
		];
		$ei = strtolower( (string) $request->get_param( 'event_info' ) );
		$atts['event_info']    = in_array( $ei, [ 'direct', 'tooltip', 'click', 'icon', 'none' ], true ) ? $ei : 'icon';
		$atts['tags']          = sanitize_text_field( (string) $request->get_param( 'tags' ) );
		$atts['show_calendar'] = null === $request->get_param( 'show_calendar' ) || $request->get_param( 'show_calendar' ) ? '1' : '0';
		$atts['time_range']    = $request->get_param( 'time_range' ) ? '1' : '0';
		$atts['show_services'] = null === $request->get_param( 'show_services' ) || $request->get_param( 'show_services' ) ? '1' : '0';
		if ( 'week' === $view ) {
			$week_start = gmdate( 'Y-m-d', strtotime( 'monday this week', strtotime( $anchor ) ) );
			[ $from, $to ] = self::day_window_utc( $week_start, gmdate( 'Y-m-d', strtotime( $week_start . ' +6 days' ) ) );
		} elseif ( 'day' === $view ) {
			[ $from, $to ] = self::day_window_utc( $anchor, $anchor );
		} else {
			$month_start = substr( $anchor, 0, 7 ) . '-01';
			[ $from, $to ] = self::day_window_utc( $month_start, gmdate( 'Y-m-t', strtotime( $month_start ) ) );
		}
		$events = $this->fetch_range_events( $from, $to, $atts, 'start_asc', 1000, true );
		[ $calendar_names, $calendar_rows ] = $this->calendar_maps();
		$color_mode = in_array( strtolower( $atts['color_mode'] ), [ 'calendar', 'theme', 'custom' ], true )
			? strtolower( $atts['color_mode'] )
			: ( '1' === $atts['use_calendar_colors'] ? 'calendar' : 'theme' );

		// Modal-Details: Dienste laden, Detail-Blöcke in Events einbetten.
		$event_action  = in_array( $atts['event_info'], [ 'click', 'icon' ], true ) ? 'modal' : '';
		$event_services = [];
		$dummy_url     = OKCTS_URL . 'assets/images/fallback-event-image.jpg';
		if ( 'modal' === $event_action && '1' === $atts['show_services'] && ! empty( $events ) ) {
			$event_ids      = array_map( fn( $e ) => (int) $e->id, $events );
			$event_services = ( new EventServicesRepository() )->by_event_ids( $event_ids );
		}

		if ( 'week' === $view ) {
			$body = self::render_week_grid( $events, $atts, $calendar_names, $calendar_rows, $color_mode, $anchor, $event_services, $event_action, $dummy_url );
		} elseif ( 'day' === $view ) {
			$body = self::render_day_list( $events, $atts, $calendar_names, $calendar_rows, $color_mode, $anchor, $event_services, $event_action, $dummy_url );
		} else {
			$body = '<div class="okcts-calendar-grid">'
				. self::render_month_grid( $events, $atts, $calendar_names, $calendar_rows, $color_mode, substr( $anchor, 0, 7 ), $event_services, $event_action, $dummy_url )
				. '</div>';
		}
		return rest_ensure_response( [
			'title' => self::calendar_title( $view, $anchor ),
			'body'  => $body,
		] );
	}

	/**
	 * Gruppierte Dienste als HTML (rechte Spalte): „Name: Person1, Person2".
	 */
	private static function render_services_html( array $services ): string {
		if ( empty( $services ) ) {
			return '';
		}
		$grouped = [];
		foreach ( $services as $es ) {
			$svc = trim( (string) $es->service_name );
			if ( '' === $svc ) {
				continue;
			}
			$person = trim( (string) ( $es->person_name ?? '' ) );
			if ( '' === $person ) {
				continue; // unbesetzte Dienste nicht anzeigen
			}
			$img    = (int) ( $es->person_image_id ?? 0 );
			$key = $person . '|' . $img;
			if ( ! isset( $grouped[ $svc ]['persons'][ $key ] ) ) {
				$grouped[ $svc ]['persons'][ $key ] = [ 'name' => $person, 'image_id' => $img ];
			}
			$grouped[ $svc ]['name'] = $svc;
		}
		if ( empty( $grouped ) ) {
			return '';
		}
		$html = '<div class="okcts-event-services">';
		foreach ( $grouped as $svc => $data ) {
			$html .= '<span class="okcts-service-badge">';
			$html .= '<span class="okcts-service-name">' . esc_html( $data['name'] ) . '</span>';
			if ( ! empty( $data['persons'] ) ) {
				foreach ( $data['persons'] as $p ) {
					$html .= self::service_person_html( (string) $p['name'], (int) $p['image_id'], (string) $data['name'] );
				}
			}
			$html .= '</span>';
		}
		return $html . '</div>';
	}

	/**
	 * Personen-Chip mit Hover-Karte (Foto + Name + Dienst).
	 * Ohne Foto bleibt es ein einfacher Name.
	 */
	private static function service_person_html( string $name, int $image_id, string $service ): string {
		$img = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
		if ( ! $img ) {
			return '<span class="okcts-service-person">' . esc_html( $name ) . '</span>';
		}
		return '<span class="okcts-service-person okcts-person-hover" tabindex="0">'
			. esc_html( $name )
			. '<span class="okcts-person-card" role="tooltip">'
			. '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $name ) . '" loading="lazy">'
			. '<span class="okcts-person-card-meta"><strong>' . esc_html( $name ) . '</strong>'
			. '<span class="okcts-person-card-service">' . esc_html( $service ) . '</span></span>'
			. '</span></span>';
	}

	/**
	 * Vollständige Detail-Ansicht für das Klick-Modal (versteckt im Listenelement).
	 */
	private static function render_event_detail( object $event, array $calendar_names, array $calendar_rows, array $services, string $dummy_url, string $info_source = 'both', bool $show_map = true, array $agenda_items = [] ): string {
		$html = '<div class="okcts-event-detail" hidden>';

		$img_url = ImageHelper::get_image_url( $event, $calendar_rows[ (string) $event->calendar_id ] ?? null, 'large' );
		if ( '' !== $img_url && $img_url !== $dummy_url ) {
			$html .= '<div class="okcts-detail-image"><img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( (string) $event->title ) . '" loading="lazy"></div>';
		}

		$html .= '<div class="okcts-detail-body">';
		$html .= '<h3 class="okcts-detail-title">' . esc_html( (string) $event->title ) . '</h3>';

		$html .= '<div class="okcts-detail-meta">';
		$weekday = Time::weekday( (string) $event->start_datetime );
		$date    = Time::format( (string) $event->start_datetime, 'date' );
		if ( self::is_multi_day( $event ) ) {
			$end_d = self::local_event_end_date( $event );
			$date .= ' – ' . self::weekday_abbr_local( $end_d ) . ', ' . self::local_date_format( $end_d );
		}
		if ( '' !== $weekday ) {
			$html .= '<span class="okcts-detail-date">' . esc_html( $weekday . ', ' . $date ) . '</span>';
		} else {
			$html .= '<span class="okcts-detail-date">' . esc_html( $date ) . '</span>';
		}
		$time = Time::format( (string) $event->start_datetime, 'time' );
		if ( ! empty( $event->end_datetime ) ) {
			$time .= ' – ' . ( self::is_multi_day( $event )
				? self::weekday_abbr_local( self::local_event_end_date( $event ) ) . ' ' . Time::format( (string) $event->end_datetime, 'time' )
				: Time::format( (string) $event->end_datetime, 'time' ) );
		}
		if ( '' !== $time ) {
			$html .= '<span class="okcts-detail-time">' . esc_html( $time ) . '</span>';
		}
		if ( ! empty( $event->location_name ) ) {
			$html .= '<span class="okcts-detail-location">' . esc_html( (string) $event->location_name ) . '</span>';
		}
		if ( ! empty( $calendar_names[ (string) $event->calendar_id ] ) ) {
			$html .= '<span class="okcts-event-calendar">' . esc_html( $calendar_names[ (string) $event->calendar_id ] ) . '</span>';
		}
		$html .= '</div>';

		$detail_parts = self::event_info_parts( $event, (string) ( $info_source ) );
		foreach ( $detail_parts as $detail_part ) {
			$html .= '<div class="okcts-detail-desc">' . wp_kses_post( wpautop( $detail_part ) ) . '</div>';
		}

		$services_html = self::render_services_html( $services );
		if ( '' !== $services_html ) {
			$html .= '<div class="okcts-detail-services">' . $services_html . '</div>';
		}

		$html .= self::render_detail_agenda( $agenda_items );

		$html .= self::location_block_html( $event, $show_map );

		return $html . '</div></div>';
	}

	/**
	 * Orts-Block für die Detail-Ansicht: Adresszeile, OpenStreetMap-Embed
	 * (kostenlos, ohne API-Key) und Route-Links.
	 * Nutzt die bereits synchronisierten Adress- und Geo-Felder des Events.
	 */
	private static function location_block_html( object $event, bool $show_map ): string {
		$name   = trim( (string) ( $event->location_name ?: ( $event->address_name ?? '' ) ) );
		$street = trim( (string) ( $event->address_street ?? '' ) );
		$city   = trim( trim( (string) ( $event->address_zip ?? '' ) ) . ' ' . trim( (string) ( $event->address_city ?? '' ) ) );
		$lat    = isset( $event->address_latitude ) && '' !== (string) $event->address_latitude ? (float) $event->address_latitude : null;
		$lng    = isset( $event->address_longitude ) && '' !== (string) $event->address_longitude ? (float) $event->address_longitude : null;

		$addr = implode( ', ', array_filter( [ $name, $street, $city ] ) );
		if ( '' === $addr && null === $lat ) {
			return '';
		}

		// Kartenlinks nur bei echter Adresse: lat/lng ODER Straße+Ort.
		// Reine Raum-/Ortsnamen bekommen nur die Textzeile.
		$has_real_address = null !== $lat || ( '' !== $street && '' !== $city );

		$html  = '<div class="okcts-detail-place">';
		$html .= '<div class="okcts-place-address">' . esc_html( $addr ) . '</div>';

		if ( ! $has_real_address ) {
			return $html . '</div>';
		}

		$html .= '<div class="okcts-place-links">';

		if ( null !== $lat ) {
			$html .= '<a class="okcts-place-link" href="' . esc_url( sprintf( 'https://www.openstreetmap.org/?mlat=%s&mlon=%s#map=17/%s/%s', $lat, $lng, $lat, $lng ) ) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__( 'Map (OpenStreetMap)', 'oikode-ct-suite' ) . '</a>';
			$html .= '<a class="okcts-place-link okcts-place-route" href="' . esc_url( sprintf( 'https://www.openstreetmap.org/directions?to=%s%%2C%s', $lat, $lng ) ) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__( 'Plan route', 'oikode-ct-suite' ) . '</a>';
		} else {
			$html .= '<a class="okcts-place-link" href="' . esc_url( 'https://www.openstreetmap.org/search?query=' . rawurlencode( $addr ) ) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__( 'Map (OpenStreetMap)', 'oikode-ct-suite' ) . '</a>';
			$html .= '<a class="okcts-place-link okcts-place-route" href="' . esc_url( 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $addr ) ) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__( 'Plan route', 'oikode-ct-suite' ) . '</a>';
		}
		$html .= '</div>';

		if ( $show_map && null !== $lat ) {
			$d = 0.004;
			$bbox = sprintf( '%F%%2C%F%%2C%F%%2C%F', $lng - $d, $lat - $d, $lng + $d, $lat + $d );
			$html .= '<iframe class="okcts-place-map" loading="lazy" title="' . esc_attr__( 'Card', 'oikode-ct-suite' ) . '" src="'
				. esc_url( sprintf( 'https://www.openstreetmap.org/export/embed.html?bbox=%s&layer=mapnik&marker=%s%%2C%s', $bbox, $lat, $lng ) )
				. '"></iframe>';
		}

		return $html . '</div>';
	}

	/**
	 * Begrenzt CSS-Regeln auf einen Scope-Selektor.
	 * Selektoren werden mit „.scope " prefixiert (Komma-Gruppen einzeln),
	 * @media/@supports-Blöcke bleibenfunktionsfähig.
	 */
	private static function scope_css( string $css, string $scope ): string {
		$out     = '';
		$sel     = '';
		$stack   = [];
		$expect  = true;
		$length  = strlen( $css );

		for ( $i = 0; $i < $length; $i++ ) {
			$c = $css[ $i ];
			if ( $expect ) {
				if ( '{' === $c ) {
					$s      = trim( $sel );
					$sel    = '';
					$is_at  = str_starts_with( $s, '@' );
					$stack[] = $is_at;
					if ( $is_at ) {
						$out .= $s . '{';
					} else {
						$parts = array_filter( array_map( 'trim', explode( ',', $s ) ) );
						$out  .= implode( ', ', array_map( fn( $p ) => $scope . ' ' . $p, $parts ) ) . '{';
						$expect = false;
					}
				} elseif ( '}' === $c ) {
					$out    .= $c;
					array_pop( $stack );
					$sel     = '';
					$expect  = empty( $stack ) || true === end( $stack );
				} else {
					$sel .= $c;
				}
			} else {
				if ( '{' === $c ) {
					$stack[] = false;
					$out     .= $c;
				} elseif ( '}' === $c ) {
					array_pop( $stack );
					$out    .= $c;
					$expect  = empty( $stack ) || true === end( $stack );
				} else {
					$out .= $c;
				}
			}
		}
		return $out . $sel;
	}

	/**
	 * Beschreibungs-Quelle eines Termins auflösen (info_source-Attribut).
	 * appointment (Default) = nur Kalender-Termin-Beschreibung;
	 * event = nur CT-Event-Beschreibung; both = beide (Event zuerst,
	 * Dubletten entfernt); auto = Event falls vorhanden, sonst Termin.
	 *
	 * @return array<int,string> Beschreibungs-Teile in Ausgabereihenfolge
	 */
	private static function event_info_parts( object $event, string $source ): array {
		$appt = trim( (string) ( $event->appointment_description ?? '' ) );
		$ev   = trim( (string) ( $event->event_description ?? '' ) );
		switch ( $source ) {
			case 'event':
				return '' !== $ev ? [ $ev ] : [];
			case 'both':
				return array_values( array_unique( array_filter( [ $ev, $appt ] ) ) );
			case 'auto':
				if ( '' !== $ev ) {
					return [ $ev ];
				}
				return '' !== $appt ? [ $appt ] : [];
			default:
				return '' !== $appt ? [ $appt ] : [];
		}
	}

	/**
	 * Kommaseparierte Muster-Liste für only/exclude normalisieren.
	 *
	 * @return array<int,string>
	 */
	private static function agenda_patterns( string $raw ): array {
		return array_values( array_filter( array_map( 'trim', explode( ',', $raw ) ), fn( $p ) => '' !== $p ) );
	}

	/**
	 * Titel gegen Muster prüfen (case-insensitiv, ODER-Logik: ein Treffer
	 * reicht). Muster ohne „*" wirken als Teilstring-Suche („predigt"
	 * trifft auch „Predigttext: Johannes 3"); mit „*" als Platzhalter
	 * wird exakt auf das Muster geprüft („predigt* – *" etc.).
	 *
	 * @param array<int,string> $patterns
	 */
	private static function agenda_title_matches( string $title, array $patterns ): bool {
		$title = trim( $title );
		foreach ( $patterns as $pattern ) {
			if ( str_contains( $pattern, '*' ) ) {
				$regex = '#^' . str_replace( '\\*', '.*', preg_quote( $pattern, '#' ) ) . '$#iu';
				if ( preg_match( $regex, $title ) ) {
					return true;
				}
			} elseif ( mb_stripos( $title, $pattern ) !== false ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Globale Freigabeliste abschnittsweise anwenden: Ein Header, dessen
	 * Titel matcht, gibt den ganzen Abschnitt bis zum nächsten Header frei
	 * (z. B. „Predigt" → auch „Thema: …"). Einträge vor dem ersten Header
	 * oder ohne passenden Abschnitt werden einzeln gematcht.
	 *
	 * @param array<int,object>  $items
	 * @param array<int,string>  $patterns
	 * @return array<int,object>
	 */
	private static function agenda_filter_by_include( array $items, array $patterns ): array {
		$out         = [];
		$section_ok  = false;
		foreach ( $items as $it ) {
			if ( 'header' === (string) $it->type ) {
				$section_ok = self::agenda_title_matches( (string) $it->title, $patterns );
				if ( $section_ok ) {
					$out[] = $it;
				}
				continue;
			}
			// Leere Textzeilen ohne Titel und Notiz erzeugen nur Rauschen.
			if ( '' === trim( (string) $it->title ) && '' === trim( (string) ( $it->note ?? '' ) ) ) {
				continue;
			}
			if ( $section_ok || self::agenda_title_matches( (string) $it->title, $patterns ) ) {
				$out[] = $it;
			}
		}
		return $out;
	}

	/**
	 * [okcts_agenda event="0" calendar="" show_times="1" show_songs="1"]
	 *
	 * Gottesdienst-Ablauf (Agenda) eines Termins. Ohne event-Attribut
	 * wird der nächste kommende Termin mit Agenda verwendet.
	 * Enthält bewusst keine Personendaten (Sichtbarkeitskonzept).
	 *
	 * Ausschnitte per types/only/exclude, z. B. nur der Predigttext:
	 * [okcts_agenda only="Predigt*" types="text"]
	 */
	public function agenda( array $atts = [] ): string {
		$atts = shortcode_atts( [
			'event'         => 0,    // lokale Termin-ID (okct_events.id), 0 = nächster mit Agenda
			'calendar'      => '',   // Kalenderfilter bei automatischer Wahl
			'show_title'    => '1',  // Kopfzeile mit Titel + Datum
			'title'         => '',   // eigener Titel statt Termin-Titel
			'show_times'    => '1',
			'show_songs'    => '1',  // Lieder hervorheben
			'show_before'   => '0',  // Vor dem Gottesdienst (Probe etc.) anzeigen
			'show_note'     => '1',  // Notizen der Einträge
			'show_headers'  => '1',  // Zwischenüberschriften (header-Items)
			'types'         => '',   // nur diese Item-Typen (header,text,song – kommasepariert)
			'only'          => '',   // nur Items, deren Titel auf ein Muster passt (z. B. "Predigt*,Lesung*")
			'exclude'       => '',   // Items mit passendem Titel ausblenden (z. B. "Musikprobe,Zeit:*")
			'global_filter' => '1',  // globale Freigabeliste anwenden ("0" = umgehen, für interne Seiten)
			'show_song_details' => '0', // Autor/Copyright/CCLI unter dem Liedtitel
			'show_duration' => '0',  // Dauer der Einträge (sofern in CT gepflegt)
			'class'         => '',
		], $atts, 'okcts_agenda' );

		// Modul aus (Einstellungen → Module): keine Ausgabe – gilt auch für
		// Block und Builder-Widgets (die rendern über diesen Shortcode).
		if ( empty( \Oikode\CtSuite\Api\Connection::instance()->settings()['agenda_enabled'] ) ) {
			return '';
		}

		$repo     = new AgendasRepository();
		$event_id = (int) $atts['event'];

		if ( $event_id > 0 ) {
			$data  = $repo->get_for_local_event( $event_id );
			$event = ( new EventsRepository() )->get_by_id( $event_id );
		} else {
			$calendar_ids = array_filter( array_map( 'trim', explode( ',', (string) $atts['calendar'] ) ) );
			$event        = $repo->next_event_with_agenda( $calendar_ids );
			$data         = $event ? $repo->get_for_local_event( (int) $event->id ) : null;
		}

		if ( ! $data || empty( $data['items'] ) || ! $event ) {
			return '';
		}

		$items = $data['items'];
		if ( '1' !== (string) $atts['show_before'] ) {
			$items = array_values( array_filter( $items, fn( $it ) => ! (int) $it->is_before_event ) );
		}

		// Inhaltsfilter: nur Ausschnitte der Agenda zeigen (z. B. nur den
		// Predigttext oder nur die Lieder). Gefiltert wird bewusst bei der
		// Ausgabe, nicht beim Sync – so kann dieselbe synchronisierte Agenda
		// an verschiedenen Stellen unterschiedlich beschnitten werden.
		$types = array_filter( array_map( 'trim', explode( ',', strtolower( (string) ( $atts['types'] ?? '' ) ) ) ) );
		if ( $types ) {
			$items = array_values( array_filter( $items, fn( $it ) => in_array( strtolower( (string) $it->type ), $types, true ) ) );
		}
		$only = self::agenda_patterns( (string) ( $atts['only'] ?? '' ) );
		if ( $only ) {
			$items = array_values( array_filter( $items, fn( $it ) => self::agenda_title_matches( (string) $it->title, $only ) ) );
		}
		// Globale Freigabeliste (Kalender & Termine ▸ Ablauf ▸ Konfiguration):
		// Ist sie gesetzt, bilden ihre Einträge die harte Obergrenze – nur sie
		// können erscheinen. Ausnahme: global_filter="0" (interne Seiten).
		if ( '0' !== (string) ( $atts['global_filter'] ?? '1' ) ) {
			$global_include = self::agenda_patterns( (string) \Oikode\CtSuite\Api\Connection::instance()->get( 'agenda_include', '' ) );
			if ( $global_include ) {
				$items = self::agenda_filter_by_include( $items, $global_include );
			}
		}

		$exclude = self::agenda_patterns( (string) ( $atts['exclude'] ?? '' ) );
		if ( $exclude ) {
			$items = array_values( array_filter( $items, fn( $it ) => ! self::agenda_title_matches( (string) $it->title, $exclude ) ) );
		}

		if ( empty( $items ) ) {
			return '';
		}

		wp_enqueue_style(
			'ok-ctsuite-frontend',
			OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',
			[],
			(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css' )
		);

		$show_times   = '1' === (string) $atts['show_times'];
		$show_songs   = '1' === (string) $atts['show_songs'];
		$show_note    = '1' === (string) $atts['show_note'];
		$show_headers = '1' === (string) $atts['show_headers'];
		$show_title   = '1' === (string) $atts['show_title'];
		$show_song_details = '1' === (string) $atts['show_song_details'];
		$show_duration     = '1' === (string) $atts['show_duration'];

		// Lied-Stammdaten für show_song_details gebündelt laden (ein Query).
		$song_details_map = [];
		if ( $show_song_details ) {
			$song_ids = array_unique( array_filter( array_map( fn( $it ) => (int) ( $it->song_id ?? 0 ), $items ) ) );
			if ( $song_ids ) {
				global $wpdb;
				foreach ( $wpdb->get_results( 'SELECT * FROM ' . $wpdb->prefix . 'okct_songs WHERE song_id IN (' . implode( ',', array_map( 'intval', $song_ids ) ) . ')' ) as $ok_song_row ) { // phpcs:ignore
					$song_details_map[ (int) $ok_song_row->song_id ] = $ok_song_row;
				}
			}
		}

		$wrapper = trim( 'okcts-agenda-wrapper ' . sanitize_html_class( (string) $atts['class'] ) );

		$out = '<div class="' . esc_attr( $wrapper ) . '">';

		if ( $show_title ) {
			$custom = trim( (string) $atts['title'] );
			$label  = '' !== $custom ? $custom : (string) $event->title;
			$out   .= '<div class="okcts-agenda-head">';
			$out   .= '<h3 class="okcts-agenda-title">' . esc_html( $label ) . '</h3>';
			if ( '' !== (string) $event->start_datetime ) {
				$out .= '<div class="okcts-agenda-date">' . esc_html( Time::weekday( (string) $event->start_datetime ) . ', ' . Time::format( (string) $event->start_datetime, 'date' ) . ' · ' . Time::format( (string) $event->start_datetime, 'time' ) ) . '</div>';
			}
			$out .= '</div>';
		}

		$out .= '<ol class="okcts-agenda-list">'
			. self::render_agenda_items_html( $items, $show_times, $show_songs, $show_note, $show_headers, $show_song_details, $show_duration, $song_details_map )
			. '</ol></div>';

		return $out;
	}

	/**
	 * Listeneinträge (<li>) einer Agenda – gemeinsames Markup für den
	 * [okcts_agenda]-Shortcode und die Agenda-Sektion im Event-Detail-Modal.
	 */
	private static function render_agenda_items_html( array $items, bool $show_times, bool $show_songs, bool $show_note, bool $show_headers, bool $show_song_details = false, bool $show_duration = false, array $song_details_map = [] ): string {
		$out = '';
		foreach ( $items as $item ) {
			$type  = (string) $item->type;
			$title = trim( (string) $item->title );

			if ( 'header' === $type ) {
				if ( $show_headers && '' !== $title ) {
					$out .= '<li class="okcts-agenda-item okcts-agenda-header"><span class="okcts-agenda-header-text">' . esc_html( $title ) . '</span></li>';
				}
				continue;
			}

			$is_song = 'song' === $type;
			$classes = 'okcts-agenda-item okcts-agenda-' . $type;
			if ( $is_song && $show_songs ) {
				$classes .= ' okcts-agenda-is-song';
			}

			$out .= '<li class="' . esc_attr( $classes ) . '">';

			if ( $show_times && ! empty( $item->start_datetime ) ) {
				$out .= '<span class="okcts-agenda-time">' . esc_html( Time::format( (string) $item->start_datetime, 'time' ) ) . '</span>';
			}

			// duration liegt laut CT-API in Sekunden vor.
			if ( $show_duration && ! empty( $item->duration ) && (int) $item->duration > 0 ) {
				$out .= '<span class="okcts-agenda-duration">' . esc_html( (string) max( 1, (int) round( (int) $item->duration / 60 ) ) . ' Min.' ) . '</span>';
			}

			$out .= '<span class="okcts-agenda-body">';
			if ( $is_song && $show_songs ) {
				$out .= '<span class="okcts-agenda-song">';
				$out .= '<svg class="okcts-agenda-song-icon" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>';
				$out .= esc_html( '' !== $title ? $title : (string) $item->song_title );
				$out .= '</span>';

				// Stammdaten des Lieds: Autor · Copyright · CCLI (ein Query vorgeladen).
				if ( $show_song_details ) {
					$ok_song = $song_details_map[ (int) ( $item->song_id ?? 0 ) ] ?? null;
					if ( $ok_song ) {
						$ok_bits = array_filter( [
											trim( (string) ( $ok_song->author ?? '' ) ),
											trim( (string) ( $ok_song->copyright ?? '' ) ),
											! empty( $ok_song->ccli ) ? 'CCLI ' . trim( (string) $ok_song->ccli ) : '',
										] );
						if ( $ok_bits ) {
							$out .= '<span class="okcts-agenda-song-details">' . esc_html( implode( ' · ', $ok_bits ) ) . '</span>';
						}
					}
				}
			} elseif ( '' !== $title ) {
				$out .= '<span class="okcts-agenda-text">' . esc_html( $title ) . '</span>';
			}

			if ( $show_note && ! empty( $item->note ) ) {
				$out .= '<span class="okcts-agenda-note">' . esc_html( (string) $item->note ) . '</span>';
			}
			$out .= '</span>';

			$out .= '</li>';
		}
		return $out;
	}

	/**
	 * Agenda-Sektion für das Event-Detail-Modal: filtert Vor-dem-Termin-
	 * Einträge und wendet die globale Freigabeliste (agenda_include) als
	 * harte Obergrenze an. Rendert nichts, wenn keine sichtbaren Items.
	 */
	private static function render_detail_agenda( array $items ): string {
		$items = array_values( array_filter( $items, fn( $it ) => ! (int) ( $it->is_before_event ?? 0 ) ) );
		$global_include = self::agenda_patterns( (string) \Oikode\CtSuite\Api\Connection::instance()->get( 'agenda_include', '' ) );
		if ( $global_include ) {
			$items = self::agenda_filter_by_include( $items, $global_include );
		}
		if ( ! $items ) {
			return '';
		}
		return '<div class="okcts-detail-agenda"><h4 class="okcts-detail-agenda-title">'
			. esc_html__( 'Agenda', 'oikode-ct-suite' )
			. '</h4><ol class="okcts-agenda-list">'
			. self::render_agenda_items_html( $items, true, true, true, true )
			. '</ol></div>';
	}

	/**
	 * [okcts_groups ids="" layout="grid" columns="3" show_image="1" show_note="1" show_meeting="1"]
	 *
	 * Gruppenverzeichnis: die zur Anzeige freigegebenen Gruppen (Auswahl
	 * unter Kalender & Termine ▸ Gruppen). Enthält bewusst keine
	 * Mitgliederdaten (Sichtbarkeitskonzept). Bei in CT öffentlichen
	 * Gruppen erscheint ein Anmelde-Hinweis/Link.
	 */
	public function groups( array $atts = [] ): string {
		$atts = shortcode_atts( [
			'ids'          => '',   // kommaseparierte CT-Gruppen-IDs, leer = alle freigegebenen
			'layout'       => 'grid', // grid | list
			'columns'      => '3',  // 1-4 (nur grid)
			'show_image'   => '1',
			'show_note'    => '1',
			'note_chars'   => '160', // max. Zeichen der Beschreibung (0 = voll)
			'show_meeting' => '1',  // Treffzeit/Wochentag
			'show_leaders' => '0',  // Leiter/Kontaktpersonen (erfordert Personen-Sync in den Gruppen-Einstellungen)
			'class'        => '',
		], $atts, 'okcts_groups' );

		// Modul aus (Einstellungen → Module): keine Ausgabe – gilt auch für
		// Block und Builder-Widgets (die rendern über diesen Shortcode).
		if ( empty( \Oikode\CtSuite\Api\Connection::instance()->settings()['groups_enabled'] ) ) {
			return '';
		}

		$repo   = new GroupsRepository();
		$groups = $repo->selected();

		$ids = array_filter( array_map( 'absint', explode( ',', (string) $atts['ids'] ) ) );
		if ( $ids ) {
			$groups = array_values( array_filter( $groups, fn( $g ) => in_array( (int) $g->group_id, $ids, true ) ) );
		}

		if ( ! $groups ) {
			return '';
		}

		wp_enqueue_style(
			'ok-ctsuite-frontend',
			OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',
			[],
			(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css' )
		);

		$layout  = 'list' === strtolower( (string) $atts['layout'] ) ? 'list' : 'grid';
		$columns = max( 1, min( 4, (int) $atts['columns'] ) );
		$show_image   = '1' === (string) $atts['show_image'];
		$show_note    = '1' === (string) $atts['show_note'];
		$show_meeting = '1' === (string) $atts['show_meeting'];
		$show_leaders = '1' === (string) $atts['show_leaders'];
		$note_chars   = max( 0, (int) $atts['note_chars'] );

		$persons_repo = $show_leaders ? new \Oikode\CtSuite\Sync\GroupPersonsRepository() : null;

		$weekdays = [
			'0' => __( 'Sunday', 'oikode-ct-suite' ), '1' => __( 'Monday', 'oikode-ct-suite' ),
			'2' => __( 'Tuesday', 'oikode-ct-suite' ), '3' => __( 'Wednesday', 'oikode-ct-suite' ),
			'4' => __( 'Thursday', 'oikode-ct-suite' ), '5' => __( 'Friday', 'oikode-ct-suite' ),
			'6' => __( 'Saturday', 'oikode-ct-suite' ), '7' => __( 'Sunday', 'oikode-ct-suite' ),
		];

		$wrapper = trim( 'okcts-groups okcts-groups-' . $layout . ' ' . sanitize_html_class( (string) $atts['class'] ) );
		$out     = '<div class="' . esc_attr( $wrapper ) . '"' . ( 'grid' === $layout ? ' style="--okcts-groups-cols:' . $columns . ';"' : '' ) . '>';

		foreach ( $groups as $group ) {
			$out .= '<div class="okcts-group-card">';

			if ( $show_image && ! empty( $group->image_url ) ) {
				$out .= '<div class="okcts-group-image"><img src="' . esc_url( (string) $group->image_url ) . '" alt="' . esc_attr( (string) $group->name ) . '" loading="lazy"></div>';
			}

			$out .= '<div class="okcts-group-body">';
			$out .= '<h3 class="okcts-group-title">' . esc_html( (string) $group->name ) . '</h3>';

			if ( $show_meeting ) {
				$meeting_bits = array_filter( [
					null !== $group->weekday && '' !== (string) $group->weekday ? ( $weekdays[ (string) $group->weekday ] ?? (string) $group->weekday ) : '',
					trim( (string) ( $group->meeting_time ?? '' ) ),
				] );
				if ( $meeting_bits ) {
					$out .= '<div class="okcts-group-meeting">' . esc_html( implode( ' · ', $meeting_bits ) ) . '</div>';
				}
			}

			if ( $show_note && ! empty( $group->note ) ) {
				$plain = wp_strip_all_tags( (string) $group->note );
				$plain = $note_chars > 0 ? mb_strimwidth( $plain, 0, $note_chars, '…' ) : $plain;
				$out  .= '<p class="okcts-group-note">' . self::format_note( $plain ) . '</p>';
			}

			// Leiter/Kontaktpersonen: nur wenn explizit angefragt und synchronisiert.
			if ( $show_leaders && $persons_repo ) {
				$leaders = $persons_repo->for_group( (int) $group->group_id );
				if ( $leaders ) {
					$out .= '<div class="okcts-group-leaders"><span class="okcts-group-leaders-label">' . esc_html__( 'Leadership:', 'oikode-ct-suite' ) . '</span>';
					foreach ( $leaders as $leader ) {
						$out .= '<span class="okcts-group-leader">';
						$img_url = '';
						if ( ! empty( $leader->attachment_id ) ) {
							$img_url = (string) wp_get_attachment_image_url( (int) $leader->attachment_id, 'thumbnail' );
						}
						if ( ! $img_url && ! empty( $leader->image_url ) ) {
							$img_url = (string) $leader->image_url;
						}
						if ( $img_url ) {
							$out .= '<img class="okcts-group-leader-photo" src="' . esc_url( $img_url ) . '" alt="" loading="lazy">';
						}
						$out .= esc_html( (string) $leader->name ) . '</span>';
					}
					$out .= '</div>';
				}
			}

			// Anmeldung: nur bei in CT öffentlich freigeschalteten Gruppen.
			if ( ! empty( $group->is_public ) ) {
				$signup_label = ! empty( $group->sign_up_headline ) ? (string) $group->sign_up_headline : __( 'Log in', 'oikode-ct-suite' );
				if ( ! empty( $group->homepage_url ) ) {
					$out .= '<a class="okcts-group-signup" href="' . esc_url( (string) $group->homepage_url ) . '" target="_blank" rel="noopener">' . esc_html( $signup_label ) . '</a>';
				} else {
					$out .= '<span class="okcts-group-signup-hint">' . esc_html__( 'Login possible', 'oikode-ct-suite' ) . '</span>';
				}
			}

			$out .= '</div></div>';
		}

		$out .= '</div>';

		return $out;
	}

		/**

	 * [okcts_beitraege limit="6" layout="grid" style="card" columns="3"]

	 * Liste der importierten CT-Beiträge (CPT ct_beitrag). Der CPT bleibt

	 * auch bei deaktiviertem Modul öffentlich – Konsistenz mit dem

	 * Archiv unter /aktuelles/.

	 *

	 * Styles (Karten-Look): card | overlay | minimal.

	 * Layouts (Anordnung):  grid | list | carousel.

	 * Filter-Bar (GET):     filter="group,search,sort" – Parameter

	 * okcts_group / okcts_s / okcts_order; Pagination ?okcts_page=N.

	 */

	public function beitraege( array $atts = [] ): string {

		$atts = shortcode_atts( [

			'limit'             => '6',   // 0 = alle

			'layout'            => 'grid', // grid | list | carousel

			'style'             => 'card', // card | overlay | minimal

			'columns'           => '3',   // 1-4 (grid: Spalten, carousel: Karten pro Ansicht)

			'carousel_autoplay' => '0',   // Autoplay-Intervall in Sekunden (0 = aus)

			'group'             => '',    // CT-Gruppe: ID, ct-group-<id>-Slug oder Name (kommagetrennt), leer = alle

			'offset'            => '0',   // erste N Beiträge überspringen

			'order'             => 'newest', // newest | oldest

			'show_image'        => '1',

			'image_ratio'       => '16x9', // 16x9 | 4x3 | 1x1 | original

			'show_date'         => '1',

			'show_group'        => '1',   // CT-Gruppe in der Meta-Zeile

			'show_excerpt'      => '1',

			'excerpt_words'     => '25',  // 0 = kein Kürzen

			'read_more'         => '1',   // 0 = aus, sonst Label-Text

			'title_tag'         => 'h3',  // h2 | h3 | h4 | p

			'filter'            => '',    // kommagetrennt: group,search,sort

			'pagination'        => '0',   // 1 = nummerierte Pagination

			'heading'           => '',    // optionale Überschrift über der Liste

			'show_archive_link' => '0',   // „Alle Beiträge →" unter der Liste

			'empty_text'        => '',    // Text statt Standard-Empty-State

			'show_empty'        => '1',   // 0 = leere Ausgabe wenn keine Beiträge

			'color_mode'        => 'theme', // theme | group (Akzent = Gruppenfarbe)

			'color_primary'     => '',    // Akzentfarbe (Links, Chips)

			'radius'            => '',    // Eckenradius in px (0 = Standard)

			'gap'               => '',    // Abstand in px zwischen den Karten

			'class'             => '',

		], $atts, 'okcts_beitraege' );



		// Filter-Bar: aktivierte Felder lesen ihre GET-Parameter.

		$filter_fields = array_intersect( [ 'group', 'search', 'sort' ], array_filter( array_map( 'trim', explode( ',', strtolower( (string) $atts['filter'] ) ) ) ) );

		$f_group  = in_array( 'group', $filter_fields, true ) ? sanitize_text_field( (string) ( $_GET['okcts_group'] ?? '' ) ) : ''; // phpcs:ignore

		$f_search = in_array( 'search', $filter_fields, true ) ? sanitize_text_field( (string) ( $_GET['okcts_s'] ?? '' ) ) : ''; // phpcs:ignore

		$f_order  = in_array( 'sort', $filter_fields, true ) && 'oldest' === ( $_GET['okcts_order'] ?? '' ) ? 'oldest' : null; // phpcs:ignore



		$paged     = '1' === (string) $atts['pagination'] ? max( 1, (int) ( $_GET['okcts_page'] ?? 1 ) ) : 1; // phpcs:ignore

		$query     = self::beitraege_query( [

			'limit'  => (int) $atts['limit'],

			'group'  => '' !== $f_group ? $f_group : (string) $atts['group'],

			'order'  => $f_order ?? (string) $atts['order'],

			'search' => $f_search,

			'offset' => (int) $atts['offset'],

			'paged'  => $paged,

		] );

		$has_posts = $query->have_posts();



		if ( ! $has_posts && '1' !== (string) $atts['show_empty'] && ! $filter_fields ) {

			wp_reset_postdata();

			return '';

		}



		wp_enqueue_style(

			'ok-ctsuite-frontend',

			OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',

			[],

			(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css' )

		);



		$layout  = in_array( strtolower( (string) $atts['layout'] ), [ 'list', 'carousel' ], true )

			? strtolower( (string) $atts['layout'] ) : 'grid';

		$style   = in_array( strtolower( (string) $atts['style'] ), [ 'overlay', 'minimal' ], true )

			? strtolower( (string) $atts['style'] ) : 'card';

		$columns = max( 1, min( 4, (int) $atts['columns'] ) );



		$read_more = trim( (string) $atts['read_more'] );

		$read_more = '0' === $read_more ? '' : ( '1' === $read_more ? __( 'Read more', 'oikode-ct-suite' ) : $read_more );



		$opts = [

			'style'         => $style,

			'variant'       => 'list' === $layout ? 'list' : '',

			'show_image'    => '1' === (string) $atts['show_image'] && 'minimal' !== $style,

			'image_ratio'   => (string) $atts['image_ratio'],

			'show_date'     => '1' === (string) $atts['show_date'],

			'show_group'    => '1' === (string) $atts['show_group'],

			'show_excerpt'  => '1' === (string) $atts['show_excerpt'],

			'excerpt_words' => max( 0, (int) $atts['excerpt_words'] ),

			'read_more'     => $read_more,

			'title_tag'     => (string) $atts['title_tag'],

			'color_mode'    => 'group' === strtolower( (string) $atts['color_mode'] ) ? 'group' : 'theme',

		];



		// Design-Optionen → CSS-Variablen auf dem Wrapper.

		$css_vars = [];

		if ( 'grid' === $layout ) {

			$css_vars['--okcts-bp-cols'] = (string) $columns;

		}

		if ( 'carousel' === $layout ) {

			$css_vars['--okcts-per-view'] = (string) $columns;

		}

		$primary = sanitize_hex_color( (string) $atts['color_primary'] );

		if ( $primary ) {

			$css_vars['--okcts-accent'] = $primary;

		}

		$radius_px = (int) $atts['radius'];

		if ( $radius_px > 0 ) {

			$css_vars['--okcts-radius'] = min( 40, $radius_px ) . 'px';

		}

		$gap_px = (int) $atts['gap'];

		if ( $gap_px > 0 ) {

			$css_vars['--okcts-bp-gap'] = min( 80, $gap_px ) . 'px';

		}

		$style_attr = $css_vars ? ' style="' . esc_attr( implode( ';', array_map( fn( $k, $v ) => "$k:$v", array_keys( $css_vars ), $css_vars ) ) ) . '"' : '';



		$out = '<div class="okcts-beitraege-wrap ' . esc_attr( sanitize_html_class( (string) $atts['class'] ) ) . '">';



		$heading = trim( (string) $atts['heading'] );

		if ( '' !== $heading ) {

			$out .= '<h2 class="okcts-beitraege-heading">' . esc_html( $heading ) . '</h2>';

		}



		if ( $filter_fields ) {

			$out .= self::beitraege_filter_bar( $filter_fields, [

				'group'  => '' !== $f_group ? $f_group : (string) $atts['group'],

				'search' => $f_search,

				'order'  => $f_order ?? (string) $atts['order'],

			] );

		}



		if ( ! $has_posts ) {

			$empty = trim( (string) $atts['empty_text'] );

			$out  .= '<p class="okcts-beitraege-empty">' . esc_html( '' !== $empty ? $empty : __( 'No posts found.', 'oikode-ct-suite' ) ) . '</p></div>';

			wp_reset_postdata();

			return $out;

		}



		if ( 'carousel' === $layout ) {

			$autoplay = max( 0, min( 60, (int) $atts['carousel_autoplay'] ) );

			$out     .= '<div class="okcts-beitraege okcts-beitraege-carousel okcts-carousel okcts-bp-' . esc_attr( $style ) . '"' . $style_attr

				. ( $autoplay > 0 ? ' data-okcts-autoplay="' . $autoplay . '"' : '' )

				. ' role="region" aria-roledescription="carousel" tabindex="0">';

			$out     .= '<div class="okcts-carousel-viewport"><div class="okcts-carousel-track">';

			foreach ( $query->posts as $beitrag ) {

				$out .= '<div class="okcts-carousel-slide" role="group" aria-roledescription="slide">'

					. self::render_beitrag_card( $beitrag, $opts )

					. '</div>';

			}

			$out   .= '</div></div>';

			$arrow  = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="%s"/></svg>';

			$out   .= '<button type="button" class="okcts-carousel-btn okcts-carousel-prev" aria-label="' . esc_attr__( 'Previous', 'oikode-ct-suite' ) . '">' . sprintf( $arrow, '15 18 9 12 15 6' ) . '</button>';

			$out   .= '<button type="button" class="okcts-carousel-btn okcts-carousel-next" aria-label="' . esc_attr__( 'Next', 'oikode-ct-suite' ) . '">' . sprintf( $arrow, '9 18 15 12 9 6' ) . '</button>';

			$out   .= '<div class="okcts-carousel-dots" hidden></div>';

			$out   .= '</div>';



			foreach ( [ 'ok-ctsuite-carousel' ] as $h ) {

				wp_enqueue_style( $h, OKCTS_URL . 'assets/css/' . $h . '.css', [], (string) filemtime( OKCTS_DIR . 'assets/css/' . $h . '.css' ) );

				wp_enqueue_script( $h, OKCTS_URL . 'assets/js/' . $h . '.js', [], (string) filemtime( OKCTS_DIR . 'assets/js/' . $h . '.js' ), true );

			}

		} else {

			$out .= '<div class="okcts-beitraege okcts-beitraege-' . esc_attr( $layout ) . ' okcts-bp-' . esc_attr( $style ) . '"' . $style_attr . '>';

			foreach ( $query->posts as $beitrag ) {

				$out .= self::render_beitrag_card( $beitrag, $opts );

			}

			$out .= '</div>';

		}



		if ( '1' === (string) $atts['pagination'] && $query->max_num_pages > 1 ) {

			$out .= self::beitraege_pagination( $paged, (int) $query->max_num_pages );

		}



		if ( '1' === (string) $atts['show_archive_link'] ) {

			$archive = (string) get_post_type_archive_link( \Oikode\CtSuite\Sync\PostSync::CPT );

			if ( '' !== $archive ) {

				$out .= '<p class="okcts-beitraege-archivelink"><a href="' . esc_url( $archive ) . '">' . esc_html__( 'All posts', 'oikode-ct-suite' ) . ' →</a></p>';

			}

		}



		$out .= '</div>';

		wp_reset_postdata();

		return $out;

	}



	/**

	 * [okcts_beitrag id="0" group="ct-group-12"] – einzelner Beitrag als

	 * große Teaser-Karte (Bild links, Inhalt rechts). id=0 → neuester

	 * Beitrag (optional gruppengefiltert).

	 */

	public function beitrag( array $atts = [] ): string {

		$atts = shortcode_atts( [

			'id'            => '0',   // Beitrags-ID; 0 = neuester

			'group'         => '',    // bei id=0: auf Gruppe(n) begrenzen

			'style'         => 'card', // card | overlay

			'image_ratio'   => 'original', // 16x9 | 4x3 | 1x1 | original

			'show_date'     => '1',

			'show_group'    => '1',

			'show_excerpt'  => '1',

			'excerpt_words' => '40',

			'read_more'     => '1',

			'title_tag'     => 'h2',

			'color_mode'    => 'theme',

			'color_primary' => '',

			'radius'        => '',

			'class'         => '',

		], $atts, 'okcts_beitrag' );



		$id = (int) $atts['id'];

		if ( $id > 0 ) {

			$post = get_post( $id );

			if ( ! $post || \Oikode\CtSuite\Sync\PostSync::CPT !== $post->post_type || 'publish' !== $post->post_status ) {

				return '';

			}

		} else {

			$query = self::beitraege_query( [ 'limit' => 1, 'group' => (string) $atts['group'] ] );

			$post  = $query->have_posts() ? $query->posts[0] : null;

			wp_reset_postdata();

			if ( ! $post ) {

				return '';

			}

		}



		wp_enqueue_style(

			'ok-ctsuite-frontend',

			OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',

			[],

			(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css' )

		);



		$read_more = trim( (string) $atts['read_more'] );

		$read_more = '0' === $read_more ? '' : ( '1' === $read_more ? __( 'Read more', 'oikode-ct-suite' ) : $read_more );



		$style = 'overlay' === strtolower( (string) $atts['style'] ) ? 'overlay' : 'card';

		$card  = self::render_beitrag_card( $post, [

			'style'         => $style,

			'variant'       => 'single',

			'show_image'    => true,

			'image_ratio'   => (string) $atts['image_ratio'],

			'show_date'     => '1' === (string) $atts['show_date'],

			'show_group'    => '1' === (string) $atts['show_group'],

			'show_excerpt'  => '1' === (string) $atts['show_excerpt'],

			'excerpt_words' => max( 0, (int) $atts['excerpt_words'] ),

			'read_more'     => $read_more,

			'title_tag'     => (string) $atts['title_tag'],

			'color_mode'    => 'group' === strtolower( (string) $atts['color_mode'] ) ? 'group' : 'theme',

		] );



		$css_vars = [];

		$primary  = sanitize_hex_color( (string) $atts['color_primary'] );

		if ( $primary ) {

			$css_vars['--okcts-accent'] = $primary;

		}

		$radius_px = (int) $atts['radius'];

		if ( $radius_px > 0 ) {

			$css_vars['--okcts-radius'] = min( 40, $radius_px ) . 'px';

		}

		$style_attr = $css_vars ? ' style="' . esc_attr( implode( ';', array_map( fn( $k, $v ) => "$k:$v", array_keys( $css_vars ), $css_vars ) ) ) . '"' : '';



		return '<div class="okcts-beitrag-wrap okcts-bp-' . esc_attr( $style ) . ' ' . esc_attr( sanitize_html_class( (string) $atts['class'] ) ) . '"' . $style_attr . '>' . $card . '</div>';

	}



	/**

	 * Basis-Query für Beitrags-Views.

	 *

	 * @param array{limit?:int,group?:string,order?:string,search?:string,offset?:int,paged?:int} $args

	 */

	public static function beitraege_query( array $args = [] ): \WP_Query {

		$group    = trim( (string) ( $args['group'] ?? '' ) );

		$search   = trim( (string) ( $args['search'] ?? '' ) );

		$limit    = (int) ( $args['limit'] ?? 6 );

		$offset   = max( 0, (int) ( $args['offset'] ?? 0 ) );

		$paged    = max( 1, (int) ( $args['paged'] ?? 1 ) );

		$paginate = $paged > 1 || ! empty( $args['paged'] );



		$query_args = [

			'post_type'      => \Oikode\CtSuite\Sync\PostSync::CPT,

			'post_status'    => 'publish',

			'posts_per_page' => $limit > 0 ? min( 100, $limit ) : -1,

			'orderby'        => 'date',

			'order'          => 'oldest' === strtolower( (string) ( $args['order'] ?? 'newest' ) ) ? 'ASC' : 'DESC',

			'no_found_rows'  => ! $paginate,

		];

		// WP_Query ignoriert offset bei posts_per_page=-1 → dort manuell slicen.

		if ( $offset > 0 && $limit > 0 ) {

			$query_args['offset'] = ( $paged - 1 ) * $limit + $offset;

		}

		if ( $paginate && $limit > 0 ) {

			$query_args['paged'] = $paged;

		}

		if ( '' !== $group ) {

			// Gruppen-Referenzen flexibel auflösen: CT-ID ("1111" / "CT #1111"),
			// Term-Slug ("ct-group-1111") oder Gruppenname.
			$slugs = [];

			$names = [];

			foreach ( array_filter( array_map( 'trim', explode( ',', $group ) ) ) as $token ) {

				if ( preg_match( '/^ct-group-\d+$/', $token ) ) {

					$slugs[] = $token;

				} elseif ( preg_match( '/(\d+)/', $token, $m ) ) {

					$slugs[] = 'ct-group-' . (int) $m[1];

				} else {

					$names[] = $token;

					$slugs[] = sanitize_title( $token );

				}

			}

			$tax = [ 'relation' => 'OR' ];

			if ( $slugs ) {

				$tax[] = [ 'taxonomy' => \Oikode\CtSuite\Sync\PostSync::TAX, 'field' => 'slug', 'terms' => $slugs ];

			}

			if ( $names ) {

				$tax[] = [ 'taxonomy' => \Oikode\CtSuite\Sync\PostSync::TAX, 'field' => 'name', 'terms' => $names ];

			}

			$query_args['tax_query'] = $tax;

		}

		if ( '' !== $search ) {

			$query_args['s'] = $search;

		}

		$query = new \WP_Query( $query_args );



		if ( $offset > 0 && $limit <= 0 && $query->posts ) {

			$query->posts = array_slice( $query->posts, $offset );

			$query->post_count = count( $query->posts );

		}

		return $query;

	}



	/**

	 * Eine Beitrags-Karte – wird vom Shortcode/Block UND vom Archiv-

	 * Template (templates/archive-ct_beitrag.php) verwendet.

	 *

	 * Styles: card (Bild oben) | overlay (Text auf Bild mit Gradient) |

	 * minimal (ohne Bild). Varianten: '' (Standard) | 'list' | 'single'.

	 *

	 * @param array<string,mixed> $opts

	 */

	public static function render_beitrag_card( \WP_Post $beitrag, array $opts = [] ): string {

		$opts = array_merge( [

			'style'         => 'card',

			'variant'       => '',

			'show_image'    => true,

			'image_ratio'   => '16x9',

			'show_date'     => true,

			'show_group'    => true,

			'show_excerpt'  => true,

			'excerpt_words' => 25,

			'read_more'     => '',

			'title_tag'     => 'h3',

			'color_mode'    => 'theme',

		], $opts );



		$url   = (string) get_permalink( $beitrag );

		$title = (string) get_the_title( $beitrag );

		$group = self::beitrag_group_meta( $beitrag );



		$classes = 'okcts-bc okcts-bc-' . (string) $opts['style'];

		if ( '' !== (string) $opts['variant'] ) {

			$classes .= ' okcts-bc-' . (string) $opts['variant'];

		}

		if ( $group['color'] && 'group' === $opts['color_mode'] ) {

			$classes .= ' okcts-bc-groupcolor';

		}



		$style_attr = '';

		if ( $group['color'] ) {

			$style_attr = ' style="--okcts-bgroup:' . esc_attr( $group['color'] ) . '"';

		}



		$out = '<article class="' . esc_attr( $classes ) . '"' . $style_attr . '>';



		// Bild (+ Gruppen-Chip auf dem Bild).

		$thumb = $opts['show_image'] ? (string) get_the_post_thumbnail( $beitrag, 'single' === $opts['variant'] ? 'large' : 'medium_large', [ 'loading' => 'lazy' ] ) : '';

		$ratio = in_array( (string) $opts['image_ratio'], [ '16x9', '4x3', '1x1' ], true ) ? ' okcts-ratio-' . (string) $opts['image_ratio'] : '';

		if ( '' !== $thumb || 'overlay' === $opts['style'] ) {

			$out .= '<a class="okcts-bc-media' . esc_attr( $ratio ) . '" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">';

			if ( '' !== $thumb ) {

				$out .= $thumb;

			}

			if ( $opts['show_group'] && '' !== $group['name'] ) {

				$out .= '<span class="okcts-bc-chip">' . esc_html( $group['name'] ) . '</span>';

			}

			$out .= '</a>';

		}



		$out .= '<div class="okcts-bc-body">';



		// Meta-Zeile mit Icons (Datum · Gruppe).

		$meta = [];

		if ( $opts['show_date'] ) {

			$meta[] = '<span class="okcts-bc-meta-item"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>'

				. '<time datetime="' . esc_attr( get_the_date( 'c', $beitrag ) ) . '">' . esc_html( get_the_date( '', $beitrag ) ) . '</time></span>';

		}

		if ( $opts['show_group'] && '' !== $group['name'] && '' === $thumb && 'overlay' !== $opts['style'] ) {

			// Gruppe nur hier zeigen, wenn sie nicht schon als Chip auf dem Bild sitzt.

			$meta[] = '<span class="okcts-bc-meta-item okcts-bc-meta-group"><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>'

				. esc_html( $group['name'] ) . '</span>';

		}

		if ( $meta ) {

			$out .= '<div class="okcts-bc-meta">' . implode( '', $meta ) . '</div>';

		}



		$tag  = in_array( strtolower( (string) $opts['title_tag'] ), [ 'h2', 'h3', 'h4' ], true ) ? strtolower( (string) $opts['title_tag'] ) : 'h3';

		$out .= '<' . $tag . ' class="okcts-bc-title"><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a></' . $tag . '>';



		if ( $opts['show_excerpt'] ) {

			$text = self::beitrag_excerpt( $beitrag, (int) $opts['excerpt_words'] );

			if ( '' !== $text ) {

				$out .= '<p class="okcts-bc-excerpt">' . esc_html( $text ) . '</p>';

			}

		}



		if ( '' !== (string) $opts['read_more'] ) {

			$out .= '<a class="okcts-bc-more" href="' . esc_url( $url ) . '">' . esc_html( (string) $opts['read_more'] )

				. ' <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>';

		}



		$out .= '</div></article>';

		return $out;

	}



	/**

	 * Excerpt: manueller Auszug oder gekürzter Content.

	 */

	private static function beitrag_excerpt( \WP_Post $beitrag, int $words ): string {

		$text = trim( (string) $beitrag->post_excerpt );

		if ( '' !== $text ) {

			return $text;

		}

		return wp_trim_words( wp_strip_all_tags( (string) $beitrag->post_content ), $words > 0 ? $words : 200, '…' );

	}



	/**

	 * Gruppen-Meta des Beitrags: [name, slug, color(Hex|null)].

	 *

	 * @return array{name:string,slug:string,color:?string}

	 */

	public static function beitrag_group_meta( \WP_Post $beitrag ): array {

		$terms = get_the_terms( $beitrag, \Oikode\CtSuite\Sync\PostSync::TAX );

		if ( ! $terms || is_wp_error( $terms ) ) {

			return [ 'name' => '', 'slug' => '', 'color' => null ];

		}

		$slug  = (string) $terms[0]->slug;

		$gid   = (int) substr( $slug, strlen( 'ct-group-' ) );

		$color = $gid ? ( new \Oikode\CtSuite\Sync\GroupsRepository() )->color_for_group( $gid ) : null;

		return [ 'name' => (string) $terms[0]->name, 'slug' => $slug, 'color' => $color ];

	}



	/**

	 * Filter-Bar (GET-Formular): Gruppen-Dropdown, Suche, Sortierung.

	 * Auto-Submit bei Änderung; okcts_page wird zurückgesetzt.

	 *

	 * @param array<int,string>               $fields  group|search|sort

	 * @param array{group:string,search:string,order:string} $current

	 */

	private static function beitraege_filter_bar( array $fields, array $current ): string {

		$out = '<form class="okcts-beitrag-filter" method="get" action="">';



		// Bestehende GET-Parameter erhalten (Seite/Slug etc.), eigene + Seite überschreiben.

		foreach ( (array) $_GET as $k => $v ) { // phpcs:ignore

			$k = (string) $k;

			if ( in_array( $k, [ 'okcts_group', 'okcts_s', 'okcts_order', 'okcts_page' ], true ) || ! is_scalar( $v ) ) {

				continue;

			}

			$out .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';

		}



		if ( in_array( 'group', $fields, true ) ) {

			$terms = get_terms( [ 'taxonomy' => \Oikode\CtSuite\Sync\PostSync::TAX, 'hide_empty' => true ] );

			$out  .= '<label class="okcts-bf-field"><span class="screen-reader-text">' . esc_html__( 'Group', 'oikode-ct-suite' ) . '</span>'

				. '<select name="okcts_group" onchange="this.form.submit()">'

				. '<option value="">' . esc_html__( 'All groups', 'oikode-ct-suite' ) . '</option>';

			foreach ( (array) $terms as $t ) {

				if ( $t instanceof \WP_Term ) {

					$out .= '<option value="' . esc_attr( $t->slug ) . '"' . selected( $current['group'], $t->slug, false ) . '>' . esc_html( $t->name ) . '</option>';

				}

			}

			$out .= '</select></label>';

		}



		if ( in_array( 'search', $fields, true ) ) {

			$out .= '<label class="okcts-bf-field okcts-bf-search"><span class="screen-reader-text">' . esc_html__( 'Search', 'oikode-ct-suite' ) . '</span>'

				. '<input type="search" name="okcts_s" value="' . esc_attr( $current['search'] ) . '" placeholder="' . esc_attr__( 'Search…', 'oikode-ct-suite' ) . '">'

				. '</label>';

		}



		if ( in_array( 'sort', $fields, true ) ) {

			$out .= '<label class="okcts-bf-field"><span class="screen-reader-text">' . esc_html__( 'Sorting', 'oikode-ct-suite' ) . '</span>'

				. '<select name="okcts_order" onchange="this.form.submit()">'

				. '<option value="newest"' . selected( $current['order'], 'newest', false ) . '>' . esc_html__( 'Newest first', 'oikode-ct-suite' ) . '</option>'

				. '<option value="oldest"' . selected( $current['order'], 'oldest', false ) . '>' . esc_html__( 'Oldest first', 'oikode-ct-suite' ) . '</option>'

				. '</select></label>';

		}



		$out .= '<button type="submit" class="okcts-bf-submit">' . esc_html__( 'Apply', 'oikode-ct-suite' ) . '</button>';

		$out .= '</form>';

		return $out;

	}



	/** Nummerierte Pagination über ?okcts_page=N (kollidiert nicht mit WP-Pagination). */

	private static function beitraege_pagination( int $page, int $pages ): string {

		$links = paginate_links( [

			'base'      => add_query_arg( 'okcts_page', '%#%' ),

			'format'    => '',

			'current'   => max( 1, $page ),

			'total'     => $pages,

			'type'      => 'array',

			'prev_text' => '‹',

			'next_text' => '›',

		] );

		if ( ! $links ) {

			return '';

		}

		return '<nav class="okcts-beitraege-pagination" aria-label="' . esc_attr__( 'Posts pages', 'oikode-ct-suite' ) . '">'

			. implode( '', array_map( static fn( $l ) => '<span class="okcts-page-item">' . $l . '</span>', $links ) )

			. '</nav>';

	}



	/** Gruppenfarbe (CT information.color → Hex) des Beitrags, null wenn unbekannt. */

	private static function beitrag_group_color( \WP_Post $beitrag ): ?string {

		return self::beitrag_group_meta( $beitrag )['color'];

	}

	/**
	 * CT-Gruppennotiz → HTML. Markdown-artige Syntax aus ChurchTools:
	 * **fett**, *kursiv*, ~~durchgestrichen~~, [Text](https://…), -/*-Listen, \ bzw. \n als Umbruch.
	 */
	private static function format_note( string $plain ): string {
		$html = esc_html( $plain );
		$html = preg_replace( '/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html );
		$html = preg_replace( '/~~(.+?)~~/s', '<del>$1</del>', $html );
		$html = preg_replace( '/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2" target="_blank" rel="noopener">$1</a>', $html );
		$html = str_replace( "\\\n", "\n", $html );

		$lines   = [];
		$in_list = false;
		foreach ( explode( "\n", $html ) as $line ) {
			if ( preg_match( '/^\s*[-*•]\s+(.+)/', $line, $m ) ) {
				if ( ! $in_list ) {
					$lines[] = '<ul>';
					$in_list = true;
				}
				$lines[] = '<li>' . $m[1] . '</li>';
				continue;
			}
			if ( $in_list ) {
				$lines[] = '</ul>';
				$in_list = false;
			}
			$lines[] = $line;
		}
		if ( $in_list ) {
			$lines[] = '</ul>';
		}
		$html = nl2br( implode( "\n", $lines ) );
		// <br> nicht direkt in <ul> oder zwischen <li>.
		$html = preg_replace( '/<br\s*\/?>\s*(<\/?(?:ul|li)>)/', '$1', $html );
		// Kursiv zuletzt: ** und *-Listenmarker sind bereits verarbeitet.
		$html = preg_replace( '/(?<!\*)\*([^*<>\n]+)\*(?!\*)/', '<em>$1</em>', $html );
		return $html;
	}
}
