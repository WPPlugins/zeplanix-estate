/* Zeplanix Estate · preview the photo settings before saving. */
( function () {
	'use strict';
	const section = document.querySelector( '[data-zxes-photo-settings]' );
	if ( ! section ) {
		return;
	}
	const config = section.querySelector( '[data-photo-preview-data]' );
	const fields = Array.from( section.querySelectorAll( '[data-zxes-photo-option]' ) );
	const autoplay = section.querySelector( '[data-zxes-photo-option="autoplay"]' );
	const mode = section.querySelector( '[data-zxes-photo-option="mode"]' );
	const frame = section.querySelector( '[data-photo-preview-frame]' );
	const data = config ? JSON.parse( config.textContent ) : null;
	let view = data?.property ? 'property' : 'overview';
	let timer;

	function refresh() {
		autoplay.disabled = mode.value === 'viewer';
		if ( ! data || ! frame ) {
			return;
		}
		clearTimeout( timer );
		timer = setTimeout( () => {
			const photos = Object.fromEntries( fields.map( ( field ) => [ field.dataset.zxesPhotoOption, field.value ] ) );
			const url = new URL( data[ view ], window.location.href );
			url.searchParams.set( 'zxes_preview', data.nonce );
			url.searchParams.set( 'zxes_state', JSON.stringify( { ...data.state, photos } ) );
			if ( view === 'property' ) {
				url.hash = 'zxes-property-photos';
			}
			frame.src = url.href;
		}, 200 );
	}

	section.addEventListener( 'change', ( event ) => {
		if ( event.target.matches( '[data-zxes-photo-option]' ) ) {
			refresh();
		}
	} );
	section.querySelectorAll( '[data-photo-preview]' ).forEach( ( button, _, buttons ) => {
		button.addEventListener( 'click', () => {
			view = button.dataset.photoPreview;
			buttons.forEach( ( item ) => item.setAttribute( 'aria-pressed', String( item === button ) ) );
			refresh();
		} );
	} );
	refresh();
} )();
