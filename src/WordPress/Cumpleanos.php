<?php

namespace Pekokis\Asistencia\WordPress;

use DateTimeImmutable;

defined( 'ABSPATH' ) || exit;

/**
 * Calendario de cumpleaños (0.31.0). Lo ven todos en la app y gerencia en el
 * panel. Se muestra por defecto; cada persona puede ocultar el suyo en la app
 * (trabajadores.cumple_oculto), y entonces solo lo ve gerencia. Se guarda
 * solo el día y el mes, sin el año: no se muestra la edad. Gerencia recibe un
 * aviso el día anterior (Notificaciones::revisarCumpleanos).
 */
final class Cumpleanos {
	/**
	 * Personas activas que cumplen en el mes, ordenadas por día.
	 *
	 * @param string $mes Y-m.
	 * @return array<int, array{id: int, dia: int, nombre: string, iniciales: string, oculto: bool, area: string}>
	 */
	public static function delMes( string $mes, bool $soloVisibles ): array {
		$bisiesto = checkdate( 2, 29, (int) substr( $mes, 0, 4 ) );
		$lista    = array();

		foreach ( Trabajadores::listar() as $t ) {
			$c = (string) $t['cumpleanos'];

			if ( 5 !== strlen( $c ) || substr( $c, 0, 2 ) !== substr( $mes, 5, 2 ) || ( $soloVisibles && (int) ( $t['cumple_oculto'] ?? 0 ) ) ) {
				continue;
			}

			// Quien nació un 29 de febrero lo celebra el 28 en los años que no son bisiestos.
			$dia = '02-29' === $c && ! $bisiesto ? 28 : (int) substr( $c, 3, 2 );

			$lista[] = array(
				'id'        => (int) $t['id'],
				'dia'       => $dia,
				'nombre'    => self::nombre( $t ),
				'iniciales' => mb_strtoupper( mb_substr( trim( (string) $t['nombres'] ), 0, 1 ) . mb_substr( trim( (string) $t['apellidos'] ), 0, 1 ) ),
				'oculto'    => (bool) (int) ( $t['cumple_oculto'] ?? 0 ),
				'area'      => (string) $t['area'],
			);
		}

		usort( $lista, static fn( array $a, array $b ): int => array( $a['dia'], $a['nombre'] ) <=> array( $b['dia'], $b['nombre'] ) );

		return $lista;
	}

	/** @return array<int, array<string, mixed>> Quienes cumplen ese día (Y-m-d). */
	public static function enDia( string $dia, bool $soloVisibles ): array {
		return array_values( array_filter( self::delMes( substr( $dia, 0, 7 ), $soloVisibles ), static fn( array $p ): bool => (int) substr( $dia, 8, 2 ) === $p['dia'] ) );
	}

	/**
	 * Los cumpleaños de los próximos días (hoy incluido).
	 *
	 * @return array<int, array{fecha: string, personas: array}>
	 */
	public static function proximos( string $desde, int $dias, bool $soloVisibles ): array {
		$out = array();

		for ( $i = 0; $i < $dias; $i++ ) {
			$fecha    = ( new DateTimeImmutable( $desde ) )->modify( '+' . $i . ' days' )->format( 'Y-m-d' );
			$personas = self::enDia( $fecha, $soloVisibles );

			if ( $personas ) {
				$out[] = array( 'fecha' => $fecha, 'personas' => $personas );
			}
		}

		return $out;
	}

	/** La persona muestra u oculta su cumpleaños a sus compañeros. */
	public static function mostrar( int $trabajadorId, bool $visible ): void {
		global $wpdb;

		$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'cumple_oculto' => $visible ? 0 : 1 ), array( 'id' => $trabajadorId ) );
		Auditoria::registrar( 'trabajador.cumple_visible', 'trabajador', $trabajadorId, null, array( 'cumple_visible' => $visible ? 'sí' : 'no' ), '', $trabajadorId );
	}

	/** "Ana Pérez": primer nombre y primer apellido. */
	public static function nombre( array $t ): string {
		return trim( strtok( trim( (string) $t['nombres'] ), ' ' ) . ' ' . strtok( trim( (string) $t['apellidos'] ), ' ' ) );
	}

	/** "Mar 2 de diciembre". */
	public static function fecha( string $dia ): string {
		return wp_date( 'D j \d\e F', strtotime( $dia . ' 12:00:00' ) );
	}
}
