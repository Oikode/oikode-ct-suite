/**
 * oikode-ct-suite – Karussell für [okcts_events layout="carousel"].
 * Scroll-basiert (native Scroll-Snap), Pfeile, Punkte, optionaler Autoplay.
 * Initialisiert auch nach SSR-Nachladen (MutationObserver).
 */
(function () {
	'use strict';

	function initCarousel( root ) {
		if ( ! root || root.dataset.okctsInit ) {
			return;
		}
		var viewport = root.querySelector( '.okcts-carousel-viewport' );
		var track    = root.querySelector( '.okcts-carousel-track' );
		var prevBtn  = root.querySelector( '.okcts-carousel-prev' );
		var nextBtn  = root.querySelector( '.okcts-carousel-next' );
		var dotsBox  = root.querySelector( '.okcts-carousel-dots' );
		if ( ! viewport || ! track ) {
			return;
		}
		root.dataset.okctsInit = '1';

		var slides = Array.prototype.slice.call( track.children );
		if ( slides.length < 2 ) {
			if ( prevBtn ) { prevBtn.hidden = true; }
			if ( nextBtn ) { nextBtn.hidden = true; }
			return;
		}

		var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		// Punkte (Dots) erzeugen.
		var dots = [];
		if ( dotsBox ) {
			dotsBox.hidden = false;
			slides.forEach( function ( _, i ) {
				var d = document.createElement( 'button' );
				d.type = 'button';
				d.className = 'okcts-carousel-dot';
				d.setAttribute( 'aria-label', 'Termin ' + ( i + 1 ) );
				d.addEventListener( 'click', function () {
					scrollToSlide( i );
				} );
				dotsBox.appendChild( d );
				dots.push( d );
			} );
		}

		function slideWidth() {
			var first = track.querySelector( '.okcts-carousel-slide' );
			return first ? first.getBoundingClientRect().width : viewport.clientWidth;
		}

		function currentIndex() {
			var w = slideWidth() || 1;
			return Math.max( 0, Math.min( slides.length - 1, Math.round( viewport.scrollLeft / w ) ) );
		}

		function scrollToSlide( i, smooth ) {
			var w = slideWidth();
			viewport.scrollTo( {
				left: i * w,
				behavior: ( smooth && ! reduceMotion ) ? 'smooth' : 'auto'
			} );
		}

		function updateDots() {
			var i = currentIndex();
			dots.forEach( function ( d, j ) {
				d.classList.toggle( 'is-active', j === i );
			} );
		}

		function step( dir ) {
			var i = currentIndex() + dir;
			if ( i < 0 ) {
				i = slides.length - 1; // Loop: vom ersten zum letzten
			} else if ( i >= slides.length ) {
				i = 0;                  // Loop: vom letzten zum ersten
			}
			scrollToSlide( i, true );
		}

		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', function () { step( -1 ); } );
		}
		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', function () { step( 1 ); } );
		}

		var scrollTimer = null;
		viewport.addEventListener( 'scroll', function () {
			updateDots();
			if ( scrollTimer ) { clearTimeout( scrollTimer ); }
			scrollTimer = setTimeout( updateDots, 120 );
		}, { passive: true } );

		// Tastatur: Pfeiltasten im Karussell.
		root.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowLeft' === e.key ) { step( -1 ); e.preventDefault(); }
			if ( 'ArrowRight' === e.key ) { step( 1 ); e.preventDefault(); }
		} );

		// Autoplay (data-okcts-autoplay = Sekunden, 0/leer = aus).
		var interval = parseInt( root.getAttribute( 'data-okcts-autoplay' ) || '0', 10 );
		var timer = null;
		if ( interval > 0 && ! reduceMotion ) {
			var play = function () {
				timer = setInterval( function () { step( 1 ); }, interval * 1000 );
			};
			var stop = function () {
				if ( timer ) { clearInterval( timer ); timer = null; }
			};
			play();
			root.addEventListener( 'mouseenter', stop );
			root.addEventListener( 'mouseleave', play );
			root.addEventListener( 'focusin', stop );
			root.addEventListener( 'focusout', play );
		}

		updateDots();
	}

	function initAll( root ) {
		( root || document ).querySelectorAll( '.okcts-carousel:not([data-okcts-init])' ).forEach( initCarousel );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () { initAll(); } );
	} else {
		initAll();
	}

	// SSR-/Lazy-Nachladen (Editor-Vorschau, Lazy-Content).
	if ( 'MutationObserver' in window ) {
		var mo = new MutationObserver( function ( mutations ) {
			mutations.forEach( function ( m ) {
				m.addedNodes.forEach( function ( n ) {
					if ( n.nodeType !== 1 ) { return; }
					if ( n.matches && n.matches( '.okcts-carousel' ) ) {
						initCarousel( n );
					}
					initAll( n );
				} );
			} );
		} );
		mo.observe( document.documentElement, { childList: true, subtree: true } );
	}
} )( window );
