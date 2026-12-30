/* Register Ferg's four payment methods with the WooCommerce block checkout. */
( function () {
	'use strict';
	var wc = window.wc || {};
	if ( ! wc.wcBlocksRegistry || ! wc.wcSettings || ! window.wp || ! window.wp.element ) {
		return;
	}
	var registerPaymentMethod = wc.wcBlocksRegistry.registerPaymentMethod;
	var getSetting = wc.wcSettings.getSetting;
	var createElement = window.wp.element.createElement;
	var decode = window.wp.htmlEntities ? window.wp.htmlEntities.decodeEntities : function ( s ) { return s; };

	[ 'fergs_mtn_momo', 'fergs_telecel_cash', 'fergs_airteltigo_money', 'fergs_stripe' ].forEach( function ( id ) {
		var data = getSetting( id + '_data', {} );
		if ( ! data || ! data.title ) {
			return;
		}
		var Content = function () {
			return createElement( 'div', {
				className: 'fergs-block-desc',
				dangerouslySetInnerHTML: { __html: decode( data.description || '' ) }
			} );
		};
		registerPaymentMethod( {
			name: id,
			label: createElement( 'span', { dangerouslySetInnerHTML: { __html: decode( data.title ) } } ),
			content: createElement( Content ),
			edit: createElement( Content ),
			canMakePayment: function () { return true; },
			ariaLabel: decode( data.title ),
			supports: data.supports || { features: [ 'products' ] }
		} );
	} );
}() );
