/**
 * Zeplanix Estate: choose the photos of a property with the WordPress media library.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var frame;
		$( '[data-zxes-gal-add]' ).on( 'click', function ( e ) {
			e.preventDefault();
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}
			frame = frame || window.wp.media( { multiple: 'add', library: { type: 'image' } } );
			frame.off( 'select' ).on( 'select', function () {
				var ids = [];
				var list = $( '[data-zxes-gal]' ).empty();
				frame.state().get( 'selection' ).each( function ( item ) {
					var a = item.toJSON();
					var src = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
					ids.push( a.id );
					list.append( $( '<img>', { src: src, alt: '' } ) );
				} );
				$( '[data-zxes-gallery]' ).val( ids.join( ',' ) );
			} );
			frame.open();
		} );
	} );
}( jQuery ) );
