/* Ferg's Fresh Fruit — small, dependency-free theme behaviour. */
( function () {
	'use strict';

	// Mobile menu.
	var toggle = document.querySelector( '.menu-toggle' );
	var nav = document.getElementById( 'site-nav' );
	if ( toggle && nav ) {
		toggle.addEventListener( 'click', function () {
			var open = nav.classList.toggle( 'open' );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
		nav.addEventListener( 'click', function ( e ) {
			if ( e.target && e.target.closest && e.target.closest( 'a' ) ) {
				nav.classList.remove( 'open' );
				toggle.setAttribute( 'aria-expanded', 'false' );
			}
		} );
	}

	// Header shadow once the page scrolls.
	var header = document.querySelector( '.site-header' );
	if ( header ) {
		var onScroll = function () {
			header.classList.toggle( 'scrolled', window.scrollY > 8 );
		};
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		onScroll();
	}

	// Hero photo cross-fade (photo1 → photo2 → photo3), paused for reduced motion.
	var heroImgs = document.querySelectorAll( '.hero-bg img' );
	if ( heroImgs.length ) {
		heroImgs[ 0 ].classList.add( 'on' );
		if ( heroImgs.length > 1 && ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			var heroIndex = 0;
			window.setInterval( function () {
				heroImgs[ heroIndex ].classList.remove( 'on' );
				heroIndex = ( heroIndex + 1 ) % heroImgs.length;
				heroImgs[ heroIndex ].classList.add( 'on' );
			}, 6000 );
		}
	}
}() );
