/* Zeplanix Estate photo galleries. Responsive images outside the first slide load on demand. */
( function () {
	'use strict';

	const states = new WeakMap();
	const reduced = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	const hover = window.matchMedia( '(hover: hover)' );
	const modalSupported = typeof HTMLDialogElement !== 'undefined' && typeof HTMLDialogElement.prototype.showModal === 'function';
	let activeViewer = null;
	let gesture = null;
	let blockedClick = null;

	function setPlaying( state, playing ) {
		state.playing = playing && ! reduced.matches;
		const button = state.root.querySelector( '[data-photo-play]' );
		if ( button ) {
			button.hidden = reduced.matches;
			button.setAttribute( 'aria-label', state.playing ? state.root.dataset.photoPauseLabel : state.root.dataset.photoPlayLabel );
			button.querySelector( '[data-photo-play-icon]' ).hidden = state.playing;
			button.querySelector( '[data-photo-pause-icon]' ).hidden = ! state.playing;
		}
	}

	function init( root ) {
		if ( states.has( root ) ) {
			return states.get( root );
		}
		const frames = Array.from( root.querySelectorAll( ':scope > template[data-photo-frame]' ) );
		const first = root.querySelector( '[data-photo-stage] img' );
		if ( ! frames.length || ! first ) {
			return null;
		}
		const state = { root, frames, first: first.cloneNode( true ), index: 0, visible: 0, ticket: 0, playing: false, dialog: null, inView: true };
		states.set( root, state );
		root.querySelectorAll( '[data-photo-controls]' ).forEach( ( el ) => { el.hidden = false; } );
		if ( ! modalSupported ) {
			root.querySelectorAll( 'button[data-photo-open]' ).forEach( ( el ) => { el.hidden = true; } );
		}
		const interval = Number( root.dataset.photoAutoplay ) * 1000;
		if ( interval > 0 && frames.length > 1 ) {
			setPlaying( state, true );
			root.addEventListener( 'focusin', ( event ) => {
				if ( ! event.target.closest( '[data-photo-play]' ) ) {
					setPlaying( state, false );
				}
			} );
			reduced.addEventListener( 'change', () => setPlaying( state, false ) );
			if ( 'IntersectionObserver' in window ) {
				const observer = new IntersectionObserver( ( entries ) => { state.inView = entries[0].isIntersecting; }, { threshold: 0.35 } );
				observer.observe( root.querySelector( '[data-photo-stage]' ) );
			}
			const timer = window.setInterval( () => {
				if ( ! root.isConnected ) {
					window.clearInterval( timer );
				} else if ( state.playing && state.inView && ! document.hidden && ! state.dialog && ( ! hover.matches || ! root.matches( ':hover' ) ) ) {
					select( state, state.index + 1, 1, false );
				}
			}, interval );
		}
		return state;
	}

	function stateFor( target ) {
		if ( ! ( target instanceof Element ) ) {
			return null;
		}
		const viewer = target.closest( '.zxps-viewer' );
		if ( viewer ) {
			return activeViewer;
		}
		const root = target.closest( '[data-photo]' ) || target.closest( '.es-card' )?.querySelector( '[data-photo="card"]' );
		return root ? init( root ) : null;
	}

	function photo( state, index, viewer ) {
		const frame = state.frames[ index ];
		const original = index ? frame.content.querySelector( 'img' ) : state.first;
		const image = document.importNode( original, true );
		image.loading = 'eager';
		image.removeAttribute( 'fetchpriority' );
		if ( viewer ) {
			image.sizes = '(max-width: 1500px) 92vw, 1400px';
		}
		return image;
	}

	function load( image ) {
		return image.decode ? image.decode().then( () => true, () => false ) : Promise.resolve( true );
	}

	function put( state, scope, image, step, ok ) {
		const stage = scope.querySelector( '[data-photo-stage]' );
		const media = stage.querySelector( '[data-photo-open]' ) || stage;
		const outgoing = media.querySelector( 'img:last-of-type' );
		if ( media.matches( 'a' ) ) {
			media.href = state.frames[ state.index ].dataset.photoSrc;
		}
		if ( ! ok ) {
			const fallback = document.createElement( 'span' );
			fallback.className = 'zxps-empty zxps-photo-error';
			fallback.textContent = state.root.dataset.photoUnavailable;
			media.replaceChildren( fallback );
			return;
		}
		const effect = state.root.dataset.photoEffect;
		if ( ! outgoing || reduced.matches || effect === 'none' || typeof image.animate !== 'function' ) {
			media.replaceChildren( image );
			return;
		}
		media.replaceChildren( outgoing, image );
		const offset = effect === 'slide' ? ( step >= 0 ? '12%' : '-12%' ) : '0';
		const animation = image.animate(
			[ { opacity: 0, transform: 'translateX(' + offset + ')' }, { opacity: 1, transform: 'none' } ],
			{ duration: 300, easing: 'cubic-bezier(.2,.68,.24,1)' }
		);
		animation.finished.then( () => {
			if ( outgoing.parentElement === media && media.lastElementChild === image ) {
				outgoing.remove();
			}
		} ).catch( () => {} );
	}

	function paint( state, scope, announce ) {
		const index = state.visible;
		scope.querySelectorAll( '[data-photo-index]' ).forEach( ( el ) => {
			el.setAttribute( 'aria-current', String( Number( el.dataset.photoIndex ) === index ) );
		} );
		const number = scope.querySelector( '[data-photo-number]' );
		if ( number ) {
			number.textContent = index + 1;
		}
		if ( announce ) {
			const status = scope.querySelector( '[data-photo-status]' );
			if ( status ) {
				status.textContent = state.root.dataset.photoLabel.replace( '%d', index + 1 );
			}
		}
		const rail = scope.querySelector( '[data-photo-thumbs]' );
		const thumb = rail?.querySelector( '[aria-current="true"]' );
		if ( thumb ) {
			const outer = rail.getBoundingClientRect();
			const inner = thumb.getBoundingClientRect();
			const shift = inner.left < outer.left ? inner.left - outer.left - 4 : Math.max( 0, inner.right - outer.right + 4 );
			if ( shift ) {
				rail.scrollBy( { left: shift } );
			}
		}
	}

	async function select( state, requested, step, manual = true ) {
		const viewerOnly = state.root.dataset.photoMode === 'viewer';
		if ( viewerOnly && ! state.dialog ) {
			return;
		}
		if ( manual ) {
			setPlaying( state, false );
		}
		const total = state.frames.length;
		const index = ( ( requested % total ) + total ) % total;
		const ticket = ++state.ticket;
		state.index = index;
		const image = viewerOnly ? null : photo( state, index, false );
		const dialog = state.dialog;
		const large = dialog ? photo( state, index, true ) : null;
		const loaded = await Promise.all( [ image ? load( image ) : true, large ? load( large ) : true ] );
		if ( ticket !== state.ticket || ! state.root.isConnected ) {
			return;
		}
		state.visible = index;
		if ( image ) {
			state.root.dataset.i = index;
			put( state, state.root, image, step, loaded[0] );
			paint( state, state.root, manual && ! dialog );
		}
		if ( dialog && state.dialog === dialog ) {
			resetZoom( dialog );
			put( state, dialog, large, step, loaded[1] );
			paint( state, dialog, manual );
		}
	}

	function resetZoom( dialog ) {
		dialog.classList.remove( 'is-zoomed' );
		dialog.querySelector( '[data-photo-zoom]' ).setAttribute( 'aria-pressed', 'false' );
		dialog.style.removeProperty( '--zxps-origin' );
	}

	function openViewer( state, trigger, index = state.index ) {
		const template = state.root.querySelector( 'template[data-photo-viewer]' );
		if ( ! modalSupported || ! template || activeViewer ) {
			return false;
		}
		setPlaying( state, false );
		const dialog = template.content.firstElementChild.cloneNode( true );
		dialog.dir = getComputedStyle( state.root ).direction;
		const thumbs = state.root.querySelector( '[data-photo-thumbs]' );
		if ( thumbs ) {
			dialog.querySelector( '.zxps-viewer-foot' ).prepend( thumbs.cloneNode( true ) );
		}
		dialog.querySelectorAll( '[data-photo-controls]' ).forEach( ( el ) => { el.hidden = false; } );
		document.body.append( dialog );
		state.dialog = dialog;
		activeViewer = state;
		if ( state.root.dataset.photoMode === 'viewer' ) {
			state.index = state.visible = index;
		}
		dialog.addEventListener( 'close', () => {
			state.dialog = null;
			if ( state.root.dataset.photoMode === 'viewer' ) {
				state.index = state.visible = 0;
				state.ticket++;
			}
			activeViewer = null;
			dialog.remove();
			document.documentElement.classList.remove( 'zxps-viewing' );
			trigger.focus( { preventScroll: true } );
		}, { once: true } );
		dialog.addEventListener( 'click', ( event ) => {
			if ( event.target === dialog ) {
				dialog.close();
			}
		} );
		dialog.showModal();
		document.documentElement.classList.add( 'zxps-viewing' );
		paint( state, dialog, false );
		const selected = state.index;
		const image = photo( state, selected, true );
		load( image ).then( ( ok ) => {
			if ( state.dialog === dialog && selected === state.index && ! dialog.querySelector( '[data-photo-stage] img' ) ) {
				put( state, dialog, image, 0, ok );
			}
		} );
		return true;
	}

	document.addEventListener( 'click', ( event ) => {
		if ( blockedClick && Date.now() < blockedClick.until && stateFor( event.target ) === blockedClick.state ) {
			event.preventDefault();
			event.stopPropagation();
		}
	}, true );

	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '[data-photo-prev],[data-photo-next],[data-photo-index],[data-photo-open],[data-photo-close],[data-photo-play],[data-photo-zoom]' );
		if ( ! button ) {
			return;
		}
		const state = stateFor( button );
		if ( ! state ) {
			return;
		}
		if ( event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
			return;
		}
		const jump = button.hasAttribute( 'data-photo-index' );
		const openThumb = jump && state.root.dataset.photoMode === 'viewer' && ! state.dialog;
		if ( button.hasAttribute( 'data-photo-open' ) || openThumb ) {
			if ( openViewer( state, button, openThumb ? Number( button.dataset.photoIndex ) : state.index ) ) {
				event.preventDefault();
			}
			return;
		}
		event.preventDefault();
		if ( button.hasAttribute( 'data-photo-close' ) ) {
			state.dialog.close();
		} else if ( button.hasAttribute( 'data-photo-play' ) ) {
			setPlaying( state, ! state.playing );
		} else if ( button.hasAttribute( 'data-photo-zoom' ) ) {
			const zoomed = state.dialog.classList.toggle( 'is-zoomed' );
			button.setAttribute( 'aria-pressed', String( zoomed ) );
		} else if ( button.hasAttribute( 'data-photo-index' ) ) {
			const index = Number( button.dataset.photoIndex );
			select( state, index, index - state.index );
		} else {
			const step = button.hasAttribute( 'data-photo-next' ) ? 1 : -1;
			select( state, state.index + step, step );
		}
	} );

	document.addEventListener( 'keydown', ( event ) => {
		if ( ! [ 'ArrowLeft', 'ArrowRight', 'Home', 'End' ].includes( event.key ) ) {
			return;
		}
		const state = stateFor( event.target );
		if ( ! state || state.frames.length < 2 || ( state.root.dataset.photoMode === 'viewer' && ! state.dialog ) ) {
			return;
		}
		event.preventDefault();
		const rtl = getComputedStyle( state.root ).direction === 'rtl';
		const step = ( event.key === 'ArrowLeft' ? -1 : 1 ) * ( rtl ? -1 : 1 );
		const index = event.key === 'Home' ? 0 : event.key === 'End' ? state.frames.length - 1 : state.index + step;
		select( state, index, step );
	} );

	document.addEventListener( 'pointerdown', ( event ) => {
		blockedClick = null;
		if ( event.pointerType === 'mouse' || ! event.isPrimary || event.target.closest( 'button,[data-photo-index]' ) ) {
			return;
		}
		const state = stateFor( event.target );
		if ( ! state || state.frames.length < 2 || ( state.root.dataset.photoMode === 'viewer' && ! state.dialog ) || state.dialog?.classList.contains( 'is-zoomed' ) ) {
			return;
		}
		const scope = state.dialog || state.root;
		const stage = scope.querySelector( '[data-photo-stage]' ).getBoundingClientRect();
		if ( event.clientX >= stage.left && event.clientX <= stage.right && event.clientY >= stage.top && event.clientY <= stage.bottom ) {
			gesture = { state, x: event.clientX, y: event.clientY, id: event.pointerId };
		}
	} );
	document.addEventListener( 'pointercancel', () => { gesture = null; } );
	document.addEventListener( 'pointerup', ( event ) => {
		if ( ! gesture || event.pointerId !== gesture.id ) {
			return;
		}
		const { state, x, y } = gesture;
		gesture = null;
		const distance = event.clientX - x;
		if ( Math.abs( distance ) > 40 && Math.abs( distance ) > Math.abs( event.clientY - y ) * 1.4 ) {
			blockedClick = { state, until: Date.now() + 350 };
			const step = ( distance < 0 ? 1 : -1 ) * ( getComputedStyle( state.root ).direction === 'rtl' ? -1 : 1 );
			select( state, state.index + step, step );
		}
	} );
	document.addEventListener( 'pointermove', ( event ) => {
		const stage = event.target.closest( '.zxps-viewer.is-zoomed [data-photo-stage]' );
		if ( stage ) {
			const rect = stage.getBoundingClientRect();
			const percent = ( value ) => Math.max( 0, Math.min( 100, value ) ) + '%';
			stage.closest( '.zxps-viewer' ).style.setProperty( '--zxps-origin', percent( ( event.clientX - rect.left ) / rect.width * 100 ) + ' ' + percent( ( event.clientY - rect.top ) / rect.height * 100 ) );
		}
	} );

	document.querySelectorAll( '[data-photo]' ).forEach( init );
	document.querySelectorAll( '[data-seen-grid]' ).forEach( ( grid ) => {
		new MutationObserver( () => grid.querySelectorAll( '[data-photo]' ).forEach( init ) ).observe( grid, { childList: true } );
	} );
} )();
