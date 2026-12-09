<?php

namespace Pekokis\Asistencia\Nucleo;

/**
 * El contenido de la ayuda (contenido/ayuda.json): lo dibuja la página /ayuda/
 * y de él sale el manual en Word (scripts/manual-word.js). Así los dos dicen
 * siempre lo mismo.
 *
 * El texto lleva **negritas** y nada más: sin HTML.
 */
final class ContenidoAyuda {
	/** Tipos de bloque que se saben dibujar. */
	public const BLOQUES = array( 'p', 'pasos', 'lista', 'nota', 'aviso', 'tabla' );

	/**
	 * Qué le falta o qué está mal en el contenido.
	 *
	 * @param array<string, mixed> $c
	 * @return string[] Vacío si está bien.
	 */
	public static function problemas( array $c ): array {
		$problemas = array();
		$ids       = array();
		$id        = static function ( mixed $valor, string $donde ) use ( &$ids, &$problemas ): void {
			if ( ! is_string( $valor ) || ! preg_match( '/^[a-z0-9-]+$/', $valor ) ) {
				$problemas[] = "{$donde}: falta el id o no es válido.";
				return;
			}

			if ( isset( $ids[ $valor ] ) ) {
				$problemas[] = "{$donde}: el id «{$valor}» se repite.";
			}

			$ids[ $valor ] = true;
		};
		$texto     = static function ( mixed $valor, string $donde ) use ( &$problemas ): void {
			if ( ! is_string( $valor ) || '' === trim( $valor ) ) {
				$problemas[] = "{$donde}: falta el texto.";
			} elseif ( preg_match( '/<[a-z\/]/i', $valor ) ) {
				$problemas[] = "{$donde}: tiene HTML; usa solo **negritas**.";
			} elseif ( 0 !== substr_count( $valor, '**' ) % 2 ) {
				$problemas[] = "{$donde}: hay una negrita sin cerrar.";
			}
		};

		foreach ( array( 'titulo', 'intro' ) as $campo ) {
			$texto( $c[ $campo ] ?? null, $campo );
		}

		$partes = $c['partes'] ?? null;

		if ( ! is_array( $partes ) || ! $partes ) {
			$problemas[] = 'No hay partes.';
			$partes      = array();
		}

		foreach ( $partes as $i => $parte ) {
			$donde = 'parte ' . ( $i + 1 );
			$id( $parte['id'] ?? null, $donde );
			$texto( $parte['titulo'] ?? null, $donde . ' (título)' );
			$texto( $parte['resumen'] ?? null, $donde . ' (resumen)' );

			if ( empty( $parte['secciones'] ) || ! is_array( $parte['secciones'] ) ) {
				$problemas[] = "{$donde}: no tiene secciones.";
				continue;
			}

			foreach ( $parte['secciones'] as $s ) {
				$enS = $donde . ' › ' . ( is_string( $s['id'] ?? null ) ? $s['id'] : '?' );
				$id( $s['id'] ?? null, $enS );
				$texto( $s['titulo'] ?? null, $enS . ' (título)' );

				if ( empty( $s['bloques'] ) || ! is_array( $s['bloques'] ) ) {
					$problemas[] = "{$enS}: no tiene contenido.";
					continue;
				}

				foreach ( $s['bloques'] as $n => $b ) {
					// Primero el bloque: $texto anota en $problemas mientras se revisa.
					$delBloque = self::problemasDelBloque( is_array( $b ) ? $b : array(), $enS . ' › bloque ' . ( $n + 1 ), $texto );
					$problemas = array_merge( $problemas, $delBloque );
				}
			}
		}

		foreach ( (array) ( $c['preguntas'] ?? array() ) as $g ) {
			$enG = 'preguntas › ' . ( is_string( $g['id'] ?? null ) ? $g['id'] : '?' );
			$id( $g['id'] ?? null, $enG );
			$texto( $g['titulo'] ?? null, $enG . ' (título)' );

			if ( empty( $g['items'] ) || ! is_array( $g['items'] ) ) {
				$problemas[] = "{$enG}: no tiene preguntas.";
				continue;
			}

			foreach ( $g['items'] as $n => $q ) {
				$texto( $q['p'] ?? null, $enG . ' › pregunta ' . ( $n + 1 ) );
				$texto( $q['r'] ?? null, $enG . ' › respuesta ' . ( $n + 1 ) );
			}
		}

		return $problemas;
	}

	/**
	 * @param array<string, mixed> $b
	 * @return string[]
	 */
	private static function problemasDelBloque( array $b, string $donde, callable $texto ): array {
		$problemas = array();
		$tipo      = $b['tipo'] ?? null;

		if ( ! in_array( $tipo, self::BLOQUES, true ) ) {
			return array( "{$donde}: tipo de bloque desconocido." );
		}

		if ( in_array( $tipo, array( 'p', 'nota', 'aviso' ), true ) ) {
			$texto( $b['texto'] ?? null, $donde );
		} elseif ( 'tabla' === $tipo ) {
			$columnas = $b['columnas'] ?? null;

			if ( ! is_array( $columnas ) || count( $columnas ) < 2 || empty( $b['filas'] ) || ! is_array( $b['filas'] ) ) {
				return array( "{$donde}: la tabla necesita columnas y filas." );
			}

			foreach ( $b['filas'] as $f => $fila ) {
				if ( ! is_array( $fila ) || count( $fila ) !== count( $columnas ) ) {
					$problemas[] = "{$donde}: la fila " . ( $f + 1 ) . ' no tiene ' . count( $columnas ) . ' celdas.';
					continue;
				}

				foreach ( $fila as $celda ) {
					$texto( $celda, $donde . ' › fila ' . ( $f + 1 ) );
				}
			}
		} elseif ( empty( $b['items'] ) || ! is_array( $b['items'] ) ) {
			$problemas[] = "{$donde}: la lista está vacía.";
		} else {
			foreach ( $b['items'] as $item ) {
				$texto( $item, $donde );
			}
		}

		return $problemas;
	}

	/** El texto, seguro para HTML, con **esto** en negrita. */
	public static function html( string $texto ): string {
		$seguro = htmlspecialchars( $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );

		return (string) preg_replace( '/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $seguro );
	}

	/** El texto sin las marcas de negrita (para buscar). */
	public static function plano( string $texto ): string {
		return str_replace( '**', '', $texto );
	}

	/**
	 * Todo el texto de una sección o de una pregunta, en una línea (para buscar).
	 *
	 * @param array<int, array<string, mixed>> $bloques
	 */
	public static function textoDeBloques( array $bloques ): string {
		$partes = array();

		foreach ( $bloques as $b ) {
			if ( isset( $b['texto'] ) ) {
				$partes[] = (string) $b['texto'];
			}

			foreach ( (array) ( $b['items'] ?? array() ) as $item ) {
				$partes[] = (string) $item;
			}

			foreach ( (array) ( $b['columnas'] ?? array() ) as $col ) {
				$partes[] = (string) $col;
			}

			foreach ( (array) ( $b['filas'] ?? array() ) as $fila ) {
				$partes[] = implode( ' ', array_map( 'strval', (array) $fila ) );
			}
		}

		return self::plano( implode( ' ', $partes ) );
	}
}
