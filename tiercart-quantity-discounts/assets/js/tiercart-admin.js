/* TierCart admin: add/remove tier rows. Plain JS, no build step. */
( function () {
	'use strict';

	function nextIndex( editor ) {
		var max = -1;
		editor.querySelectorAll( '[name]' ).forEach( function ( el ) {
			var m = el.name.match( /\[(\d+)\]\[[a-z]+\]$/ );
			if ( m ) {
				max = Math.max( max, parseInt( m[ 1 ], 10 ) );
			}
		} );
		return max + 1;
	}

	document.addEventListener( 'click', function ( e ) {
		var add = e.target.closest( '.tiercart-add-row' );
		var remove = e.target.closest( '.tiercart-remove-row' );
		var editor, tbody, rows, clone, idx;

		if ( add ) {
			e.preventDefault();
			editor = add.closest( '.tiercart-tier-editor' );
			tbody = editor.querySelector( 'tbody' );
			rows = tbody.querySelectorAll( '.tiercart-tier-row' );
			if ( ! rows.length ) {
				return;
			}
			idx = nextIndex( editor );
			clone = rows[ rows.length - 1 ].cloneNode( true );
			clone.querySelectorAll( '[name]' ).forEach( function ( el ) {
				el.name = el.name.replace( /\[\d+\](\[[a-z]+\])$/, '[' + idx + ']$1' );
				if ( 'SELECT' === el.tagName ) {
					el.selectedIndex = 0;
				} else {
					el.value = '';
				}
			} );
			tbody.appendChild( clone );
			clone.querySelector( 'input' ).focus();
		}

		if ( remove ) {
			e.preventDefault();
			tbody = remove.closest( 'tbody' );
			if ( tbody.querySelectorAll( '.tiercart-tier-row' ).length > 1 ) {
				remove.closest( 'tr' ).remove();
			} else {
				remove.closest( 'tr' ).querySelectorAll( 'input' ).forEach( function ( el ) {
					el.value = '';
				} );
			}
		}
	} );
}() );
