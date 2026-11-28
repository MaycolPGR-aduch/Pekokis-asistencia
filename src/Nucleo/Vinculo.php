<?php

namespace Pekokis\Asistencia\Nucleo;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Los días en que una persona trabajó aquí: desde su fecha de ingreso hasta su
 * cese, sin el tiempo en que estuvo cesada antes de volver (reincorporación).
 * Sin fecha de ingreso cuenta desde siempre, y sin cese, hasta hoy.
 *
 * Fuera de esos días no hay faltas ni jornadas, y el honorario del mes se
 * cuenta solo por los días en que trabajó aquí (ver PrePlanilla).
 */
final class Vinculo {
	/**
	 * @param array<int, array{0: string, 1: string}> $pausas [día del cese, día en que volvió]. Los días entre
	 *                                                        los dos no cuentan; esos dos, sí.
	 */
	public function __construct(
		public readonly ?string $ingreso = null,
		public readonly ?string $cese = null,
		public readonly array $pausas = array()
	) {}

	public function activo( string $dia ): bool {
		if ( ( null !== $this->ingreso && $dia < $this->ingreso ) || ( null !== $this->cese && $dia > $this->cese ) ) {
			return false;
		}

		foreach ( $this->pausas as [ $cese, $vuelta ] ) {
			if ( $dia > $cese && $dia < $vuelta ) {
				return false;
			}
		}

		return true;
	}

	/** ¿Trabajó aquí algún día entre esas fechas (las dos incluidas)? */
	public function algunDia( string $desde, string $hasta ): bool {
		foreach ( self::dias( $desde, $hasta ) as $dia ) {
			if ( $this->activo( $dia ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param string $mes Y-m.
	 * @return array{0: int, 1: int} Días del mes en que trabajó aquí y días que tiene el mes.
	 */
	public function diasDelMes( string $mes ): array {
		$dias = self::dias( $mes . '-01', self::finDeMes( $mes ) );

		return array( count( array_filter( $dias, fn( string $d ): bool => $this->activo( $d ) ) ), count( $dias ) );
	}

	/**
	 * Por qué no trabajó aquí todo el mes, en palabras.
	 *
	 * @param string $mes Y-m.
	 * @return string[] Por ejemplo "ingresó el 10/11/2026" o "cesó el 03/11/2026 y volvió el 17/11/2026".
	 */
	public function motivos( string $mes ): array {
		$desde  = $mes . '-01';
		$hasta  = self::finDeMes( $mes );
		$lineas = array();

		if ( null !== $this->ingreso && $this->ingreso > $desde && $this->ingreso <= $hasta ) {
			$lineas[] = 'ingresó el ' . self::fecha( $this->ingreso );
		}

		foreach ( $this->pausas as [ $cese, $vuelta ] ) {
			// Solo si algún día sin trabajar cae en el mes.
			if ( $cese < $hasta && $vuelta > $desde && self::siguiente( $cese ) < $vuelta ) {
				$lineas[] = 'cesó el ' . self::fecha( $cese ) . ' y volvió el ' . self::fecha( $vuelta );
			}
		}

		if ( null !== $this->cese && $this->cese >= $desde && $this->cese < $hasta ) {
			$lineas[] = 'cesó el ' . self::fecha( $this->cese );
		}

		return $lineas;
	}

	/** El día siguiente (Y-m-d). */
	public static function siguiente( string $dia ): string {
		return ( new DateTimeImmutable( $dia, new DateTimeZone( 'UTC' ) ) )->modify( '+1 day' )->format( 'Y-m-d' );
	}

	/** @return string[] */
	private static function dias( string $desde, string $hasta ): array {
		$dias = array();

		for ( $d = new DateTimeImmutable( $desde, new DateTimeZone( 'UTC' ) ); $d->format( 'Y-m-d' ) <= $hasta; $d = $d->modify( '+1 day' ) ) {
			$dias[] = $d->format( 'Y-m-d' );
		}

		return $dias;
	}

	private static function finDeMes( string $mes ): string {
		return ( new DateTimeImmutable( $mes . '-01', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-t' );
	}

	private static function fecha( string $dia ): string {
		return ( new DateTimeImmutable( $dia, new DateTimeZone( 'UTC' ) ) )->format( 'd/m/Y' );
	}
}
