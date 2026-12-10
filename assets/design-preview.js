/**
 * Zeplanix Estate: live preview of the free themes and the page width on the Design screen.
 * The data (preview URL and nonce) comes from the hidden element #zxes-dz-data.
 */
( function () {
	'use strict';

	var form = document.querySelector( '[data-zxes-designer]' );
	if ( ! form ) {
		return;
	}
	var dataEl = document.getElementById( 'zxes-dz-data' );
	var data = {};
	try {
		data = JSON.parse( dataEl ? dataEl.textContent : '{}' );
	} catch ( e ) {
		data = {};
	}
	var frame = form.querySelector( '[data-pv]' );
	var timer;

	function preview() {
		if ( ! frame || ! data.base ) {
			return;
		}
		var theme = form.querySelector( '[name="zxes[theme]"]:checked' );
		var width = form.querySelector( '[data-width]' );
		var url = new URL( data.base );
		url.searchParams.set( 'zxes_preview', data.nonce );
		url.searchParams.set(
			'zxes_state',
			JSON.stringify( {
				theme: theme ? theme.value : '',
				width: width ? width.value : 'full'
			} )
		);
		frame.src = url.toString();
	}

	form.addEventListener( 'input', function () {
		clearTimeout( timer );
		timer = setTimeout( preview, 280 );
		var dirty = form.querySelector( '[data-dirty]' );
		if ( dirty ) {
			dirty.hidden = false;
		}
	} );

	var devices = form.querySelectorAll( '[data-dev]' );
	Array.prototype.forEach.call( devices, function ( button ) {
		button.addEventListener( 'click', function () {
			Array.prototype.forEach.call( devices, function ( other ) {
				other.setAttribute( 'aria-pressed', String( other === button ) );
			} );
			var pane = form.querySelector( '.zxes-dz-pv' );
			if ( pane ) {
				pane.dataset.dev = button.dataset.dev;
			}
		} );
	} );

	preview();
}() );
