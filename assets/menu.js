/**
 * Zeplanix Estate: section labels in the admin menu (1.0.5).
 * The translated labels come from wp_localize_script (zxesMenu.sec); menu.css shows them with attr(data-zxes-sec).
 */
( function () {
	'use strict';
	var data = window.zxesMenu && window.zxesMenu.sec ? window.zxesMenu.sec : {};
	function apply() {
		Object.keys( data ).forEach( function ( key ) {
			var items = document.querySelectorAll( '#toplevel_page_zxes li.zxes-sec-' + key );
			for ( var i = 0; i < items.length; i++ ) {
				items[ i ].setAttribute( 'data-zxes-sec', String( data[ key ] ) );
			}
		} );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', apply );
	} else {
		apply();
	}
}() );
