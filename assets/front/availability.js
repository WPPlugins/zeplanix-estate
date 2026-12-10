/* Zeplanix Estate – dates, room types and price overview. Month calendar from zxes/v1/calendar; the result (same markup
   as without JavaScript) from zxes/v1/availability. Without JavaScript the form is a normal GET request. */
( function () {
	'use strict';
	const cfg = window.zxesAvail || {};
	const qs = function ( o ) {
		return new URLSearchParams( o ).toString();
	};
	const get = function ( url, o ) {
		return fetch( url + ( url.indexOf( '?' ) < 0 ? '?' : '&' ) + qs( o ), { headers: { Accept: 'application/json' } } ).then( function ( r ) {
			if ( ! r.ok ) {
				throw new Error( r.status );
			}
			return r.json();
		} );
	};
	const esc = function ( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	};
	const shift = function ( ymd, n ) {
		const d = new Date( ymd + 'T12:00:00Z' );
		d.setUTCDate( d.getUTCDate() + n );
		return d.toISOString().slice( 0, 10 );
	};

	document.querySelectorAll( 'form[data-zxes-avail]' ).forEach( function ( form ) {
		const root = form.parentNode;
		const out = root.querySelector( '[data-zxes-avail-result]' );
		const cal = root.querySelector( '[data-zxes-cal]' );
		const field = function ( n ) {
			return form.querySelector( '[name="zxes_av[' + n + ']"]' );
		};
		const unit = function () {
			return field( 'unit' ).value;
		};

		/* ----- result ----- */
		form.addEventListener( 'submit', function ( event ) {
			if ( ! cfg.url || ! window.fetch || ! out ) {
				return;
			}
			event.preventDefault();
			form.setAttribute( 'aria-busy', 'true' );
			get( cfg.url, { acc: form.dataset.acc, only: form.dataset.unit || 0, unit: unit(), arrival: field( 'arrival' ).value, departure: field( 'departure' ).value, guests: field( 'guests' ).value } )
				.then( function ( j ) {
					out.innerHTML = j.html; // Server-rendered and escaped markup.
				} )
				.catch( function () {
					form.submit();
				} )
				.finally( function () {
					form.removeAttribute( 'aria-busy' );
				} );
		} );

		/* ----- month calendar (screen 01) ----- */
		if ( ! cal || ! cfg.calendar || ! window.fetch ) {
			return;
		}
		const t = JSON.parse( cal.dataset.zxesCal || '{}' );
		let month = ( field( 'arrival' ).value || '' ).slice( 0, 7 );
		let data = null;
		let focus = '';
		const status = function ( d ) {
			return t[ d.s ] || '';
		};
		const pick = function ( d ) {
			const a = field( 'arrival' ).value;
			if ( ! a || field( 'departure' ).value || d.d <= a ) {
				if ( 'open' !== d.s || ! d.arrive ) {
					cal.querySelector( '[data-cal-msg]' ).textContent = 'open' === d.s ? t.rule : '';
					return;
				}
				field( 'arrival' ).value = d.d;
				field( 'departure' ).value = '';
			} else {
				/* Departure: every night from arrival to the night before departure must be open (checked again on the server). */
				for ( let n = a; n < d.d; n = shift( n, 1 ) ) {
					const day = data.days.find( function ( x ) {
						return x.d === n;
					} );
					if ( day && 'open' !== day.s ) {
						return;
					}
				}
				field( 'departure' ).value = d.d;
			}
			focus = d.d;
			draw();
			if ( field( 'arrival' ).value && field( 'departure' ).value ) {
				form.requestSubmit ? form.requestSubmit() : form.submit();
			}
		};
		const draw = function () {
			const a = field( 'arrival' ).value;
			const dep = field( 'departure' ).value;
			const any = data.days.some( function ( d ) {
				return 'open' === d.s;
			} );
			const lead = ( new Date( data.month + '-01T12:00:00Z' ).getUTCDay() - data.start + 7 ) % 7;
			let h = '<div class="zxes-cal-head"><button type="button" data-cal-go="' + esc( data.prev ) + '"' + ( data.prev ? '' : ' disabled' ) + ' aria-label="' + esc( t.prev ) + '">‹</button><h3 aria-live="polite">' + esc( data.label ) + '</h3><button type="button" data-cal-go="' + esc( data.next ) + '"' + ( data.next ? '' : ' disabled' ) + ' aria-label="' + esc( t.next ) + '">›</button></div>';
			h += '<table role="grid" aria-label="' + esc( t.title ) + '"><thead><tr>' + data.weekdays.map( function ( w ) {
				return '<th scope="col">' + esc( w ) + '</th>';
			} ).join( '' ) + '</tr></thead><tbody><tr>';
			for ( let i = 0; i < lead; i++ ) {
				h += '<td></td>';
			}
			if ( ! data.days.some( function ( d ) {
				return d.d === focus;
			} ) ) {
				const first = data.days.find( function ( d ) {
					return 'open' === d.s;
				} );
				focus = ( first || data.days[ 0 ] ).d;
			}
			data.days.forEach( function ( d, i ) {
				if ( i && ( lead + i ) % 7 === 0 ) {
					h += '</tr><tr>';
				}
				const sel = d.d === a || d.d === dep;
				const range = a && dep && d.d > a && d.d < dep;
				h += '<td role="gridcell" aria-selected="' + ( sel ? 'true' : 'false' ) + '"><button type="button" class="is-' + esc( d.s ) + ( sel ? ' is-sel' : '' ) + ( range ? ' is-range' : '' ) + '" data-d="' + esc( d.d ) + '" tabindex="' + ( d.d === focus ? '0' : '-1' ) + '"' + ( 'out' === d.s ? ' aria-disabled="true"' : '' ) + ' aria-label="' + esc( t.day.replace( '{date}', d.label ).replace( '{status}', status( d ) ) ) + '">' + Number( d.d.slice( 8 ) ) + '</button></td>';
			} );
			h += '</tr></tbody></table><p class="zxes-cal-legend"><span class="is-open">' + esc( t.open ) + '</span> <span class="is-full">' + esc( t.full ) + '</span> <span class="is-closed">' + esc( t.closed ) + '</span></p><p class="zxes-cal-msg" role="status" data-cal-msg>' + ( any ? '' : esc( t.empty ) ) + '</p>';
			cal.innerHTML = h;
		};
		const load = function ( m, keepFocus ) {
			cal.setAttribute( 'aria-busy', 'true' );
			return get( cfg.calendar, m ? { unit: unit(), month: m } : { unit: unit() } )
				.then( function ( j ) {
					data = j;
					month = j.month;
					cal.hidden = false;
					draw();
					if ( keepFocus ) {
						const b = cal.querySelector( 'button[tabindex="0"]' );
						if ( b ) {
							b.focus();
						}
					}
				} )
				.catch( function () {
					cal.hidden = false;
					cal.innerHTML = '<p class="zxes-cal-msg" role="alert">' + esc( t.error ) + '</p>';
				} )
				.finally( function () {
					cal.removeAttribute( 'aria-busy' );
				} );
		};
		cal.addEventListener( 'click', function ( e ) {
			const go = e.target.closest( '[data-cal-go]' );
			if ( go && go.dataset.calGo ) {
				focus = '';
				load( go.dataset.calGo, false );
				return;
			}
			const b = e.target.closest( 'button[data-d]' );
			if ( b && data ) {
				const d = data.days.find( function ( x ) {
					return x.d === b.dataset.d;
				} );
				if ( d && 'out' !== d.s ) {
					pick( d );
					const nb = cal.querySelector( 'button[data-d="' + d.d + '"]' );
					if ( nb ) {
						nb.focus();
					}
				}
			}
		} );
		cal.addEventListener( 'keydown', function ( e ) {
			const b = e.target.closest( 'button[data-d]' );
			if ( ! b || ! data ) {
				return;
			}
			const rtl = !! cfg.rtl;
			const idx = data.days.findIndex( function ( x ) {
				return x.d === b.dataset.d;
			} );
			const col = ( ( new Date( data.month + '-01T12:00:00Z' ).getUTCDay() - data.start + 7 ) % 7 + idx ) % 7;
			const step = { ArrowLeft: rtl ? 1 : -1, ArrowRight: rtl ? -1 : 1, ArrowUp: -7, ArrowDown: 7, Home: -col, End: 6 - col }[ e.key ];
			if ( 'PageUp' === e.key || 'PageDown' === e.key ) {
				const m = 'PageUp' === e.key ? data.prev : data.next;
				if ( m ) {
					focus = m + b.dataset.d.slice( 7 );
					load( m, true );
				}
				e.preventDefault();
				return;
			}
			if ( undefined === step ) {
				return;
			}
			e.preventDefault();
			const target = shift( b.dataset.d, step );
			if ( target.slice( 0, 7 ) !== data.month ) {
				const m = target < b.dataset.d ? data.prev : data.next;
				if ( m ) {
					focus = target;
					load( m, true );
				}
				return;
			}
			focus = target;
			cal.querySelectorAll( 'button[data-d]' ).forEach( function ( x ) {
				x.tabIndex = x.dataset.d === target ? 0 : -1;
			} );
			const nb = cal.querySelector( 'button[data-d="' + target + '"]' );
			if ( nb ) {
				nb.focus();
			}
		} );
		field( 'unit' ).addEventListener( 'change', function () {
			load( month, false );
		} );
		load( month, false );
	} );
} )();
