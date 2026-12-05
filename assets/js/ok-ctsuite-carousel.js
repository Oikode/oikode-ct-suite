/**
 * oikode-ct-suite – Carousel für [okcts_carousel] / Block.
 * Scroll-Snap-Track + Pfeile, Punkte und optionaler Autoplay.
 * data-okcts-carousel: data-slides (1-4), data-autoplay (ms|0), data-loop (0|1)
 */
(function () {
	'use strict';

	function slideWidth( track ) {
		var slide = track.querySelector( '.okcts-carousel-slide' );
		return slide ? slide.getBoundingClientRect().width : track.clientWidth;
	}

	function goTo( wrap, index ) {
		var track = wrap.querySelector( '.okcts-carousel-track' );
		if ( ! track ) {
			return;
		}
		var count = track.children.length;
		if ( count === 0 ) {
			return;
		}
		var slides = parseInt( track.getAttribute( 'data-slides' ) || '1', 10 );
		var maxIndex = Math.max( 0, count - slides );
		index = Math.max( 0, Math.min( maxIndex, index ) );
		track.scrollTo( { left: index * slideWidth( track ), behavior: 'smooth' } );
		wrap.querySelectorAll( '.okcts-carousel-dot' ).forEach( function ( d, i ) {
			d.classList.toggle( 'is-active', i === index );
		} );
		wrap.setAttribute( 'data-index', String( index ) );
	}

	function init( wrap ) {
		if ( wrap.dataset.okctsCarouselInit ) {
			return;
		}
		wrap.dataset.okctsCarouselInit = '1';
		var track = wrap.querySelector( '.okcts-carousel-track' );
		if ( ! track ) {
			return;
		}

		var count = track.children.length;
		var slides = parseInt( track.getAttribute( 'data-slides' ) || '1', 10 );
		var maxIndex = Math.max( 0, count - slides );
		var autoplay = parseInt( track.getAttribute( 'data-autoplay' ) || '0', 10 );
		var loop = '1' === track.getAttribute( 'data-loop' );
		var index = 0;
		var timer = null;

		function currentIndex() {
			return Math.round( track.scrollLeft / Math.max( 1, slideWidth( track ) ) );
		}

		function step( dir ) {
			var next = index + dir;
			if ( next < 0 ) {
				next = loop ? maxIndex : 0;
			} else if ( next > maxIndex ) {
				next = loop ? 0 : maxIndex;
			}
			goTo( wrap, next );
		}

		var prev = wrap.querySelector( '.okcts-carousel-prev' );
		var next = wrap.querySelector( '.okcts-carousel-next' );
		if ( prev ) {
			prev.addEventListener( 'click', function () { step( -1 ); restart(); } );
		}
		if ( next ) {
			next.addEventListener( 'click', function () { step( 1 ); restart(); } );
		}
		wrap.querySelectorAll( '.okcts-carousel-dot' ).forEach( function ( d ) {
			d.addEventListener( 'click', function () {
				goTo( wrap, parseInt( d.getAttribute( 'data-index' ) || '0', 10 ) );
				restart();
			} );
		} );

		// Aktiven Punkt beim manuellen Scrollen syncen.
		var scrollTimer = null;
		track.addEventListener( 'scroll', function () {
			clearTimeout( scrollTimer );
			scrollTimer = setTimeout( function () {
				index = currentIndex();
				wrap.querySelectorAll( '.okcts-carousel-dot' ).forEach( function ( d, i ) {
					d.classList.toggle( 'is-active', i === index );
				} );
				wrap.setAttribute( 'data-index', String( index ) );
			}, 120 );
		}, { passive: true } );

		function restart() {
			if ( autoplay > 0 ) {
				clearInterval( timer );
				timer = setInterval( function () { step( 1 ); }, autoplay );
			}
		}

		if ( autoplay > 0 ) {
			timer = setInterval( function () { step( 1 ); }, autoplay );
			wrap.addEventListener( 'mouseenter', function () { clearInterval( timer ); } );
			wrap.addEventListener( 'mouseleave', restart );
		}
	}

	function initAll( root ) {
		( root || document ).querySelectorAll( '[data-okcts-carousel]' ).forEach( function ( track ) {
			init( track.closest( '.okcts-carousel' ) || track.parentElement.parentElement );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () { initAll(); } );
	} else {
		initAll();
	}
	// Für dynamisch nachgeladene Blöcke (Editor-Vorschau, AJAX).
	document.addEventListener( 'okcts:carousel-init', function () { initAll(); } );
	if ( 'MutationObserver' in window ) {
		var mo = new MutationObserver( function ( mutations ) {
			for ( var i = 0; i < mutations.length; i++ ) {
				var nodes = mutations[ i ].addedNodes;
				for ( var j = 0; j < nodes.length; j++ ) {
					var n = nodes[ j ];
					if ( n.nodeType !== 1 ) {
						continue;
					}
					if ( n.matches && n.matches( '[data-okcts-carousel]' ) ) {
						initAll();
						return;
					}
					if ( n.querySelector && n.querySelector( '[data-okcts-carousel]' ) ) {
						initAll();
						return;
					}
				}
			}
		} );
		mo.observe( document.body || document.documentElement, { childList: true, subtree: true } );
	}
})();
