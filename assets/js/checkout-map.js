/**
 * checkout-map.js — Ajusta la capa base del mapa "Lugar de entrega" del
 * checkout (WCFM/Leaflet).
 *
 * WCFM crea la capa de OpenStreetMap sin atribución y con subdominios {s}.
 * Aquí la dejamos como pide la política de uso de OSM (URL sin subdominios y
 * atribución visible): https://operations.osmfoundation.org/policies/tiles/
 * No requiere API key.
 *
 * Se hace parcheando L.TileLayer ANTES de que WCFM cree el mapa (lo crea dentro
 * de un setTimeout de 1000 ms), en vez de editar el plugin, para no perder el
 * cambio en cada actualizacion de WCFM.
 */
( function () {
	var TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
	var OPTS = {
		maxZoom: 19,
		attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
	};

	function isPatched() {
		return !!( window.L && L.TileLayer && L.TileLayer.__amazoniaPatched );
	}

	function patch() {
		if ( ! window.L || ! L.TileLayer || L.TileLayer.__amazoniaPatched ) {
			return;
		}
		var origInit = L.TileLayer.prototype.initialize;
		L.TileLayer.prototype.initialize = function ( url, options ) {
			// Solo reemplazamos la capa base de OSM que pone WCFM.
			if ( typeof url === 'string' && url.indexOf( 'tile.openstreetmap.org' ) !== -1 ) {
				url = TILES;
				options = L.extend( {}, OPTS, options || {} );
			}
			return origInit.call( this, url, options );
		};
		L.TileLayer.__amazoniaPatched = true;
	}

	// Parchea cuanto antes; si Leaflet aun no cargo, reintenta hasta ~5 s.
	patch();
	if ( ! isPatched() ) {
		var tries = 0;
		var timer = setInterval( function () {
			patch();
			if ( isPatched() || ++tries > 100 ) {
				clearInterval( timer );
			}
		}, 50 );
	}
} )();
