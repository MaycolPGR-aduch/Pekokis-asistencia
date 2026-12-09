<?php

namespace Pekokis\Asistencia\WordPress;

use Pekokis\Asistencia\Nucleo\ContenidoAyuda;

defined( 'ABSPATH' ) || exit;

/**
 * La página /ayuda/: cómo usar el sistema y preguntas frecuentes, para los
 * trabajadores y para gerencia. Es pública (no tiene datos de nadie), se lee
 * sin JavaScript, y con él se puede buscar. El texto está en
 * contenido/ayuda.json, el mismo del manual en Word.
 */
final class Ayuda {
	public const RUTA = 'ayuda';

	/** Pantalla del panel que solo lleva a la ayuda (menú Sistema y riel de la tablet). */
	public const PANTALLA = 'pka-ayuda';

	/** @var array<string, mixed>|null */
	private static ?array $contenido = null;

	/** @return array<string, mixed> */
	public static function contenido(): array {
		if ( null === self::$contenido ) {
			$json            = (string) file_get_contents( PKA_DIR . 'contenido/ayuda.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$datos           = json_decode( $json, true );
			self::$contenido = is_array( $datos ) ? $datos : array();
		}

		return self::$contenido;
	}

	public static function url( string $ancla = '' ): string {
		return home_url( '/' . self::RUTA . '/' ) . ( '' !== $ancla ? '#' . $ancla : '' );
	}

	/** En el panel, la entrada "Ayuda" del menú lleva a la parte de gerencia. */
	public static function irDesdeElPanel(): void {
		wp_safe_redirect( self::url( 'gerencia' ) );
		exit;
	}

	/** Dibuja la página completa y termina. La llama Rutas::despachar(). */
	public static function pintar(): never {
		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Frame-Options: DENY' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: same-origin' );
		header( "Content-Security-Policy: default-src 'self'; img-src 'self' data:; script-src 'self'; style-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'" );

		echo self::documento(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- todo se escapa al armarlo.
		exit;
	}

	/** La página entera (HTML). */
	public static function documento(): string {
		$c      = self::contenido();
		$titulo = 'Ayuda · Asistencia Pekokis';

		ob_start();
		?><!doctype html>
<html lang="es">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex, nofollow">
	<meta name="theme-color" content="#F048A5">
	<title><?php echo esc_html( $titulo ); ?></title>
	<link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( Rutas::asset( 'iconos/icono-192.png' ) ); ?>">
	<link rel="apple-touch-icon" href="<?php echo esc_url( Rutas::asset( 'iconos/apple-touch-icon.png' ) ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( Rutas::asset( 'tokens.css' ) ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( Rutas::asset( 'ayuda.css' ) ); ?>">
	<script src="<?php echo esc_url( Rutas::asset( 'ayuda.js' ) ); ?>" defer></script>
</head>
<body class="ay-pagina">
	<header class="ay-barra">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img class="ay-logo" src="<?php echo esc_url( Rutas::asset( 'logo-pekokis.png' ) ); ?>" alt="Pekokis · ir a la asistencia" width="98" height="26"></a>
		<a class="ay-volver" id="ay-volver" href="<?php echo esc_url( home_url( '/' ) ); ?>">Ir a la asistencia</a>
	</header>
	<main class="ay" id="ay">
		<?php echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</main>
	<footer class="ay-pie">
		<p>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">App del trabajador</a> ·
			<a href="<?php echo esc_url( admin_url() ); ?>">Panel de gerencia</a> ·
			<a href="<?php echo esc_url( home_url( '/privacidad/' ) ); ?>">Aviso de datos personales</a>
		</p>
		<?php if ( ! empty( $c['actualizado'] ) ) : ?>
			<p>Actualizado: <?php echo esc_html( (string) $c['actualizado'] ); ?></p>
		<?php endif; ?>
	</footer>
</body>
</html>
		<?php
		return (string) ob_get_clean();
	}

	/** El contenido de la ayuda, sin la cabecera ni el pie. */
	public static function html(): string {
		$c       = self::contenido();
		$partes  = (array) ( $c['partes'] ?? array() );
		$grupos  = (array) ( $c['preguntas'] ?? array() );
		$h       = array( ContenidoAyuda::class, 'html' );
		$salida  = '<section class="ay-portada">';
		$salida .= '<p class="ay-sobre">Ayuda</p>';
		$salida .= '<h1>' . $h( (string) ( $c['titulo'] ?? 'Ayuda' ) ) . '</h1>';
		$salida .= '<p class="ay-intro">' . $h( (string) ( $c['intro'] ?? '' ) ) . '</p>';
		$salida .= '<div class="ay-buscar" id="ay-buscar" hidden><label for="ay-q">Buscar en la ayuda</label>';
		$salida .= '<input type="search" id="ay-q" placeholder="Ej.: olvidé marcar, recibo" autocomplete="off" enterkeyhint="search">';
		$salida .= '<p class="ay-resultado" id="ay-resultado" aria-live="polite"></p></div>';
		$salida .= '<nav class="ay-partes" aria-label="Partes de la ayuda">';

		foreach ( $partes as $p ) {
			$salida .= '<a class="ay-parte-btn" href="#' . esc_attr( (string) $p['id'] ) . '"><b>' . $h( (string) $p['titulo'] ) . '</b><small>' . $h( (string) $p['resumen'] ) . '</small></a>';
		}

		if ( $grupos ) {
			$salida .= '<a class="ay-parte-btn" href="#preguntas"><b>Preguntas frecuentes</b><small>Respuestas cortas a las dudas de siempre.</small></a>';
		}

		$salida .= '</nav></section>';

		foreach ( $partes as $p ) {
			$salida .= '<section class="ay-parte" id="' . esc_attr( (string) $p['id'] ) . '" data-parte>';
			$salida .= '<h2>' . $h( (string) $p['titulo'] ) . '</h2>';
			$salida .= '<p class="ay-resumen">' . $h( (string) $p['resumen'] ) . '</p>';
			$salida .= '<nav class="ay-indice" aria-label="' . esc_attr( 'Temas de ' . ContenidoAyuda::plano( (string) $p['titulo'] ) ) . '">';

			foreach ( (array) $p['secciones'] as $s ) {
				$salida .= '<a href="#' . esc_attr( (string) $s['id'] ) . '">' . $h( (string) $s['titulo'] ) . '</a>';
			}

			$salida .= '</nav>';

			foreach ( (array) $p['secciones'] as $s ) {
				$buscar  = ContenidoAyuda::plano( (string) $s['titulo'] ) . ' ' . ContenidoAyuda::textoDeBloques( (array) $s['bloques'] );
				$salida .= '<details class="ay-sec" id="' . esc_attr( (string) $s['id'] ) . '" data-buscar="' . esc_attr( $buscar ) . '">';
				$salida .= '<summary><h3>' . $h( (string) $s['titulo'] ) . '</h3></summary><div class="ay-cuerpo">';

				foreach ( (array) $s['bloques'] as $b ) {
					$salida .= self::bloque( (array) $b );
				}

				$salida .= '</div></details>';
			}

			$salida .= '</section>';
		}

		if ( $grupos ) {
			$salida .= '<section class="ay-parte" id="preguntas" data-parte><h2>Preguntas frecuentes</h2>';
			$salida .= '<nav class="ay-indice" aria-label="Temas de las preguntas">';

			foreach ( $grupos as $g ) {
				$salida .= '<a href="#' . esc_attr( (string) $g['id'] ) . '">' . $h( (string) $g['titulo'] ) . '</a>';
			}

			$salida .= '</nav>';

			foreach ( $grupos as $g ) {
				$salida .= '<div class="ay-grupo" data-grupo><h3 id="' . esc_attr( (string) $g['id'] ) . '">' . $h( (string) $g['titulo'] ) . '</h3>';

				foreach ( (array) $g['items'] as $q ) {
					$buscar  = ContenidoAyuda::plano( (string) $q['p'] . ' ' . (string) $q['r'] );
					$salida .= '<details class="ay-faq" data-buscar="' . esc_attr( $buscar ) . '"><summary>' . $h( (string) $q['p'] ) . '</summary>';
					$salida .= '<div class="ay-cuerpo"><p>' . $h( (string) $q['r'] ) . '</p></div></details>';
				}

				$salida .= '</div>';
			}

			$salida .= '</section>';
		}

		$salida .= '<p class="ay-nada" id="ay-nada" hidden>No encontramos nada con esas palabras. Prueba con otras, por ejemplo «marcar», «celular» o «recibo».</p>';

		if ( ! empty( $c['cierre'] ) ) {
			$salida .= '<p class="ay-cierre">' . $h( (string) $c['cierre'] ) . '</p>';
		}

		return $salida;
	}

	/** @param array<string, mixed> $b */
	private static function bloque( array $b ): string {
		$h = array( ContenidoAyuda::class, 'html' );

		switch ( $b['tipo'] ?? '' ) {
			case 'p':
				return '<p>' . $h( (string) $b['texto'] ) . '</p>';
			case 'nota':
				return '<p class="ay-nota">' . $h( (string) $b['texto'] ) . '</p>';
			case 'aviso':
				return '<p class="ay-alerta">' . $h( (string) $b['texto'] ) . '</p>';
			case 'pasos':
			case 'lista':
				$etiqueta = 'pasos' === $b['tipo'] ? 'ol' : 'ul';
				$items    = array_map( static fn( $i ): string => '<li>' . $h( (string) $i ) . '</li>', (array) $b['items'] );

				return '<' . $etiqueta . ' class="ay-' . $b['tipo'] . '">' . implode( '', $items ) . '</' . $etiqueta . '>';
			case 'tabla':
				$columnas = array_map( 'strval', (array) $b['columnas'] );
				$salida   = '<div class="ay-tabla"><table><thead><tr>';

				foreach ( $columnas as $col ) {
					$salida .= '<th scope="col">' . $h( $col ) . '</th>';
				}

				$salida .= '</tr></thead><tbody>';

				foreach ( (array) $b['filas'] as $fila ) {
					$salida .= '<tr>';

					foreach ( array_values( (array) $fila ) as $i => $celda ) {
						$salida .= '<td data-col="' . esc_attr( ContenidoAyuda::plano( $columnas[ $i ] ?? '' ) ) . '">' . $h( (string) $celda ) . '</td>';
					}

					$salida .= '</tr>';
				}

				return $salida . '</tbody></table></div>';
		}

		return '';
	}
}
