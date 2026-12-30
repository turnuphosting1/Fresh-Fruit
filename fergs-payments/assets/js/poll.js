/* Order-received page: poll the payment status until the prompt is approved. */
( function () {
	'use strict';
	var box = document.querySelector( '[data-fergs-poll]' );
	if ( ! box || ! window.fergsPoll ) {
		return;
	}
	var cfg = window.fergsPoll;
	var statusEl = box.querySelector( '.fergs-poll-status' );
	var tries = 0;
	var maxTries = 40; // about 3.5 minutes at 5s intervals

	function setState( state, text ) {
		box.setAttribute( 'data-state', state );
		if ( statusEl ) {
			statusEl.textContent = text;
		}
	}

	function check() {
		tries++;
		var body = new FormData();
		body.append( 'action', 'fergs_pay_poll' );
		body.append( 'order', cfg.order );
		body.append( 'key', cfg.key );

		fetch( cfg.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) {
				if ( j && j.status === 'paid' ) {
					setState( 'paid', 'Payment confirmed. Refreshing…' );
					window.location.href = j.redirect || window.location.href;
					return;
				}
				if ( j && j.status === 'failed' ) {
					setState( 'failed', 'The payment was not approved. You can try again from the checkout, or message us on WhatsApp.' );
					return;
				}
				if ( tries >= maxTries ) {
					setState( 'pending', 'Still waiting for the approval. Refresh this page in a moment — we will also email you once the payment is confirmed.' );
					return;
				}
				window.setTimeout( check, 5000 );
			} )
			.catch( function () {
				if ( tries < maxTries ) {
					window.setTimeout( check, 8000 );
				}
			} );
	}

	window.setTimeout( check, 4000 );
}() );
