/**
 * Zeplanix Estate: "Find coordinates from the address" in the property editor.
 * Only runs after the editor clicks the button: sends street, postcode, town and country to OpenStreetMap Nominatim
 * (documented under "External services" in the readme). Texts come from wp_localize_script (zxesGeo).
 */
( function () {
	'use strict';

	var msg = window.zxesGeo || {};

	function val( id ) {
		var el = document.getElementById( id );
		return el && el.value ? String( el.value ) : '';
	}

	function run( out ) {
		var query = [ 'street', 'postcode', 'town' ].map( function ( key ) {
			return val( 'zxes-f-' + key );
		} ).join( ' ' ).trim();
		var country = val( 'zxes-f-country' ).toLowerCase().replace( /[^a-z,]/g, '' );
		if ( ! query ) {
			out.textContent = msg.none || '';
			return;
		}
		out.textContent = msg.busy || '';
		var url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent( query ) + ( country ? '&countrycodes=' + encodeURIComponent( country ) : '' );
		fetch( url ).then( function ( r ) {
			return r.json();
		} ).then( function ( d ) {
			if ( ! d || ! d[ 0 ] ) {
				out.textContent = msg.none || '';
				return;
			}
			var lat = document.querySelector( '[data-zxes-geo="lat"]' );
			var lng = document.querySelector( '[data-zxes-geo="lng"]' );
			if ( lat ) {
				lat.value = ( +d[ 0 ].lat ).toFixed( 6 );
			}
			if ( lng ) {
				lng.value = ( +d[ 0 ].lon ).toFixed( 6 );
			}
			out.textContent = msg.ok || '';
		} ).catch( function () {
			out.textContent = msg.none || '';
		} );
	}

	function init() {
		var button = document.querySelector( '[data-zxes-geofind]' );
		var out = document.querySelector( '[data-zxes-geomsg]' );
		if ( ! button || ! out ) {
			return;
		}
		button.addEventListener( 'click', function () {
			run( out );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
