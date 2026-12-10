/* Zeplanix Estate – map (Leaflet, bundled). Tiles load only after consent ("Show map"), unless the owner chose "auto". */
( function () {
	if ( ! window.L ) { return; }
	var KEY = 'zxesMapOk';
	function remembered() { try { return localStorage.getItem( KEY ) === '1'; } catch ( e ) { return false; } }
	function json( el, sel ) { try { return JSON.parse( el.querySelector( sel ).textContent ); } catch ( e ) { return null; } }
	function esc( s ) { return String( s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } ); }

	function init( box ) {
		if ( box.zxMap ) { return; }
		var pts = json( box, '[data-map-pts]' ) || [], txt = json( box, '[data-map-txt]' ) || {}, one = box.classList.contains( 'es-map-one' );
		var gate = box.querySelector( '[data-map-gate]' ), canvas = document.createElement( 'div' );
		canvas.className = 'es-map-c';
		box.insertBefore( canvas, box.firstChild );
		if ( gate ) { gate.hidden = true; }
		box.classList.add( 'is-on' );
		var map = L.map( canvas, { scrollWheelZoom: false, zoomControl: false, attributionControl: true } );
		box.zxMap = map;
		map.attributionControl.setPrefix( '' );
		L.control.zoom( { position: 'bottomright', zoomInTitle: txt.in || '+', zoomOutTitle: txt.out || '-' } ).addTo( map );
		L.tileLayer( box.getAttribute( 'data-tiles' ), { maxZoom: 19, attribution: esc( box.getAttribute( 'data-attrib' ) || '' ) } ).addTo( map );
		var marks = {}, bounds = [], layer = L.layerGroup().addTo( map ), groups = L.layerGroup().addTo( map );
		pts.forEach( function ( p ) {
			var ll = [ p.la, p.ln ], m;
			bounds.push( ll );
			if ( one && p.a ) {
				m = L.circle( ll, { radius: +box.getAttribute( 'data-radius' ) || 600, className: 'es-map-zone', weight: 2 } );
			} else {
				var html = one ? '<span class="es-pin-dot"></span>' : '<span class="es-pin">' + esc( p.p ) + '</span>';
				m = L.marker( ll, { icon: L.divIcon( { className: 'es-pin-w', html: html, iconSize: null } ), keyboard: true, title: p.t, alt: p.t } );
			}
			if ( ! one ) {
				m.bindPopup( '<a class="es-pop" href="' + esc( p.u ) + '">' + ( p.i ? '<img src="' + esc( p.i ) + '" alt="">' : '' ) + '<b>' + esc( p.t ) + '</b><span>' + esc( p.p ) + '</span><em>' + esc( txt.view || '' ) + ' ' + ( /^<svg [^<>]*><path [^<>]*\/><\/svg>$/.test( txt.arrow || '' ) ? txt.arrow : '' ) + '</em></a>', { closeButton: false, maxWidth: 240, className: 'es-popw' } );
			}
			m.zxLL = ll;
			marks[ p.id ] = m;
			layer.addLayer( m );
		} );
		/* Labels that would overlap are grouped into one count bubble; a click zooms in. */
		function regroup() {
			if ( one ) { return; }
			groups.clearLayers();
			var cl = [];
			Object.keys( marks ).forEach( function ( id ) {
				var m = marks[ id ], pt = map.latLngToLayerPoint( m.zxLL ), hit = null;
				for ( var i = 0; i < cl.length; i++ ) { if ( Math.abs( cl[ i ].pt.x - pt.x ) < 92 && Math.abs( cl[ i ].pt.y - pt.y ) < 34 ) { hit = cl[ i ]; break; } }
				if ( hit ) { hit.m.push( m ); } else { cl.push( { pt: pt, m: [ m ] } ); }
			} );
			cl.forEach( function ( c ) {
				var many = c.m.length > 1;
				c.m.forEach( function ( m ) { if ( many ) { layer.removeLayer( m ); } else if ( ! layer.hasLayer( m ) ) { layer.addLayer( m ); } } );
				if ( many ) {
					var b = L.latLngBounds( c.m.map( function ( m ) { return m.zxLL; } ) );
					L.marker( b.getCenter(), { icon: L.divIcon( { className: 'es-pin-w', html: '<span class="es-pin es-pin-n">' + c.m.length + '</span>', iconSize: null } ), keyboard: true, title: String( c.m.length ) } )
						.on( 'click', function () { map.fitBounds( b, { padding: [ 60, 60 ], maxZoom: Math.min( 18, map.getZoom() + 3 ) } ); } )
						.addTo( groups );
				}
			} );
		}
		map.on( 'zoomend', regroup );
		var q = new URLSearchParams( location.search ), bb = ( q.get( 'zx_bbox' ) || '' ).split( ',' ).map( Number );
		if ( ! one && bb.length === 4 && bb.every( isFinite ) ) {
			map.fitBounds( [ [ bb[ 0 ], bb[ 1 ] ], [ bb[ 2 ], bb[ 3 ] ] ] );
		} else if ( bounds.length === 1 ) {
			map.setView( bounds[ 0 ], one ? ( pts[ 0 ].a ? 14 : 15 ) : 13 );
		} else {
			map.fitBounds( bounds, { padding: [ 40, 40 ], maxZoom: 14 } );
		}
		regroup();
		/* "Search in this area" after the visitor moves the map. */
		var area = box.querySelector( '[data-map-area]' ), ready = false;
		setTimeout( function () { ready = true; }, 600 );
		map.on( 'moveend', function () { if ( ready && area ) { area.hidden = false; } } );
		if ( area ) {
			area.addEventListener( 'click', function () {
				var b = map.getBounds(), u = new URL( location.href ), r = function ( n ) { return Math.round( n * 1e4 ) / 1e4; };
				u.searchParams.set( 'zx_bbox', [ r( b.getSouth() ), r( b.getWest() ), r( b.getNorth() ), r( b.getEast() ) ].join( ',' ) );
				u.searchParams.set( 'zx_view', 'map' );
				u.searchParams.delete( 'zx_pg' );
				location.href = u.toString();
			} );
		}
		/* Card ↔ label highlight. */
		var root = box.closest( '.zxes-front' );
		if ( root && ! one ) {
			root.querySelectorAll( '.es-mapwrap .es-card' ).forEach( function ( c ) {
				var f = c.querySelector( '[data-fav]' ), id = f ? +f.getAttribute( 'data-fav' ) : 0, m = marks[ id ];
				if ( ! m || ! m.getElement ) { return; }
				c.addEventListener( 'mouseenter', function () { var e = m.getElement(); if ( e ) { e.classList.add( 'is-hot' ); } m.setZIndexOffset( 1000 ); } );
				c.addEventListener( 'mouseleave', function () { var e = m.getElement(); if ( e ) { e.classList.remove( 'is-hot' ); } m.setZIndexOffset( 0 ); } );
			} );
		}
	}

	document.querySelectorAll( '.zxes-front [data-map]' ).forEach( function ( box ) {
		if ( box.getAttribute( 'data-consent' ) === 'auto' || remembered() ) { init( box ); return; }
		var ok = box.querySelector( '[data-map-ok]' );
		if ( ok ) {
			ok.addEventListener( 'click', function () {
				var keep = box.querySelector( '[data-map-keep]' );
				if ( keep && keep.checked ) { try { localStorage.setItem( KEY, '1' ); } catch ( e ) {} }
				document.querySelectorAll( '.zxes-front [data-map]' ).forEach( init );
			} );
		}
	} );
} )();
