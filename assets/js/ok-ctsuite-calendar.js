/**
 * oikode-ct-suite – Kalender-Frontend-Script.
 * Monats-/Wochen-/Tagesnavigation via REST + View-Umschalter + Tooltips.
 *
 * @package Oikode\CtSuite
 */

(function () {
	'use strict';

	var restUrl = ( window.okCtSuiteCalendar && window.okCtSuiteCalendar.rest_url ) || '';

	// Kalendner initialisieren (auch dynamisch nachgeladene, z. B. ServerSideRender im Editor).
	var inited = new WeakSet();
	function scan() {
		document.querySelectorAll( '.okcts-calendar' ).forEach( function ( cal ) {
			if ( ! inited.has( cal ) ) {
				inited.add( cal );
				initCalendar( cal );
			}
		} );
	}
	document.addEventListener( 'DOMContentLoaded', scan );
	function startObserver() {
		if ( typeof MutationObserver === 'undefined' ) {
			return;
		}
		// document.body kann im Editor-Kontext noch nicht existieren
		// (Skript lädt vor </body>) – dann auf documentElement ausweichen.
		var observer = new MutationObserver( function () { scan(); } );
		observer.observe( document.body || document.documentElement, { childList: true, subtree: true } );
	}
	if ( document.body ) {
		startObserver();
	} else {
		document.addEventListener( 'DOMContentLoaded', startObserver );
	}

	function initCalendar( cal ) {
		if ( ! document.body ) {
			return; // DOMContentLoaded-Scan initialisiert später.
		}
		var body    = cal.querySelector( '.okcts-calendar-body' );
		var title   = cal.querySelector( '.okcts-calendar-title' );
		var prevBtn = cal.querySelector( '.okcts-calendar-prev' );
		var nextBtn = cal.querySelector( '.okcts-calendar-next' );
		if ( ! body ) {
			return;
		}

		// Tooltip-Element (pro Kalender)
		var tooltip = document.createElement( 'div' );
		tooltip.className = 'okcts-calendar-tooltip';
		document.body.appendChild( tooltip );

		// Delegierte Listener – funktionieren auch nach Body-Austausch.
		cal.addEventListener( 'mouseover', function ( e ) {
			var event = e.target.closest( '.okcts-calendar-event' );
			if ( ! event ) {
				return;
			}
			var text = event.getAttribute( 'data-okcts-tooltip' );
			if ( ! text ) {
				return;
			}
			tooltip.textContent = text;
			tooltip.classList.add( 'active' );
			positionTooltip( tooltip, e );
		} );
		cal.addEventListener( 'mousemove', function ( e ) {
			if ( tooltip.classList.contains( 'active' ) ) {
				positionTooltip( tooltip, e );
			}
		} );
		cal.addEventListener( 'mouseout', function ( e ) {
			if ( e.target.closest( '.okcts-calendar-event' ) ) {
				tooltip.classList.remove( 'active' );
			}
		} );

		// „+N"-Tages-Popover: Klick/Enter auf das Badge zeigt alle Termine des Tages.
		function closeDaypops() {
			cal.querySelectorAll( '.okcts-calendar-daypop' ).forEach( function ( p ) {
				p.remove();
			} );
		}
		function openDaypop( badge ) {
			var cell = badge.closest( '.okcts-calendar-day' );
			if ( ! cell ) {
				return;
			}
			var existing = cell.querySelector( '.okcts-calendar-daypop' );
			closeDaypops();
			if ( existing ) {
				return; // war offen → Klick schließt nur (Toggle)
			}
			var pop = document.createElement( 'div' );
			pop.className = 'okcts-calendar-daypop';
			var close = document.createElement( 'button' );
			close.type = 'button';
			close.className = 'okcts-calendar-daypop-close';
			close.setAttribute( 'aria-label', 'Schließen' );
			close.textContent = '×';
			pop.appendChild( close );
			var dateLabel = cell.querySelector( '.okcts-calendar-date' );
			if ( dateLabel ) {
				var head = document.createElement( 'div' );
				head.className = 'okcts-calendar-daypop-date';
				head.textContent = dateLabel.textContent;
				pop.appendChild( head );
			}
			cell.querySelectorAll( ':scope > .okcts-calendar-event' ).forEach( function ( ev ) {
				pop.appendChild( ev.cloneNode( true ) );
			} );
			cell.appendChild( pop );
		}
		cal.addEventListener( 'click', function ( e ) {
			var badge = e.target.closest( '.okcts-calendar-more' );
			if ( badge ) {
				e.stopPropagation();
				openDaypop( badge );
				return;
			}
			if ( e.target.closest( '.okcts-calendar-daypop-close' ) ) {
				closeDaypops();
				return;
			}
			if ( ! e.target.closest( '.okcts-calendar-daypop' ) ) {
				closeDaypops();
			}
		} );
		cal.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				closeDaypops();
				return;
			}
			if ( ( 'Enter' === e.key || ' ' === e.key ) && e.target.classList.contains( 'okcts-calendar-more' ) ) {
				e.preventDefault();
				openDaypop( e.target );
			}
		} );

		// Kategorie-Filter: Panel auf-/zuklappen.
		var filterToggle = cal.querySelector( '.okcts-cal-filter-toggle' );
		if ( filterToggle ) {
			filterToggle.addEventListener( 'click', function () {
				var panel   = cal.querySelector( '.okcts-cal-filter-panel' );
				var open    = filterToggle.getAttribute( 'aria-expanded' ) !== 'true';
				filterToggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				if ( panel ) {
					panel.hidden = ! open;
				}
			} );
		}

		// Kategorie-Filter: Chip toggeln → Kalender neu laden.
		cal.addEventListener( 'click', function ( e ) {
			var chip = e.target.closest( '.okcts-cal-filter-chip' );
			if ( ! chip || ! cal.contains( chip ) ) {
				return;
			}
			chip.classList.toggle( 'active' );
			chip.setAttribute( 'aria-pressed', chip.classList.contains( 'active' ) ? 'true' : 'false' );
			var chips = cal.querySelectorAll( '.okcts-cal-filter-chip' );
			var on    = cal.querySelectorAll( '.okcts-cal-filter-chip.active' ).length;
			var count = cal.querySelector( '.okcts-cal-filter-count' );
			if ( count ) {
				var off = chips.length - on;
				count.hidden = ! off;
				count.textContent = off ? '(' + on + '/' + chips.length + ')' : '';
			}
			load( cal, body, title, currentDate( body ), currentView( body ) );
		} );

		// View-Umschalter
		cal.querySelectorAll( '.okcts-calendar-view-btn' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var newView = btn.getAttribute( 'data-okcts-view' );
				if ( newView === body.getAttribute( 'data-okcts-view' ) ) {
					return;
				}
				setView( cal, body, title, newView );
			} );
		} );

		// Navigation
		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', function () {
				shiftDate( cal, body, title, -1 );
			} );
		}
		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', function () {
				shiftDate( cal, body, title, 1 );
			} );
		}
	}

	function positionTooltip( tooltip, e ) {
		var x = e.clientX + 10;
		var y = e.clientY + 10;
		var rect = tooltip.getBoundingClientRect();
		if ( x + rect.width > window.innerWidth ) {
			x = e.clientX - rect.width - 10;
		}
		if ( y + rect.height > window.innerHeight ) {
			y = e.clientY - rect.height - 10;
		}
		tooltip.style.left = x + 'px';
		tooltip.style.top  = y + 'px';
	}

	function currentView( body ) {
		return body.getAttribute( 'data-okcts-view' ) || 'month';
	}

	function currentDate( body ) {
		return body.getAttribute( 'data-okcts-date' ) || new Date().toISOString().slice( 0, 10);
	}

	function shiftAnchor( dateStr, view, direction ) {
		var d = new Date( dateStr + 'T00:00:00' );
		if ( view === 'month' ) {
			d.setMonth( d.getMonth() + direction );
		} else if ( view === 'week' ) {
			d.setDate( d.getDate() + direction * 7 );
		} else {
			d.setDate( d.getDate() + direction );
		}
		return d.toISOString().slice( 0, 10);
	}

	function setView( cal, body, title, view ) {
		// View-Buttons aktualisieren.
		cal.querySelectorAll( '.okcts-calendar-view-btn' ).forEach( function ( b ) {
			b.classList.toggle( 'active', b.getAttribute( 'data-okcts-view' ) === view );
		} );
		load( cal, body, title, currentDate( body ), view );
	}

	function shiftDate( cal, body, title, direction ) {
		var view = currentView( body );
		var next = shiftAnchor( currentDate( body ), view, direction );
		load( cal, body, title, next, view );
	}

	// Effektive Kalenderauswahl: Filter-Chips (falls vorhanden) schlagen den
	// Shortcode-Scope. Kein aktiver Chip → '-1' (liefert garantiert 0 Termine,
	// da leerer Parameter „alle" bedeuten würde).
	function effectiveCalendarIds( cal ) {
		var chips = cal.querySelectorAll( '.okcts-cal-filter-chip' );
		if ( ! chips.length ) {
			return cal.getAttribute( 'data-okcts-calendar-ids' ) || '';
		}
		var on = [];
		chips.forEach( function ( c ) {
			if ( c.classList.contains( 'active' ) ) {
				on.push( c.getAttribute( 'data-okcts-cal-id' ) );
			}
		} );
		return on.length ? on.join( ',' ) : '-1';
	}

	function load( cal, body, title, date, view ) {
		body.style.opacity = '0.5';
		var params = new URLSearchParams( {
			view:               view,
			date:               date,
			calendar:           effectiveCalendarIds( cal ),
			show_time:          cal.getAttribute( 'data-okcts-show-time' ) || '1',
			show_location:      cal.getAttribute( 'data-okcts-show-location' ) || '1',
			show_map:           cal.getAttribute( 'data-okcts-show-map' ) || '1',
			color_mode:         cal.getAttribute( 'data-okcts-color-mode' ) || '',
			use_calendar_colors: cal.getAttribute( 'data-okcts-use-cal-colors' ) || '1',
			event_info:          cal.getAttribute( 'data-okcts-event-info' ) || 'icon',
			tags:                cal.getAttribute( 'data-okcts-tags' ) || '',
			show_calendar:       cal.getAttribute( 'data-okcts-show-calendar' ) || '1',
			time_range:          cal.getAttribute( 'data-okcts-time-range' ) || '0',
			show_services:       cal.getAttribute( 'data-okcts-show-services' ) || '1'
		} );

		fetch( restUrl + '?' + params.toString(), { credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( data ) {
				if ( data && data.body ) {
					body.innerHTML = data.body;
				}
				if ( data && data.title && title ) {
					title.textContent = data.title;
				}
				body.setAttribute( 'data-okcts-view', view );
				body.setAttribute( 'data-okcts-date', date );
			} )
			.catch( function () {
				body.style.opacity = '1';
			} )
			.finally( function () {
				body.style.opacity = '1';
			} );
	}
})();
