/* TierCart: render tier nudges above the Cart block from cart.extensions.tiercart (Store API). */
( function () {
	'use strict';

	var STORE = 'wc/store/cart';
	var last = null;

	function readExtension() {
		var select, cart;
		try {
			select = window.wp && window.wp.data ? window.wp.data.select( STORE ) : null;
			cart = select && select.getCartData ? select.getCartData() : null;
		} catch ( err ) {
			return null;
		}
		return cart && cart.extensions && cart.extensions.tiercart ? cart.extensions.tiercart : null;
	}

	function render( box, ext ) {
		box.textContent = '';
		if ( ! ext ) {
			return;
		}
		( ext.nudges || [] ).forEach( function ( nudge ) {
			var div = document.createElement( 'div' );
			div.className = 'tiercart-nudge tiercart-nudge--block';
			div.setAttribute( 'role', 'status' );
			div.textContent = nudge.message;
			box.appendChild( div );
		} );
		if ( ext.savings ) {
			var p = document.createElement( 'div' );
			p.className = 'tiercart-savings';
			p.textContent = ext.savings;
			box.appendChild( p );
		}
	}

	function update() {
		var ext = readExtension();
		var key = JSON.stringify( ext );
		if ( key === last ) {
			return;
		}
		last = key;
		document.querySelectorAll( '.tiercart-blocks-nudge' ).forEach( function ( box ) {
			render( box, ext );
		} );
	}

	function boot() {
		if ( ! document.querySelector( '.tiercart-blocks-nudge' ) || ! window.wp || ! window.wp.data ) {
			return;
		}
		window.wp.data.subscribe( update );
		update();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
