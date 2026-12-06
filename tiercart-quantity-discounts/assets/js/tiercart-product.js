/* TierCart: highlight the tier row that matches the chosen quantity. */
( function () {
	'use strict';

	function highlight() {
		var table = document.querySelector( '.tiercart-tiers__table' );
		var input = document.querySelector( 'form.cart input.qty' );
		if ( ! table || ! input ) {
			return;
		}
		var qty = parseInt( input.value, 10 ) || 1;
		table.querySelectorAll( 'tbody tr' ).forEach( function ( row ) {
			var min = parseInt( row.getAttribute( 'data-min' ), 10 ) || 1;
			var max = parseInt( row.getAttribute( 'data-max' ), 10 ) || 0;
			var active = qty >= min && ( 0 === max || qty <= max );
			row.classList.toggle( 'is-active', active );
		} );
	}

	document.addEventListener( 'input', function ( e ) {
		if ( e.target.matches && e.target.matches( 'form.cart input.qty' ) ) {
			highlight();
		}
	} );
	document.addEventListener( 'change', function ( e ) {
		if ( e.target.matches && e.target.matches( 'form.cart input.qty' ) ) {
			highlight();
		}
	} );
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', highlight );
	} else {
		highlight();
	}
}() );
