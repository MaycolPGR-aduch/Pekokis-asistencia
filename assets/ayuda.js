/*
 * Página /ayuda/: buscar en la ayuda y abrir la sección del enlace (#…).
 * Sin este archivo la página se lee igual: las secciones se abren al tocarlas.
 */
( function () {
	'use strict';

	var raiz = document.getElementById( 'ay' );

	if ( ! raiz ) {
		return;
	}

	var caja = document.getElementById( 'ay-buscar' );
	var campo = document.getElementById( 'ay-q' );
	var resultado = document.getElementById( 'ay-resultado' );
	var nada = document.getElementById( 'ay-nada' );
	var volver = document.getElementById( 'ay-volver' );
	var elementos = Array.prototype.slice.call( raiz.querySelectorAll( '[data-buscar]' ) );
	var partes = Array.prototype.slice.call( raiz.querySelectorAll( '[data-parte]' ) );
	var grupos = Array.prototype.slice.call( raiz.querySelectorAll( '[data-grupo]' ) );
	var abiertosPorBuscar = [];
	var espera = null;

	function normal( texto ) {
		return String( texto || '' ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ).replace( /[«»"“”¿?¡!.,:;()]/g, ' ' );
	}

	elementos.forEach( function ( e ) {
		e.setAttribute( 'data-buscar', normal( e.getAttribute( 'data-buscar' ) ) );
	} );

	/* Abre la sección o la pregunta del enlace (#marcar) y la muestra. */
	function abrirAncla() {
		var id = decodeURIComponent( window.location.hash.replace( /^#/, '' ) );
		var destino = id ? document.getElementById( id ) : null;

		if ( ! destino ) {
			return;
		}

		var d = destino;
		while ( d && d !== raiz ) {
			if ( 'DETAILS' === d.tagName ) {
				d.open = true;
			}
			d = d.parentElement;
		}

		destino.scrollIntoView( { block: 'start' } );
	}

	function mostrarTodo() {
		raiz.classList.remove( 'buscando' );
		elementos.forEach( function ( e ) {
			e.hidden = false;
		} );
		abiertosPorBuscar.forEach( function ( e ) {
			e.open = false;
		} );
		abiertosPorBuscar = [];
		partes.concat( grupos ).forEach( function ( p ) {
			p.hidden = false;
		} );
		nada.hidden = true;
		resultado.textContent = '';
	}

	function buscar() {
		var palabras = normal( campo.value ).split( /\s+/ ).filter( function ( p ) {
			return p.length > 1;
		} );

		if ( ! palabras.length ) {
			mostrarTodo();
			return;
		}

		var total = 0;
		raiz.classList.add( 'buscando' );

		elementos.forEach( function ( e ) {
			var texto = e.getAttribute( 'data-buscar' );
			var sirve = palabras.every( function ( p ) {
				return -1 !== texto.indexOf( p );
			} );

			e.hidden = ! sirve;

			if ( sirve ) {
				total++;
				if ( ! e.open && total <= 3 ) {
					e.open = true;
					abiertosPorBuscar.push( e );
				}
			}
		} );

		grupos.concat( partes ).forEach( function ( p ) {
			p.hidden = ! p.querySelector( '[data-buscar]:not([hidden])' );
		} );

		nada.hidden = total > 0;
		resultado.textContent = total ? ( 1 === total ? '1 tema encontrado.' : total + ' temas encontrados.' ) : '';
	}

	caja.hidden = false;
	campo.addEventListener( 'input', function () {
		clearTimeout( espera );
		espera = setTimeout( buscar, 150 );
	} );
	campo.addEventListener( 'keydown', function ( ev ) {
		if ( 'Escape' === ev.key ) {
			campo.value = '';
			mostrarTodo();
		}
	} );

	window.addEventListener( 'hashchange', abrirAncla );
	window.addEventListener( 'beforeprint', function () {
		elementos.forEach( function ( e ) {
			e.open = true;
		} );
	} );

	/* Si llegaste desde la app o el panel, "Volver" te regresa allí. */
	if ( volver && document.referrer && 0 === document.referrer.indexOf( window.location.origin ) && -1 === document.referrer.indexOf( '/ayuda' ) ) {
		volver.textContent = 'Volver';
		volver.addEventListener( 'click', function ( ev ) {
			ev.preventDefault();
			window.history.back();
		} );
	}

	abrirAncla();
}() );
