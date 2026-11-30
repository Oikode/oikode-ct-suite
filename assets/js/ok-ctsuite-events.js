/**
 * oikode-ct-suite – Klick-Modal für Termine (event_action="modal").
 * Vanilla JS, keine Abhängigkeiten. Inhalt kommt aus verstecktem
 * .okcts-event-detail-Block im jeweiligen Listenelement.
 */
( function () {
	'use strict';

	function openModal( item ) {
		var wrap  = item.closest( '.okcts-events-wrapper, .okcts-calendar-wrapper' );
		var modal = wrap ? wrap.querySelector( '.okcts-modal' ) : null;
		var detail = item.querySelector( '.okcts-event-detail' );
		if ( ! modal || ! detail ) {
			return;
		}
		modal.querySelector( '.okcts-modal-content' ).innerHTML = detail.innerHTML;
		modal.hidden = false;
		// Transition nach dem Einblenden triggern.
		requestAnimationFrame( function () {
			modal.classList.add( 'active' );
		} );
		document.body.classList.add( 'okcts-modal-open' );
	}

	function closeModal( modal ) {
		if ( ! modal ) {
			return;
		}
		modal.classList.remove( 'active' );
		if ( ! document.querySelector( '.okcts-modal.active' ) ) {
			document.body.classList.remove( 'okcts-modal-open' );
		}
		window.setTimeout( function () {
			modal.hidden = true;
			var content = modal.querySelector( '.okcts-modal-content' );
			if ( content ) {
				content.innerHTML = '';
			}
		}, 200 );
	}

	// Mouseover-Tooltip für event_info="tooltip" (gleiches Markup wie Kalender).
	var tooltip = null;

	function ensureTooltip() {
		if ( ! tooltip ) {
			tooltip = document.createElement( 'div' );
			tooltip.className = 'okcts-calendar-tooltip';
			document.body.appendChild( tooltip );
		}
		return tooltip;
	}

	function positionTooltip( e ) {
		var tip = ensureTooltip();
		var x = e.clientX + 10;
		var y = e.clientY + 10;
		var rect = tip.getBoundingClientRect();
		if ( x + rect.width > window.innerWidth ) {
			x = e.clientX - rect.width - 10;
		}
		if ( y + rect.height > window.innerHeight ) {
			y = e.clientY - rect.height - 10;
		}
		tip.style.left = x + 'px';
		tip.style.top  = y + 'px';
	}

	document.addEventListener( 'mouseover', function ( e ) {
		var el = e.target.closest( '.okcts-events-wrapper [data-okcts-tooltip]' );
		if ( ! el ) {
			return;
		}
		var tip = ensureTooltip();
		tip.textContent = el.getAttribute( 'data-okcts-tooltip' );
		tip.classList.add( 'active' );
		positionTooltip( e );
	} );
	document.addEventListener( 'mousemove', function ( e ) {
		if ( tooltip && tooltip.classList.contains( 'active' ) ) {
			positionTooltip( e );
		}
	} );
	document.addEventListener( 'mouseout', function ( e ) {
		if ( tooltip && e.target.closest( '.okcts-events-wrapper [data-okcts-tooltip]' ) ) {
			tooltip.classList.remove( 'active' );
		}
	} );

	document.addEventListener( 'click', function ( e ) {
		var trigger = e.target.closest( '.okcts-event-clickable' );
		if ( trigger ) {
			openModal( trigger );
			return;
		}
		var closer = e.target.closest( '.okcts-modal-close, .okcts-modal-backdrop' );
		if ( closer ) {
			closeModal( closer.closest( '.okcts-modal' ) );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			document.querySelectorAll( '.okcts-modal.active' ).forEach( function ( m ) {
				closeModal( m );
			} );
			return;
		}
		if ( ( 'Enter' === e.key || ' ' === e.key ) && e.target.classList.contains( 'okcts-event-clickable' ) ) {
			e.preventDefault();
			openModal( e.target );
		}
	} );
} )();
