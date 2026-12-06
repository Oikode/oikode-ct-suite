/**
 * oikode-ct-suite – Countdown-Timer für [okcts_countdown].
 * Findet alle .okcts-countdown-wrapper mit data-target (ISO-String)
 * und aktualisiert die Timer-Blöcke jede Sekunde.
 * Respektiert prefers-reduced-motion.
 */
(function () {
	'use strict';

	function updateCountdowns() {
		var now = Math.floor( Date.now() / 1000 );
		var wrappers = document.querySelectorAll( '.okcts-countdown-wrapper[data-okcts-target]' );
		var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		wrappers.forEach( function ( wrapper ) {
			var targetStr = wrapper.getAttribute( 'data-okcts-target' );
			if ( ! targetStr ) {
				return;
			}
			var target = new Date( targetStr ).getTime() / 1000;
			var diff = target - now;

			if ( diff <= 0 ) {
				// Termin schon vorbei: alle auf 0.
				wrapper.querySelectorAll( '.okcts-timer-days' ).forEach( function ( el ) { el.textContent = '0'; } );
				wrapper.querySelectorAll( '.okcts-timer-hours' ).forEach( function ( el ) { el.textContent = '00'; } );
				wrapper.querySelectorAll( '.okcts-timer-minutes' ).forEach( function ( el ) { el.textContent = '00'; } );
				wrapper.querySelectorAll( '.okcts-timer-seconds' ).forEach( function ( el ) { el.textContent = '00'; } );
				return;
			}

			var days = Math.floor( diff / 86400 );
			var hours = Math.floor( ( diff % 86400 ) / 3600 );
			var minutes = Math.floor( ( diff % 3600 ) / 60 );
			var seconds = diff % 60;

			wrapper.querySelectorAll( '.okcts-timer-days' ).forEach( function ( el ) { el.textContent = String( days ); } );
			wrapper.querySelectorAll( '.okcts-timer-hours' ).forEach( function ( el ) { el.textContent = String( hours ).padStart( 2, '0' ); } );
			wrapper.querySelectorAll( '.okcts-timer-minutes' ).forEach( function ( el ) { el.textContent = String( minutes ).padStart( 2, '0' ); } );
			wrapper.querySelectorAll( '.okcts-timer-seconds' ).forEach( function ( el ) { el.textContent = String( seconds ).padStart( 2, '0' ); } );
		} );
	}

	function start() {
		updateCountdowns();
		if ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return; // keine Animation
		}
		setInterval( updateCountdowns, 1000 );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}

	// SSR-/Lazy-Nachladen (Editor-Vorschau).
	if ( 'MutationObserver' in window ) {
		var mo = new MutationObserver( function ( mutations ) {
			mutations.forEach( function ( m ) {
				m.addedNodes.forEach( function ( n ) {
					if ( n.nodeType !== 1 ) { return; }
					if ( n.querySelectorAll && n.querySelectorAll( '.okcts-countdown-wrapper[data-okcts-target]' ).length > 0 ) {
						updateCountdowns();
					}
				} );
			} );
		} );
		mo.observe( document.documentElement, { childList: true, subtree: true } );
	}
} )( window );
