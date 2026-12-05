/**
 * store-catalog.js — Botón "Ver más productos" en el catálogo de la tienda
 * (wcfm/store/wcfmmp-view-store.php).
 *
 * Pide la página siguiente (?pagina=N) y añade sus tarjetas a la rejilla. Sin
 * JavaScript, o si la petición falla, quedan los enlaces numerados. Solo actúa
 * en la primera página: entrando por ?pagina=3, el botón ocultaría las anteriores.
 */
( function () {
	var GRID = '.amz-products--paged';

	function init() {
		var grid = document.querySelector( GRID );
		var nav = document.querySelector( '.amz-pagination[data-next]' );
		if ( ! grid || ! nav || ! window.fetch || nav.getAttribute( 'data-page' ) !== '1' ) {
			return;
		}

		var next = nav.getAttribute( 'data-next' );
		var links = nav.querySelector( '.amz-pagination__links' );
		var count = nav.querySelector( '.amz-pagination__count' );
		if ( ! next || ! links || ! count ) {
			return;
		}

		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'amz-loadmore';
		button.textContent = nav.getAttribute( 'data-more' );
		nav.appendChild( button );
		links.hidden = true;

		function showCount() {
			count.textContent = nav.getAttribute( 'data-shown' )
				.replace( '%1$s', grid.children.length )
				.replace( '%2$s', nav.getAttribute( 'data-total' ) );
		}
		showCount();

		button.addEventListener( 'click', function () {
			button.disabled = true;
			button.textContent = nav.getAttribute( 'data-loading' );

			fetch( next, { credentials: 'same-origin' } )
				.then( function ( response ) {
					if ( ! response.ok ) {
						throw new Error( response.status );
					}
					return response.text();
				} )
				.then( function ( html ) {
					var page = new DOMParser().parseFromString( html, 'text/html' );
					var pageNav = page.querySelector( '.amz-pagination[data-next]' );
					var cards = page.querySelectorAll( GRID + ' > a' );
					if ( ! pageNav || ! cards.length ) {
						throw new Error( 'empty' );
					}

					// Si se publicó un producto entretanto, las páginas se corren: no repetirlo.
					var seen = {};
					Array.prototype.forEach.call( grid.children, function ( card ) {
						seen[ card.getAttribute( 'href' ) ] = true;
					} );
					var first = null;
					Array.prototype.forEach.call( cards, function ( card ) {
						if ( ! seen[ card.getAttribute( 'href' ) ] ) {
							var copy = grid.appendChild( document.importNode( card, true ) );
							first = first || copy;
						}
					} );

					next = pageNav.getAttribute( 'data-next' );
					showCount();
					if ( next ) {
						button.disabled = false;
						button.textContent = nav.getAttribute( 'data-more' );
					} else {
						button.remove();
					}
					// El foco sigue en lo recién cargado (teclado y lector de pantalla).
					if ( first ) {
						first.focus( { preventScroll: true } );
					}
				} )
				.catch( function () {
					button.remove();
					links.hidden = false;
				} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
