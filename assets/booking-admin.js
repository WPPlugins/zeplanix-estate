/* Zeplanix Estate – stays: add/remove rows, confirm season deletion, warn about unsaved changes. */
( function () {
	'use strict';
	const txt = window.zxesStay || {};
	const boxes = document.querySelectorAll( '[data-zxes-stay]' );
	if ( ! boxes.length ) {
		return;
	}
	let dirty = false;
	const markDirty = function () {
		if ( dirty ) {
			return;
		}
		dirty = true;
		document.querySelectorAll( '[data-zxes-dirty]' ).forEach( function ( p ) {
			p.hidden = false;
		} );
	};
	window.addEventListener( 'beforeunload', function ( event ) {
		if ( dirty ) {
			event.preventDefault();
			event.returnValue = txt.unsaved || '';
			return txt.unsaved || '';
		}
	} );
	const form = document.getElementById( 'post' );
	if ( form ) {
		form.addEventListener( 'submit', function () {
			dirty = false;
		} );
	}
	boxes.forEach( function ( box ) {
		box.addEventListener( 'input', markDirty );
		box.addEventListener( 'change', markDirty );
		const rows = box.querySelector( '[data-zxes-rows]' );
		const tpl = box.querySelector( 'template[data-zxes-tpl]' );
		const add = box.querySelector( '[data-zxes-add]' );
		if ( add && rows && tpl ) {
			add.addEventListener( 'click', function () {
				const index = Date.now().toString( 36 ) + rows.children.length;
				const holder = document.createElement( 'div' );
				holder.innerHTML = tpl.innerHTML.split( '__i__' ).join( index );
				const row = holder.firstElementChild;
				rows.appendChild( row );
				const first = row.querySelector( 'input' );
				if ( first ) {
					first.focus();
				}
				markDirty();
			} );
		}
		box.addEventListener( 'click', function ( event ) {
			const btn = event.target.closest( '[data-zxes-remove]' );
			if ( ! btn ) {
				return;
			}
			const row = btn.closest( '[data-zxes-row]' );
			if ( ! row ) {
				return;
			}
			if ( btn.hasAttribute( 'data-zxes-confirm' ) ) {
				const nameField = row.querySelector( '[data-zxes-name]' );
				const name = nameField ? nameField.value.trim() : '';
				if ( name && ! window.confirm( ( txt.deleteSeason || '' ).split( '{name}' ).join( name ) ) ) {
					return;
				}
			}
			const next = row.nextElementSibling || row.previousElementSibling;
			row.remove();
			markDirty();
			const focus = next ? next.querySelector( 'input' ) : box.querySelector( '[data-zxes-add]' );
			if ( focus ) {
				focus.focus();
			}
		} );
	} );
} )();

/* Inventory calendar (0.9.5): one month at a time, month choice, night details, keyboard (arrows, Home/End, PageUp/PageDown), RTL. */
( function () {
	'use strict';
	document.querySelectorAll( '[data-zxes-cal]' ).forEach( function ( cal ) {
		const months = Array.prototype.slice.call( cal.querySelectorAll( 'table[data-month]' ) );
		if ( ! months.length ) {
			return;
		}
		const nav = cal.querySelector( '[data-zxes-cal-nav]' );
		const prev = cal.querySelector( '[data-zxes-cal-prev]' );
		const next = cal.querySelector( '[data-zxes-cal-next]' );
		const pick = cal.querySelector( '[data-zxes-cal-month]' );
		const detail = cal.querySelector( '[data-zxes-cal-detail]' );
		const text = cal.querySelector( '[data-zxes-cal-text]' );
		const rtl = 'rtl' === ( cal.closest( '[dir]' ) || document.documentElement ).getAttribute( 'dir' );
		let index = 0;
		const show = function ( i ) {
			index = Math.max( 0, Math.min( months.length - 1, i ) );
			months.forEach( function ( t, n ) {
				t.hidden = n !== index;
			} );
			pick.value = months[ index ].getAttribute( 'data-month' );
			prev.disabled = 0 === index;
			next.disabled = months.length - 1 === index;
		};
		const button = function ( night ) {
			return cal.querySelector( 'button[data-night="' + night + '"]' );
		};
		const select = function ( btn, focus ) {
			cal.querySelectorAll( 'button[data-night]' ).forEach( function ( b ) {
				b.tabIndex = b === btn ? 0 : -1;
				b.setAttribute( 'aria-pressed', b === btn ? 'true' : 'false' );
			} );
			show( months.indexOf( btn.closest( 'table' ) ) );
			text.textContent = btn.getAttribute( 'aria-label' );
			if ( focus ) {
				btn.focus();
			}
		};
		const shift = function ( night, days, monthsAhead ) {
			const p = night.split( '-' ).map( Number );
			let d = new Date( Date.UTC( p[ 0 ], p[ 1 ] - 1, p[ 2 ] ) );
			if ( monthsAhead ) {
				const last = new Date( Date.UTC( p[ 0 ], p[ 1 ] - 1 + monthsAhead + 1, 0 ) ).getUTCDate();
				d = new Date( Date.UTC( p[ 0 ], p[ 1 ] - 1 + monthsAhead, Math.min( p[ 2 ], last ) ) );
			} else {
				d.setUTCDate( d.getUTCDate() + days );
			}
			return d.toISOString().slice( 0, 10 );
		};
		nav.hidden = false;
		detail.hidden = false;
		cal.classList.add( 'is-paged' );
		prev.addEventListener( 'click', function () {
			show( index - 1 );
		} );
		next.addEventListener( 'click', function () {
			show( index + 1 );
		} );
		pick.addEventListener( 'change', function () {
			show( months.findIndex( function ( t ) {
				return t.getAttribute( 'data-month' ) === pick.value;
			} ) );
		} );
		cal.addEventListener( 'click', function ( event ) {
			const btn = event.target.closest( 'button[data-night]' );
			if ( btn ) {
				select( btn, false );
			}
		} );
		cal.addEventListener( 'keydown', function ( event ) {
			const btn = event.target.closest( 'button[data-night]' );
			if ( ! btn ) {
				return;
			}
			const night = btn.getAttribute( 'data-night' );
			const step = rtl ? -1 : 1;
			let target = null;
			if ( 'ArrowRight' === event.key ) {
				target = button( shift( night, step ) );
			} else if ( 'ArrowLeft' === event.key ) {
				target = button( shift( night, -step ) );
			} else if ( 'ArrowDown' === event.key ) {
				target = button( shift( night, 7 ) );
			} else if ( 'ArrowUp' === event.key ) {
				target = button( shift( night, -7 ) );
			} else if ( 'PageDown' === event.key ) {
				target = button( shift( night, 0, 1 ) );
			} else if ( 'PageUp' === event.key ) {
				target = button( shift( night, 0, -1 ) );
			} else if ( 'Home' === event.key || 'End' === event.key ) {
				const row = Array.prototype.slice.call( btn.closest( 'tr' ).querySelectorAll( 'button[data-night]' ) );
				target = 'Home' === event.key ? row[ 0 ] : row[ row.length - 1 ];
			} else {
				return;
			}
			event.preventDefault();
			if ( target ) {
				select( target, true );
			}
		} );
		const start = cal.querySelector( 'button[data-night][tabindex="0"]' );
		show( start ? months.indexOf( start.closest( 'table' ) ) : 0 );
	} );
} )();
