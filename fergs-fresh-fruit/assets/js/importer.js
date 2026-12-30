/* One-click demo import button (Appearance → Ferg's Demo Import). */
( function () {
	'use strict';
	var btn = document.getElementById( 'fergs-demo-run' );
	if ( ! btn ) {
		return;
	}
	var out = document.getElementById( 'fergs-demo-result' );
	var data = window.fergsDemo || {};

	btn.addEventListener( 'click', function () {
		btn.disabled = true;
		btn.textContent = 'Importing…';
		out.className = 'fergs-demo-out';
		out.textContent = 'Setting up products, pages, menus, reviews and sample orders…';

		var body = new FormData();
		body.append( 'action', 'fergs_demo_import' );
		body.append( 'nonce', data.nonce );

		fetch( data.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) {
				if ( j && j.success ) {
					var d = j.data;
					out.className = 'fergs-demo-out ok';
					out.textContent = 'Demo imported: ' + d.products + ' products, ' + d.pages + ' new pages, ' + d.reviews + ' reviews and ' + d.orders + ' sample orders. ';
					var a = document.createElement( 'a' );
					a.className = 'button button-primary';
					a.href = d.home;
					a.textContent = 'View the home page';
					out.appendChild( document.createElement( 'br' ) );
					out.appendChild( a );
					btn.disabled = false;
					btn.textContent = 'Run the import again';
				} else {
					out.className = 'fergs-demo-out bad';
					out.textContent = ( j && j.data && j.data.message ) ? j.data.message : 'Import failed. Please try again.';
					btn.disabled = false;
					btn.textContent = 'Import demo content';
				}
			} )
			.catch( function () {
				out.className = 'fergs-demo-out bad';
				out.textContent = 'Import failed — the request did not complete. Please try again.';
				btn.disabled = false;
				btn.textContent = 'Import demo content';
			} );
	} );
}() );
