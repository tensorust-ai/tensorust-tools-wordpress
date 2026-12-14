/**
 * Front-end behaviour for Tensorust Tools. Talks only to this site's REST API
 * (/wp-json/tensorust-tools/v1/...). All data is written with textContent.
 */
( function ( wp ) {
	'use strict';

	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var apiFetch = wp.apiFetch;
	var NS = '/tensorust-tools/v1';

	function make( tag, className, text ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text !== undefined && text !== null ) {
			node.textContent = String( text );
		}
		return node;
	}

	function clear( node ) {
		while ( node.firstChild ) {
			node.removeChild( node.firstChild );
		}
	}

	function safeLink( url, text ) {
		var a = make( 'a', '', text );
		if ( /^https?:\/\//i.test( url || '' ) ) {
			a.href = url;
			a.target = '_blank';
			a.rel = 'noopener nofollow';
		}
		return a;
	}

	function errorText( err ) {
		return ( err && err.message ) || __( 'Something went wrong. Please try again.', 'tensorust-tools' );
	}

	function usd( value ) {
		var digits = 2;
		if ( value !== 0 && Math.abs( value ) < 0.01 ) {
			digits = 6;
		} else if ( Math.abs( value ) < 1 ) {
			digits = 4;
		}
		try {
			return new Intl.NumberFormat( undefined, {
				style: 'currency',
				currency: 'USD',
				minimumFractionDigits: 2,
				maximumFractionDigits: digits,
			} ).format( value );
		} catch ( e ) {
			return '$' + value.toFixed( digits );
		}
	}

	/* Price table filter. */
	function initFilters() {
		document.querySelectorAll( '.tensorust-tools__filter' ).forEach( function ( input ) {
			var root = input.closest( '.tensorust-tools' );
			var rows = root ? root.querySelectorAll( 'tbody tr' ) : [];
			input.addEventListener( 'input', function () {
				var q = input.value.trim().toLowerCase();
				rows.forEach( function ( row ) {
					row.hidden = q !== '' && ( row.getAttribute( 'data-search' ) || '' ).indexOf( q ) === -1;
				} );
			} );
		} );
	}

	/* Cost calculator. */
	var pricesPromise = null;
	function loadPrices() {
		if ( ! pricesPromise ) {
			pricesPromise = apiFetch( { path: NS + '/prices' } );
		}
		return pricesPromise;
	}

	function costPerRequest( row, input, output, cachedShare ) {
		var inPrice = row[ 3 ];
		var outPrice = row[ 4 ];
		var cachePrice = row[ 5 ] === null || row[ 5 ] === undefined ? inPrice : row[ 5 ];
		var cached = input * cachedShare;
		return ( ( input - cached ) * inPrice + cached * cachePrice + output * outPrice ) / 1e6;
	}

	function initCalculator( form ) {
		var root = form.closest( '.tensorust-tools' );
		var result = root.querySelector( '.tensorust-tools__result' );
		var select = form.querySelector( 'select[name="model"]' );
		var rows = [];

		function value( name ) {
			var v = parseFloat( form.querySelector( '[name="' + name + '"]' ).value );
			return isNaN( v ) || v < 0 ? 0 : v;
		}

		function render() {
			var row = rows[ select.value ];
			clear( result );
			if ( ! row ) {
				return;
			}
			var input = value( 'input' );
			var output = value( 'output' );
			var requests = value( 'requests' );
			var share = Math.min( value( 'cached' ), 100 ) / 100;
			var per = costPerRequest( row, input, output, share );

			var dl = make( 'dl', 'tensorust-tools__totals' );
			[
				[ __( 'Per request', 'tensorust-tools' ), per ],
				[ __( 'Per day', 'tensorust-tools' ), per * requests ],
				[ __( 'Per month (30 days)', 'tensorust-tools' ), per * requests * 30 ],
			].forEach( function ( pair ) {
				dl.appendChild( make( 'dt', '', pair[ 0 ] ) );
				dl.appendChild( make( 'dd', '', usd( pair[ 1 ] ) ) );
			} );
			result.appendChild( dl );

			var cheaper = rows
				.map( function ( r, i ) {
					return { i: i, cost: costPerRequest( r, input, output, share ) };
				} )
				.filter( function ( x ) {
					// Suggest direct providers unless the chosen model is itself a reseller route.
					var reseller = /openrouter/.test( rows[ x.i ][ 1 ] ) && ! /openrouter/.test( row[ 1 ] );
					return x.cost < per && x.i !== Number( select.value ) && ! reseller;
				} )
				.sort( function ( a, b ) {
					return a.cost - b.cost;
				} );
			var seen = {};
			var top = [];
			cheaper.forEach( function ( x ) {
				var name = rows[ x.i ][ 2 ];
				if ( top.length < 5 && ! seen[ name ] ) {
					seen[ name ] = true;
					top.push( x );
				}
			} );
			if ( top.length ) {
				result.appendChild( make( 'p', 'tensorust-tools__subhead', __( 'Lower-cost models for the same token counts (per month):', 'tensorust-tools' ) ) );
				var ul = make( 'ul' );
				top.forEach( function ( x ) {
					var r = rows[ x.i ];
					ul.appendChild( make( 'li', '', r[ 2 ] + ' (' + r[ 1 ] + '): ' + usd( x.cost * requests * 30 ) ) );
				} );
				result.appendChild( ul );
			}
		}

		loadPrices()
			.then( function ( data ) {
				rows = ( data && data.rows ) || [];
				rows.sort( function ( a, b ) {
					return a[ 1 ] === b[ 1 ] ? a[ 2 ].localeCompare( b[ 2 ] ) : a[ 1 ].localeCompare( b[ 1 ] );
				} );
				clear( select );
				var groups = {};
				var wanted = form.getAttribute( 'data-model' ) || '';
				var selected = -1;
				rows.forEach( function ( r, i ) {
					if ( ! groups[ r[ 1 ] ] ) {
						groups[ r[ 1 ] ] = document.createElement( 'optgroup' );
						groups[ r[ 1 ] ].label = r[ 1 ];
						select.appendChild( groups[ r[ 1 ] ] );
					}
					var opt = make( 'option', '', r[ 2 ] );
					opt.value = String( i );
					groups[ r[ 1 ] ].appendChild( opt );
					if ( selected === -1 && wanted && r[ 0 ] === wanted ) {
						selected = i;
					}
				} );
				if ( selected === -1 ) {
					rows.forEach( function ( r, i ) {
						if ( selected === -1 && r[ 1 ] === 'anthropic' && /sonnet/.test( r[ 0 ] ) ) {
							selected = i;
						}
					} );
				}
				select.value = String( selected === -1 ? 0 : selected );
				render();
			} )
			.catch( function ( err ) {
				clear( select );
				result.textContent = errorText( err );
			} );

		form.addEventListener( 'input', render );
		form.addEventListener( 'change', render );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			render();
		} );
	}

	/* Restricted-party check. */
	var DECISIONS = {
		hit: __( 'Listed: this name matches a restricted-party list.', 'tensorust-tools' ),
		possible: __( 'Possible match: review the entries below.', 'tensorust-tools' ),
		review: __( 'Review: confirm identity against the entries below.', 'tensorust-tools' ),
		clear: __( 'Clear: no match on the lists checked.', 'tensorust-tools' ),
		'no-match': __( 'No match on the lists checked.', 'tensorust-tools' ),
	};

	function renderRp( result, data ) {
		clear( result );
		result.appendChild( make( 'p', 'tensorust-tools__verdict tensorust-tools__verdict--' + data.decision, DECISIONS[ data.decision ] || data.decision ) );

		if ( data.reasons && data.reasons.length ) {
			var reasons = make( 'ul' );
			data.reasons.forEach( function ( r ) {
				reasons.appendChild( make( 'li', '', r ) );
			} );
			result.appendChild( reasons );
		}

		if ( data.matches && data.matches.length ) {
			var wrap = make( 'div', 'tensorust-tools__scroll' );
			var table = make( 'table', 'tensorust-tools__table' );
			var head = make( 'tr' );
			[ __( 'Listed name', 'tensorust-tools' ), __( 'List', 'tensorust-tools' ), __( 'Since', 'tensorust-tools' ), __( 'Source', 'tensorust-tools' ) ].forEach( function ( h ) {
				var th = make( 'th', '', h );
				th.scope = 'col';
				head.appendChild( th );
			} );
			var thead = make( 'thead' );
			thead.appendChild( head );
			table.appendChild( thead );
			var tbody = make( 'tbody' );
			data.matches.forEach( function ( m ) {
				var tr = make( 'tr' );
				tr.appendChild( make( 'td', '', m.name ) );
				tr.appendChild( make( 'td', '', m.list ) );
				tr.appendChild( make( 'td', '', m.since ) );
				var td = make( 'td' );
				if ( m.source ) {
					td.appendChild( safeLink( m.source, __( 'Notice', 'tensorust-tools' ) ) );
				}
				tr.appendChild( td );
				tbody.appendChild( tr );
			} );
			table.appendChild( tbody );
			wrap.appendChild( table );
			result.appendChild( wrap );
		}

		if ( data.lists_checked && data.lists_checked.length ) {
			/* translators: %s: names of the lists that were checked. */
			result.appendChild( make( 'p', 'tensorust-tools__note', sprintf( __( 'Lists checked: %s.', 'tensorust-tools' ), data.lists_checked.join( '; ' ) ) ) );
		}
		if ( data.not_checked && data.not_checked.length ) {
			/* translators: %s: data sets this free check does not cover. */
			result.appendChild( make( 'p', 'tensorust-tools__note', sprintf( __( 'Not covered by this check: %s.', 'tensorust-tools' ), data.not_checked.join( '; ' ) ) ) );
		}
		if ( data.note ) {
			result.appendChild( make( 'p', 'tensorust-tools__note', data.note ) );
		}
	}

	function initRp( form ) {
		var root = form.closest( '.tensorust-tools' );
		var result = root.querySelector( '.tensorust-tools__result' );
		var button = form.querySelector( 'button' );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var name = form.querySelector( '[name="name"]' ).value.trim();
			if ( name.length < 2 ) {
				return;
			}
			button.disabled = true;
			result.textContent = __( 'Checking...', 'tensorust-tools' );
			apiFetch( { path: NS + '/rp-check?name=' + encodeURIComponent( name ) } )
				.then( function ( data ) {
					renderRp( result, data );
				} )
				.catch( function ( err ) {
					result.textContent = errorText( err );
				} )
				.then( function () {
					button.disabled = false;
				} );
		} );
	}

	/* TFR map. */
	function describeTfr( p ) {
		var box = make( 'div' );
		box.appendChild( make( 'strong', '', ( p.type || 'TFR' ) + ' ' + ( p.notam_id || '' ) ) );
		if ( p.description ) {
			box.appendChild( make( 'div', '', p.description ) );
		}
		if ( p.floor_ft !== null && p.ceiling_ft !== null && p.floor_ft !== undefined ) {
			/* translators: 1: floor altitude in feet, 2: floor reference, 3: ceiling altitude in feet, 4: ceiling reference. */
			box.appendChild( make( 'div', '', sprintf( __( '%1$s ft %2$s to %3$s ft %4$s', 'tensorust-tools' ), p.floor_ft, p.floor_ref || '', p.ceiling_ft, p.ceiling_ref || '' ) ) );
		}
		if ( p.faa_url ) {
			box.appendChild( safeLink( p.faa_url, __( 'FAA details', 'tensorust-tools' ) ) );
		}
		return box;
	}

	function renderPoint( result, data ) {
		clear( result );
		var verdict = data.verdict || '';
		var text;
		var cls;
		if ( verdict.indexOf( 'inside' ) === 0 ) {
			text = __( 'Inside a temporary flight restriction.', 'tensorust-tools' );
			cls = 'hit';
		} else if ( verdict === 'clear' ) {
			text = __( 'No temporary flight restriction within 30 nautical miles.', 'tensorust-tools' );
			cls = 'clear';
		} else {
			text = __( 'Temporary flight restrictions nearby.', 'tensorust-tools' );
			cls = 'review';
		}
		result.appendChild( make( 'p', 'tensorust-tools__verdict tensorust-tools__verdict--' + cls, text ) );
		if ( data.tfrs && data.tfrs.length ) {
			var ul = make( 'ul' );
			data.tfrs.forEach( function ( t ) {
				var li = make( 'li' );
				var label = ( t.type || 'TFR' ) + ' ' + t.notam_id + ': ' + ( t.description || '' );
				if ( t.inside ) {
					label += ' (' + __( 'inside', 'tensorust-tools' ) + ')';
				} else {
					/* translators: %s: distance in nautical miles. */
					label += ' (' + sprintf( __( '%s nm away', 'tensorust-tools' ), Math.round( t.distance_nm * 10 ) / 10 ) + ')';
				}
				li.appendChild( make( 'span', '', label + ' ' ) );
				if ( t.faa_url ) {
					li.appendChild( safeLink( t.faa_url, __( 'FAA details', 'tensorust-tools' ) ) );
				}
				ul.appendChild( li );
			} );
			result.appendChild( ul );
		}
	}

	function initMap( node ) {
		if ( ! window.L ) {
			return;
		}
		var L = window.L;
		var root = node.closest( '.tensorust-tools' );
		var result = root.querySelector( '.tensorust-tools__result' );
		var map = L.map( node ).setView( [ parseFloat( node.getAttribute( 'data-lat' ) ), parseFloat( node.getAttribute( 'data-lon' ) ) ], parseInt( node.getAttribute( 'data-zoom' ), 10 ) );
		L.tileLayer( 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 18,
			attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
		} ).addTo( map );

		apiFetch( { path: NS + '/tfr' } )
			.then( function ( data ) {
				L.geoJSON( data, {
					style: function ( f ) {
						var active = f.properties && f.properties.active_now;
						return { color: active ? '#c62828' : '#ef6c00', weight: 1, fillOpacity: active ? 0.25 : 0.12 };
					},
					onEachFeature: function ( f, layer ) {
						layer.bindPopup( describeTfr( f.properties || {} ) );
					},
				} ).addTo( map );
			} )
			.catch( function ( err ) {
				result.textContent = errorText( err );
			} );

		var marker = null;
		map.on( 'click', function ( e ) {
			if ( marker ) {
				marker.setLatLng( e.latlng );
			} else {
				marker = L.circleMarker( e.latlng, { radius: 6, color: '#1565c0' } ).addTo( map );
			}
			result.textContent = __( 'Checking...', 'tensorust-tools' );
			apiFetch( { path: NS + '/tfr-check?lat=' + e.latlng.lat.toFixed( 5 ) + '&lon=' + L.Util.wrapNum( e.latlng.lng, [ -180, 180 ], true ).toFixed( 5 ) } )
				.then( function ( data ) {
					renderPoint( result, data );
				} )
				.catch( function ( err ) {
					result.textContent = errorText( err );
				} );
		} );
	}

	function init() {
		initFilters();
		document.querySelectorAll( '.tensorust-tools__calc' ).forEach( initCalculator );
		document.querySelectorAll( '.tensorust-tools__rp' ).forEach( initRp );
		document.querySelectorAll( '.tensorust-tools__map' ).forEach( initMap );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )( window.wp );
