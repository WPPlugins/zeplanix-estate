( function () {
	document.querySelectorAll( '.zxes-front [data-autosubmit]' ).forEach( function ( s ) {
		s.addEventListener( 'change', function () { s.form.submit(); } );
	} );
} )();
/* Favourites: kept in this browser only (no account, no cookie). */
( function () {
	var KEY = 'zxesFav', list = [];
	try { list = JSON.parse( localStorage.getItem( KEY ) || '[]' ).filter( function ( n ) { return n > 0; } ).slice( 0, 60 ); } catch ( e ) { list = []; }
	function save() { try { localStorage.setItem( KEY, JSON.stringify( list ) ); } catch ( e ) {} }
	function paint() {
		document.querySelectorAll( '.zxes-front [data-fav]' ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', list.indexOf( +b.getAttribute( 'data-fav' ) ) > -1 ? 'true' : 'false' ); } );
		document.querySelectorAll( '.zxes-front [data-favs]' ).forEach( function ( a ) {
			a.hidden = ! list.length;
			a.querySelector( 'b' ).textContent = list.length;
			var u = new URL( a.href, location.href ); u.searchParams.set( 'zx_fav', list.join( ',' ) ); a.href = u.toString();
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.zxes-front [data-fav]' );
		if ( ! b ) { return; }
		e.preventDefault();
		var id = +b.getAttribute( 'data-fav' ), i = list.indexOf( id );
		if ( i > -1 ) { list.splice( i, 1 ); } else { list.unshift( id ); }
		save(); paint();
	} );
	paint();
} )();
/* Compare (max 3), recently viewed and grid/list. Browser storage only. */
( function () {
	function get( k ) { try { return JSON.parse( localStorage.getItem( k ) || '[]' ).filter( function ( n ) { return n > 0; } ); } catch ( e ) { return []; } }
	function put( k, v ) { try { localStorage.setItem( k, JSON.stringify( v ) ); } catch ( e ) {} }
	var cmp = get( 'zxesCmp' ).slice( 0, 3 ), tray = document.querySelector( '.zxes-front [data-tray]' );
	function paint() {
		document.querySelectorAll( '.zxes-front [data-cmp]' ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', cmp.indexOf( +b.getAttribute( 'data-cmp' ) ) > -1 ? 'true' : 'false' ); } );
		if ( ! tray ) { return; }
		tray.hidden = ! cmp.length;
		tray.querySelector( '[data-tray-n]' ).textContent = cmp.length + ' / 3';
		var go = tray.querySelector( '[data-cmp-go]' ), u = new URL( go.href, location.href );
		u.searchParams.set( 'zx_cmp', cmp.join( ',' ) ); go.href = u.toString();
		go.classList.toggle( 'is-off', cmp.length < 2 );
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.zxes-front [data-cmp]' ), x = e.target.closest( '[data-cmp-clear]' ), v = e.target.closest( '.zxes-front [data-view]' );
		if ( b ) {
			var id = +b.getAttribute( 'data-cmp' ), i = cmp.indexOf( id );
			if ( i > -1 ) { cmp.splice( i, 1 ); } else { cmp.push( id ); if ( cmp.length > 3 ) { cmp.shift(); } }
			put( 'zxesCmp', cmp ); paint();
		if ( x ) { cmp = []; put( 'zxesCmp', cmp ); paint(); }
			e.preventDefault();
		}
		if ( v ) {
			document.querySelectorAll( '.zxes-front [data-view]' ).forEach( function ( o ) { o.setAttribute( 'aria-pressed', o === v ? 'true' : 'false' ); } );
			document.querySelectorAll( '.zxes-front .es-grid:not(.es-mini)' ).forEach( function ( g ) { g.setAttribute( 'data-view', v.getAttribute( 'data-view' ) ); } );
			try { localStorage.setItem( 'zxesView', v.getAttribute( 'data-view' ) ); } catch ( err ) {}
		}
	} );
	try { var sv = localStorage.getItem( 'zxesView' ); if ( sv === 'list' ) { var lb = document.querySelector( '.zxes-front [data-view="list"]' ); if ( lb && lb.tagName === 'BUTTON' ) { lb.click(); } } } catch ( e ) {}
	paint();
	/* recently viewed */
	var single = document.querySelector( '.zxes-single[data-id]' ), seen = get( 'zxesSeen' );
	if ( single ) {
		var sid = +single.getAttribute( 'data-id' );
		seen = [ sid ].concat( seen.filter( function ( n ) { return n !== sid; } ) ).slice( 0, 8 );
		put( 'zxesSeen', seen );
	}
	var box = document.querySelector( '.zxes-front [data-seen]' );
	if ( box && seen.length && window.fetch ) {
		var root = ( document.querySelector( 'link[rel="https://api.w.org/"]' ) || {} ).href || '/wp-json/';
		fetch( root + 'zxes/v1/cards?ids=' + seen.slice( 0, 4 ).join( ',' ) ).then( function ( r ) { return r.json(); } ).then( function ( d ) {
			if ( d && d.html ) { box.querySelector( '[data-seen-grid]' ).innerHTML = d.html; box.hidden = false; }
		} ).catch( function () {} );
	}
} )();
/* Property page: read more and print/brochure. */
( function () {
	var lux = document.querySelector( '.zxes-lux' );
	if ( ! lux ) { return; }
	lux.addEventListener( 'click', function ( e ) {
		var p = e.target.closest( '[data-print]' ), m = e.target.closest( '[data-more-btn]' );
		if ( p ) { window.print(); }
		if ( m ) { lux.querySelector( '[data-more]' ).classList.add( 'is-open' ); m.hidden = true; }
	} );
	var more = lux.querySelector( '[data-more]' ), btn = lux.querySelector( '[data-more-btn]' );
	if ( more && btn && more.scrollHeight > 260 ) { more.classList.add( 'is-clip' ); btn.hidden = false; }
} )();
