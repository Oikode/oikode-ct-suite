/**
 * oikode-ct-suite – Karussell für [okcts_events layout="carousel"].
 * Karten-Slides, seitenweise Blättern (Pfeile/Punkte/Tastatur),
 * optionaler Autoplay. Initialisiert auch nach SSR-Nachladen (MutationObserver).
 */
( function () {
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

		var slides = Array.prototype.slice.call( track.querySelectorAll( '.okcts-carousel-slide' ) );
		if ( slides.length < 2 ) {
			if ( prevBtn ) { prevBtn.hidden = true; }
			if ( nextBtn ) { nextBtn.hidden = true; }
			if ( dotsBox ) { dotsBox.hidden = true; }
			return;
		}

		var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		function gap() {
			var g = window.getComputedStyle( track ).gap;
			return parseFloat( g ) || 0;
		}

		function slideWidth() {
			var first = slides[ 0 ];
			return first ? first.getBoundingClientRect().width : viewport.clientWidth;
		}

		// Wieviele Karten passen aktuell in eine Ansicht?
		function perView() {
			var w = slideWidth() + gap();
			return w > 0 ? Math.max( 1, Math.round( viewport.clientWidth / w ) ) : 1;
		}

		function pageCount() {
			return Math.max( 1, Math.ceil( slides.length / perView() ) );
		}

		function pageWidth() {
			return perView() * ( slideWidth() + gap() );
		}

		function currentPage() {
			var w = pageWidth() || 1;
			return Math.max( 0, Math.min( pageCount() - 1, Math.round( viewport.scrollLeft / w ) ) );
		}

		function scrollToPage( p, smooth ) {
			viewport.scrollTo( {
				left: Math.min( p * pageWidth(), track.scrollWidth - viewport.clientWidth ),
				behavior: ( smooth && ! reduceMotion ) ? 'smooth' : 'auto'
			} );
		}

		// Punkte je Seite.
		var dots = [];
		function buildDots() {
			if ( ! dotsBox ) {
				return;
			}
			dotsBox.innerHTML = '';
			dots = [];
			var count = pageCount();
			if ( count < 2 ) {
				dotsBox.hidden = true;
				return;
			}
			dotsBox.hidden = false;
			for ( var i = 0; i < count; i++ ) {
				( function ( page ) {
					var d = document.createElement( 'button' );
					d.type = 'button';
					d.className = 'okcts-carousel-dot';
					d.setAttribute( 'aria-label', 'Seite ' + ( page + 1 ) + ' von ' + count );
					d.addEventListener( 'click', function () {
						scrollToPage( page, true );
					} );
					dotsBox.appendChild( d );
					dots.push( d );
				} )( i );
			}
			updateDots();
		}

		function updateDots() {
			var i = currentPage();
			dots.forEach( function ( d, j ) {
				d.classList.toggle( 'is-active', j === i );
				d.setAttribute( 'aria-current', j === i ? 'true' : 'false' );
			} );
		}

		function step( dir ) {
			var i = currentPage() + dir;
			if ( i < 0 ) {
				i = pageCount() - 1; // Loop
			} else if ( i >= pageCount() ) {
				i = 0;
			}
			scrollToPage( i, true );
		}

		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', function () { step( -1 ); } );
		}
		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', function () { step( 1 ); } );
		}

		var scrollTimer = null;
		viewport.addEventListener( 'scroll', function () {
			if ( scrollTimer ) { clearTimeout( scrollTimer ); }
			scrollTimer = setTimeout( updateDots, 100 );
		}, { passive: true } );

		// Tastatur.
		root.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowLeft' === e.key ) { step( -1 ); e.preventDefault(); }
			if ( 'ArrowRight' === e.key ) { step( 1 ); e.preventDefault(); }
		} );

		// Bei Größenwechsel Punkte neu aufbauen (per-view kann sich ändern).
		if ( 'ResizeObserver' in window ) {
			var ro = new ResizeObserver( function () {
				buildDots();
			} );
			ro.observe( viewport );
		}

		// Autoplay.
		var interval = parseInt( root.getAttribute( 'data-okcts-autoplay' ) || '0', 10 );
		var timer = null;
		if ( interval > 0 && ! reduceMotion ) {
			var play = function () {
				stop();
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

		buildDots();
	}

	function initAll( context ) {
		( context || document ).querySelectorAll( '.okcts-carousel:not([data-okcts-init])' ).forEach( initCarousel );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () { initAll(); } );
	} else {
		initAll();
	}

	// SSR-/Lazy-Nachladen (Editor-Vorschau).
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
