/**
 * Panel de gerencia: tooltip de los gráficos SVG (.pk-viz), que al pasar el
 * mouse o con el teclado muestra el dato de la barra (data-tip); el botón
 * "Imprimir o guardar como PDF" del informe; y los cambios sin guardar de
 * Sueldos y tarifas (G8), del panel "Editar registro" (G4B) y de Seguridad y
 * reglas (G14). En "Ver como", avisa en la franja en vez de enviar.
 */
( function () {
	'use strict';

	/**
	 * "Ver como": guardar, aprobar o descargar no hace nada; la franja lo dice.
	 * El servidor también lo detiene: esto solo evita salir de la pantalla.
	 */
	function soloMirar( franja ) {
		var nota = document.getElementById( 'pk-vercomo-nota' );

		function frenar( e ) {
			e.preventDefault();
			e.stopImmediatePropagation();
			nota.textContent = 'Eso no se puede en esta vista: solo puedes mirar.';
			franja.classList.add( 'frenado' );
		}

		// En captura, antes de los "¿Seguro?" de cada formulario.
		document.addEventListener( 'submit', function ( e ) {
			if ( ! franja.contains( e.target ) && 'post' === ( e.target.getAttribute( 'method' ) || 'get' ).toLowerCase() ) {
				frenar( e );
			}
		}, true );
		document.addEventListener( 'click', function ( e ) {
			var a = e.target.closest ? e.target.closest( 'a[href*="admin-post.php"]' ) : null;
			if ( a ) {
				frenar( e );
			}
		}, true );
	}

	/**
	 * Formularios con valores anteriores (data-antes): resalta lo cambiado
	 * (.pk-cambiado), cuenta los cambios en #pk-sin-guardar (G8) y avisa si se
	 * sale de la página sin guardar.
	 */
	function seguirCambios( form ) {
		var campos = form.querySelectorAll( '[data-antes]' );
		var contador = document.getElementById( 'pk-sin-guardar' );
		var enviando = false;

		function contar() {
			var n = 0;
			campos.forEach( function ( c ) {
				var cambiado = c.value.trim() !== c.getAttribute( 'data-antes' );
				c.classList.toggle( 'pk-cambiado', cambiado );
				n += cambiado ? 1 : 0;
			} );
			if ( contador ) {
				contador.hidden = 0 === n;
				contador.textContent = n + ( 1 === n ? ' cambio sin guardar' : ' cambios sin guardar' );
				contador.classList.toggle( 'pk-alerta', n > 0 );
			}
			return n;
		}

		campos.forEach( function ( c ) {
			c.addEventListener( 'input', contar );
		} );
		form.addEventListener( 'submit', function () {
			enviando = true;
		} );
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( ! enviando && contar() > 0 ) {
				e.preventDefault();
				e.returnValue = '';
			}
		} );
		contar();
	}

	/**
	 * Formularios .pk-sigue (Seguridad y reglas, G14): toma una foto de cada
	 * campo al cargar y compara con ella. Un grupo de radios cuenta como un
	 * solo cambio. Resalta el campo (o su etiqueta) y suma en #pk-sin-guardar.
	 */
	function seguirFormularios( forms ) {
		var contador = document.getElementById( 'pk-sin-guardar' );
		var enviando = false;
		var campos = [];

		forms.forEach( function ( form ) {
			var vistos = {};
			Array.prototype.forEach.call( form.elements, function ( c ) {
				if ( ! c.name || 'hidden' === c.type || 'submit' === c.type || 'button' === c.type || /nonce|referer/.test( c.name ) ) {
					return;
				}
				if ( 'radio' === c.type ) {
					if ( vistos[ c.name ] ) {
						return;
					}
					vistos[ c.name ] = true;
					var grupo = form.querySelectorAll( 'input[type="radio"][name="' + c.name + '"]' );
					campos.push( { tipo: 'radio', nodos: grupo, inicial: valorRadio( grupo ) } );
					return;
				}
				campos.push( { tipo: c.type, nodos: [ c ], inicial: 'checkbox' === c.type ? c.checked : c.value } );
			} );
			form.addEventListener( 'submit', function () {
				enviando = true;
			} );
			form.addEventListener( 'input', contar );
			form.addEventListener( 'change', contar );
		} );

		function valorRadio( grupo ) {
			var v = '';
			Array.prototype.forEach.call( grupo, function ( r ) {
				if ( r.checked ) {
					v = r.value;
				}
			} );
			return v;
		}

		function marcar( nodo, cambiado ) {
			var donde = ( 'radio' === nodo.type || 'checkbox' === nodo.type ) && nodo.closest( 'label' ) ? nodo.closest( 'label' ) : nodo;
			donde.classList.toggle( 'pk-cambiado', cambiado );
		}

		function contar() {
			var n = 0;
			campos.forEach( function ( f ) {
				var actual = 'radio' === f.tipo ? valorRadio( f.nodos ) : ( 'checkbox' === f.tipo ? f.nodos[ 0 ].checked : f.nodos[ 0 ].value );
				var cambiado = actual !== f.inicial;
				Array.prototype.forEach.call( f.nodos, function ( nodo ) {
					marcar( nodo, cambiado && ( 'radio' !== f.tipo || nodo.checked ) );
				} );
				n += cambiado ? 1 : 0;
			} );
			if ( contador ) {
				contador.hidden = 0 === n;
				contador.textContent = n + ( 1 === n ? ' cambio sin guardar' : ' cambios sin guardar' );
				contador.classList.toggle( 'pk-alerta', n > 0 );
			}
			return n;
		}

		window.addEventListener( 'beforeunload', function ( e ) {
			if ( ! enviando && contar() > 0 ) {
				e.preventDefault();
				e.returnValue = '';
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.pk-sueldos, .pk-panel form' ).forEach( seguirCambios );

		// G8: el valor hora (honorario ÷ 192) se recalcula al escribir el honorario.
		document.querySelectorAll( '.pk-sueldos input[name$="[honorario]"]' ).forEach( function ( campo ) {
			var celda = campo.closest( 'tr' ) ? campo.closest( 'tr' ).querySelector( '.pk-valor-hora' ) : null;
			if ( ! celda ) {
				return;
			}
			campo.addEventListener( 'input', function () {
				var monto = parseFloat( String( campo.value ).replace( /,/g, '' ) );
				var horas = parseInt( celda.getAttribute( 'data-horas' ), 10 ) || 192;
				celda.textContent = monto > 0 ? 'S/ ' + ( Math.round( monto * 100 / horas ) / 100 ).toFixed( 2 ) : '—';
			} );
		} );

		var sigue = document.querySelectorAll( 'form.pk-sigue' );
		if ( sigue.length ) {
			seguirFormularios( Array.prototype.slice.call( sigue ) );
		}

		// Menú de tablet (TG0–TG8): el logo abre el riel para ver los nombres.
		var abrirRiel = document.getElementById( 'pk-riel-abrir' );
		var riel = document.getElementById( 'pk-riel' );
		if ( abrirRiel && riel ) {
			abrirRiel.addEventListener( 'click', function () {
				var abierto = riel.classList.toggle( 'abierto' );
				abrirRiel.setAttribute( 'aria-expanded', abierto ? 'true' : 'false' );
			} );
			// Tocar fuera la cierra.
			document.addEventListener( 'click', function ( e ) {
				if ( riel.classList.contains( 'abierto' ) && ! riel.contains( e.target ) ) {
					riel.classList.remove( 'abierto' );
					abrirRiel.setAttribute( 'aria-expanded', 'false' );
				}
			} );
			document.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key && riel.classList.contains( 'abierto' ) ) {
					riel.classList.remove( 'abierto' );
					abrirRiel.setAttribute( 'aria-expanded', 'false' );
					abrirRiel.focus();
				}
			} );
		}

		// Simulador de pagos: recalcula solo al escribir (pide la misma pantalla
		// con parcial=1 y cambia el bloque de resultados). Al cambiar de persona
		// o de mes vuelve a cargar con los valores reales de esa persona.
		var sim = document.getElementById( 'pk-simulador' );
		if ( sim && window.fetch && window.URLSearchParams ) {
			var zona = document.getElementById( 'pk-sim-resultado' );
			var espera = null;
			var ultima = 0;
			var pedir = function () {
				var datos = new URLSearchParams( new FormData( sim ) );
				datos.set( 'parcial', '1' );
				var n = ++ultima;
				zona.classList.add( 'pk-cargando' );
				fetch( sim.getAttribute( 'action' ) + '?' + datos.toString(), { credentials: 'same-origin' } ).then( function ( r ) {
					return r.text();
				} ).then( function ( html ) {
					if ( n !== ultima ) {
						return;
					}
					var nuevo = new DOMParser().parseFromString( html, 'text/html' ).getElementById( 'pk-sim-resultado' );
					if ( nuevo ) {
						zona.innerHTML = nuevo.innerHTML;
					}
					zona.classList.remove( 'pk-cargando' );
				} ).catch( function () {
					zona.classList.remove( 'pk-cargando' );
				} );
			};
			sim.addEventListener( 'input', function ( e ) {
				if ( e.target.classList.contains( 'pk-sim-recarga' ) ) {
					return;
				}
				clearTimeout( espera );
				espera = setTimeout( pedir, 350 );
			} );
			sim.querySelectorAll( '.pk-sim-recarga' ).forEach( function ( sel ) {
				sel.addEventListener( 'change', function () {
					var datos = new URLSearchParams();
					[ 'page', 'pestana', 'mes', 't' ].forEach( function ( k ) {
						var campo = sim.elements[ k ];
						if ( campo && campo.value ) {
							datos.set( k, campo.value );
						}
					} );
					window.location.href = sim.getAttribute( 'action' ) + '?' + datos.toString();
				} );
			} );
			sim.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				clearTimeout( espera );
				pedir();
			} );
		}

		var vista = document.getElementById( 'pk-vercomo' );
		if ( vista ) {
			soloMirar( vista );
		}

		var imprimir = document.getElementById( 'pk-imprimir' );
		if ( imprimir ) {
			imprimir.addEventListener( 'click', function () {
				window.print();
			} );
		}

		document.querySelectorAll( '.pk-viz' ).forEach( function ( fig ) {
			var tip = document.createElement( 'div' );
			tip.className = 'pk-viz-tip';
			tip.hidden = true;
			fig.appendChild( tip );

			function mostrar( g, x, y ) {
				tip.textContent = g.getAttribute( 'data-tip' );
				tip.hidden = false;
				tip.style.left = x + 'px';
				tip.style.top = y + 'px';
			}

			fig.querySelectorAll( '.pk-viz-marca' ).forEach( function ( g ) {
				g.addEventListener( 'mousemove', function ( e ) {
					var r = fig.getBoundingClientRect();
					mostrar( g, e.clientX - r.left, e.clientY - r.top );
				} );
				g.addEventListener( 'focus', function () {
					var r = fig.getBoundingClientRect();
					var b = g.getBoundingClientRect();
					mostrar( g, b.left - r.left + b.width / 2, b.top - r.top );
				} );
				g.addEventListener( 'mouseleave', function () {
					tip.hidden = true;
				} );
				g.addEventListener( 'blur', function () {
					tip.hidden = true;
				} );
			} );
		} );
	} );
}() );
