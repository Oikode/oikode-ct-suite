/**
 * oikode-ct-suite – Countdown-Timer für [okcts_countdown] / Block.
 * Zählt runter zu data-target (Unix-Timestamp, UTC) und aktualisiert
 * die[data-unit]-Werte im eigenen Container.
 */
(function () {
	'use strict';

	function pad( n ) {
		return n < 10 ? '0' + n : String( n );
	}

	function tick() {
		var now = Math.floor( Date.now() / 1000 );
		document.querySelectorAll( '[data-okcts-countdown]' ).forEach( function ( root ) {
			var target = parseInt( root.getAttribute( 'data-target' ) || '0', 10 );
			if ( ! target ) {
				return;
			}
			var diff = Math.max( 0, target - now );
			var d = Math.floor( diff / 86400 );
			var h = Math.floor( ( diff % 86400 ) / 3600 );
			var m = Math.floor( ( diff % 3600 ) / 60 );
			var s = diff % 60;
			var map = {
				days: d,
				hours: h,
				minutes: m,
				seconds: s
			};
			Object.keys( map ).forEach( function ( unit ) {
				var el = root.querySelector( '[data-unit="' + unit + '"]' );
				if ( el && el.textContent !== String( map[ unit ] ) ) {
					el.textContent = String( map[ unit ] );
				}
			} );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			tick();
			setInterval( tick, 1000 );
		} );
	} else {
		tick();
		setInterval( tick, 1000 );
	}
})();
