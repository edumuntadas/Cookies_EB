/* Cookies_EB: consentiment i activació dels scripts bloquejats. */
( function () {
	'use strict';

	var NAME = 'cookies_eb_consent';
	var config = window.cookiesEB || { version: 1, days: 180, cookies: {} };
	var categories = Object.keys( config.cookies );
	var loaded = {};

	function readConsent() {
		var match = document.cookie.match( new RegExp( '(?:^|; )' + NAME + '=([^;]*)' ) );
		if ( ! match ) {
			return null;
		}
		try {
			var data = JSON.parse( decodeURIComponent( match[ 1 ] ) );
			var expired = ! data.t || Date.now() - data.t > config.days * 864e5;
			return data.v === config.version && ! expired && data.c ? data : null;
		} catch ( e ) {
			return null;
		}
	}

	function writeConsent( choices ) {
		var value = encodeURIComponent( JSON.stringify( { v: config.version, t: Date.now(), c: choices } ) );
		var secure = location.protocol === 'https:' ? '; Secure' : '';
		document.cookie = NAME + '=' + value + '; Max-Age=' + config.days * 86400 + '; Path=/; SameSite=Lax' + secure;
	}

	/* Esborra les cookies d'una categoria (admet prefixos acabats en *). */
	function deleteCookies( patterns ) {
		var parts = location.hostname.split( '.' );
		var domains = [ '' ];
		for ( var i = 0; i < parts.length - 1; i++ ) {
			domains.push( '; Domain=.' + parts.slice( i ).join( '.' ) );
		}

		document.cookie.split( ';' ).forEach( function ( pair ) {
			var name = pair.split( '=' )[ 0 ].trim();
			var found = name !== NAME && patterns.some( function ( p ) {
				if ( p.slice( -1 ) === '*' ) {
					return p.length > 2 && name.indexOf( p.slice( 0, -1 ) ) === 0;
				}
				return name === p;
			} );
			if ( found ) {
				domains.forEach( function ( domain ) {
					document.cookie = name + '=; Max-Age=0; Path=/' + domain;
				} );
			}
		} );
	}

	/* Un <script> clonat no s'executa: cal crear-ne un de nou. */
	function runScript( old, done ) {
		var script = document.createElement( 'script' );
		Array.prototype.forEach.call( old.attributes, function ( attr ) {
			if ( attr.name !== 'type' && attr.name !== 'data-cookies-eb' ) {
				script.setAttribute( attr.name, attr.value );
			}
		} );
		var type = old.getAttribute( 'data-type' ) || old.getAttribute( 'type' );
		if ( type && type !== 'text/plain' ) {
			script.type = type;
		}
		script.text = old.text;

		/* Els externs sense async s'esperen, per respectar l'ordre. */
		var wait = script.src && ! old.hasAttribute( 'async' );
		if ( wait ) {
			script.async = false;
			script.onload = script.onerror = done;
		}
		if ( old.getAttribute( 'data-cookies-eb' ) ) {
			old.parentNode.replaceChild( script, old );
		} else {
			document.body.appendChild( script );
		}
		if ( ! wait ) {
			done();
		}
	}

	function runQueue( nodes ) {
		var node = nodes.shift();
		if ( ! node ) {
			return;
		}
		function next() {
			runQueue( nodes );
		}
		if ( node.nodeName === 'SCRIPT' ) {
			runScript( node, next );
			return;
		}
		if ( node.nodeName !== 'NOSCRIPT' ) {
			var copy = document.importNode( node, true );
			document.body.appendChild( copy );
			if ( copy.querySelectorAll ) {
				nodes = Array.prototype.slice.call( copy.querySelectorAll( 'script' ) ).map( function ( s ) {
					s.parentNode.removeChild( s );
					return s;
				} ).concat( nodes );
			}
		}
		next();
	}

	function activate( category ) {
		if ( loaded[ category ] ) {
			return;
		}
		loaded[ category ] = true;
		var selector = '[data-cookies-eb="' + category + '"]';

		var nodes = [];
		document.querySelectorAll( 'template' + selector ).forEach( function ( tpl ) {
			nodes = nodes.concat( Array.prototype.slice.call( tpl.content.childNodes ) );
		} );
		/* Elements marcats a mà dins del contingut. */
		document.querySelectorAll( 'script[type="text/plain"]' + selector ).forEach( function ( s ) {
			nodes.push( s );
		} );
		document.querySelectorAll( '[data-cookies-eb-src]' + selector ).forEach( function ( el ) {
			el.setAttribute( 'src', el.getAttribute( 'data-cookies-eb-src' ) );
		} );
		runQueue( nodes );
	}

	function apply( choices ) {
		categories.forEach( function ( category ) {
			if ( choices[ category ] ) {
				activate( category );
			} else {
				deleteCookies( config.cookies[ category ] );
			}
		} );
	}

	function init() {
		var banner = document.getElementById( 'cookies-eb' );
		if ( ! banner ) {
			return;
		}
		var panel = banner.querySelector( '.cookies-eb-categories' );
		var close = banner.querySelector( '.cookies-eb-close' );
		var floating = document.querySelector( '.cookies-eb-floating' );
		var configButton = banner.querySelector( '[data-action="config"]' );
		var saveButton = banner.querySelector( '[data-action="save"]' );
		var inputs = banner.querySelectorAll( 'input[value]' );

		function showPanel( open ) {
			panel.hidden = ! open;
			saveButton.hidden = ! open;
			configButton.hidden = open;
			configButton.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}

		function toggle( visible ) {
			banner.hidden = ! visible;
			if ( floating ) {
				floating.hidden = visible;
			}
		}

		function open( withPanel ) {
			var consent = readConsent();
			inputs.forEach( function ( input ) {
				input.checked = !! ( consent && consent.c[ input.value ] );
			} );
			close.hidden = ! consent;
			showPanel( withPanel );
			toggle( true );
		}

		function save( choices ) {
			writeConsent( choices );
			toggle( false );
			/* Un script ja carregat no es pot descarregar: cal recarregar. */
			var revoked = categories.some( function ( c ) {
				return loaded[ c ] && ! choices[ c ];
			} );
			apply( choices );
			if ( revoked ) {
				location.reload();
			}
		}

		banner.addEventListener( 'click', function ( event ) {
			if ( event.target === close ) {
				toggle( false );
				return;
			}
			var action = event.target.getAttribute( 'data-action' );
			if ( action === 'config' ) {
				showPanel( true );
			} else if ( action ) {
				var choices = {};
				inputs.forEach( function ( input ) {
					choices[ input.value ] = action === 'accept' || ( action === 'save' && input.checked );
				} );
				save( choices );
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '.cookies-eb-open, a[href$="#cookies-eb"]' ) ) {
				event.preventDefault();
				open( true );
				banner.focus();
			}
		} );

		var consent = readConsent();
		if ( consent ) {
			toggle( false );
			apply( consent.c );
		} else {
			apply( {} );
			open( false );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
