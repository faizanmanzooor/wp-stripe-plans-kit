/* WP Stripe Plans Kit — admin helpers */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( e ) {
		var code = e.target.closest && e.target.closest( 'code' );
		if ( ! code || ! code.textContent ) { return; }
		if ( ! /wp-json\/wpspk/.test( code.textContent ) ) { return; }
		navigator.clipboard && navigator.clipboard.writeText( code.textContent.trim() );
		var prev = code.style.background;
		code.style.background = '#d1fae5';
		setTimeout( function () { code.style.background = prev; }, 600 );
	} );
} )();
