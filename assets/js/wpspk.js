/*
 * WP Stripe Plans Kit — front-end behaviour (vanilla JS, no jQuery)
 *
 * - Any [data-wpspk-open] element opens the modal.
 * - Any [data-wpspk-close] element (or backdrop / ESC) closes it.
 * - .wpspk-choose[data-plan] inside the modal starts a Stripe Checkout session
 *   via admin-ajax and redirects to the returned hosted URL.
 */
( function () {
	'use strict';

	var cfg = window.WPSPK || {};
	var lastFocused = null;

	function modal() {
		return document.getElementById( 'wpspk-modal' );
	}

	function open() {
		var m = modal();
		if ( ! m ) { return; }
		lastFocused = document.activeElement;
		m.classList.add( 'is-open' );
		m.setAttribute( 'aria-hidden', 'false' );
		document.documentElement.style.overflow = 'hidden';
		clearError();
		// Focus the first interactive control for accessibility.
		var focusable = m.querySelector( '.wpspk-modal__close' );
		if ( focusable ) { focusable.focus(); }
	}

	function close() {
		var m = modal();
		if ( ! m ) { return; }
		m.classList.remove( 'is-open' );
		m.setAttribute( 'aria-hidden', 'true' );
		document.documentElement.style.overflow = '';
		if ( lastFocused && typeof lastFocused.focus === 'function' ) {
			lastFocused.focus();
		}
	}

	function clearError() {
		var box = document.querySelector( '.wpspk-modal__error' );
		if ( box ) { box.textContent = ''; }
	}

	function showError( msg ) {
		var box = document.querySelector( '.wpspk-modal__error' );
		if ( box ) { box.textContent = msg || ( cfg.i18n && cfg.i18n.error ) || 'Error'; }
	}

	function isOpen() {
		var m = modal();
		return m && m.classList.contains( 'is-open' );
	}

	// Basic focus trap.
	function trap( e ) {
		if ( e.key !== 'Tab' || ! isOpen() ) { return; }
		var m = modal();
		var nodes = m.querySelectorAll(
			'button:not([disabled]), [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
		);
		if ( ! nodes.length ) { return; }
		var first = nodes[ 0 ];
		var last = nodes[ nodes.length - 1 ];
		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault(); last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault(); first.focus();
		}
	}

	function checkout( btn ) {
		var plan = btn.getAttribute( 'data-plan' );
		if ( ! plan ) { return; }

		// Not logged in → send to login with redirect back here.
		if ( cfg.loggedIn === false ) {
			window.location.href = cfg.loginUrl || '/wp-login.php';
			return;
		}

		clearError();
		btn.classList.add( 'is-loading' );
		btn.disabled = true;

		var body = new URLSearchParams();
		body.set( 'action', 'wpspk_checkout' );
		body.set( 'nonce', cfg.nonce || '' );
		body.set( 'plan', plan );

		fetch( cfg.ajax, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( res && res.success && res.data && res.data.url ) {
					window.location.href = res.data.url; // Stripe hosted checkout.
					return;
				}
				var d = res && res.data ? res.data : {};
				if ( d.login && d.loginUrl ) {
					window.location.href = d.loginUrl;
					return;
				}
				showError( d.message );
				btn.classList.remove( 'is-loading' );
				btn.disabled = false;
			} )
			.catch( function () {
				showError();
				btn.classList.remove( 'is-loading' );
				btn.disabled = false;
			} );
	}

	// Event delegation keeps this working for content added after load.
	document.addEventListener( 'click', function ( e ) {
		var openEl = e.target.closest( '[data-wpspk-open]' );
		if ( openEl ) { e.preventDefault(); open(); return; }

		var closeEl = e.target.closest( '[data-wpspk-close]' );
		if ( closeEl ) { e.preventDefault(); close(); return; }

		var chooseEl = e.target.closest( '.wpspk-choose' );
		if ( chooseEl && ! chooseEl.disabled ) { e.preventDefault(); checkout( chooseEl ); return; }
	} );

	// Keyboard: open locked tiles with Enter/Space, close on ESC, trap Tab.
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && isOpen() ) { close(); return; }
		trap( e );

		var lockEl = e.target.closest && e.target.closest( '[data-wpspk-open]' );
		if ( lockEl && ( e.key === 'Enter' || e.key === ' ' ) ) {
			e.preventDefault(); open();
		}
	} );

	// Expose a tiny API for programmatic use.
	window.wpspkOpenPlans = open;
	window.wpspkClosePlans = close;
} )();
