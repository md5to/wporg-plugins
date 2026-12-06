/**
 * BotSnare Anti-Spam – restores the JS token once a human interacts with the page.
 * No external requests, no cookies.
 */
( function () {
	'use strict';

	var done = false;

	function decode( hint ) {
		try {
			return window.atob( hint.split( '' ).reverse().join( '' ) );
		} catch ( e ) {
			return '';
		}
	}

	function arm() {
		var fields = document.querySelectorAll( 'input[name="botsnare_js"][data-botsnare]' );
		for ( var i = 0; i < fields.length; i++ ) {
			if ( ! fields[ i ].value ) {
				fields[ i ].value = decode( fields[ i ].getAttribute( 'data-botsnare' ) );
			}
		}
		return fields.length;
	}

	function onHuman() {
		if ( done ) {
			arm(); // Forms injected later (popups, AJAX) still get armed.
			return;
		}
		done = true;
		arm();
	}

	[ 'pointerdown', 'keydown', 'touchstart', 'focusin', 'mousemove', 'scroll' ].forEach( function ( type ) {
		window.addEventListener( type, onHuman, { passive: true, capture: true } );
	} );

	// Safety net: arm right before any form is submitted.
	document.addEventListener( 'submit', function () {
		arm();
	}, true );
}() );
