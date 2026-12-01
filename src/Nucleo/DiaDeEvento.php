<?php

namespace Pekokis\Asistencia\Nucleo;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Día de evento de Pekokis (0.29.0): quien está en un evento no puede marcar
 * bien, así que ese día cuenta como trabajado exactamente según su horario,
 * sin tardanza, sin descuento de comida y sin horas extra. Si el evento cae
 * en su día libre, no suma horas (gerencia puede ajustarlas a mano).
 *
 * Las marcas de aquí solo existen para el cálculo: no se guardan, y el
 * registro de asistencia conserva las que la persona sí hizo.
 */
final class DiaDeEvento {
	/** @return array{0: string, 1: string}|null Entrada y salida de su horario ese día (null si es su día libre). */
	public static function horas( HorarioDelDia $horario ): ?array {
		if ( ! $horario->laborable || ! $horario->entrada || ! $horario->salida ) {
			return null;
		}

		return array( substr( $horario->entrada, 0, 5 ), substr( $horario->salida, 0, 5 ) );
	}

	/** @return Marca[] Entrada y fin de jornada a la hora de su horario, para calcular el día. */
	public static function marcas( HorarioDelDia $horario, string $dia, DateTimeZone $zona ): array {
		$horas = self::horas( $horario );

		if ( null === $horas ) {
			return array();
		}

		$utc = static fn( string $hora ): DateTimeImmutable => ( new DateTimeImmutable( $dia . ' ' . $hora, $zona ) )->setTimezone( new DateTimeZone( 'UTC' ) );

		return array(
			new Marca( TipoMarca::ENTRADA, $utc( $horas[0] ) ),
			new Marca( TipoMarca::SALIDA, $utc( $horas[1] ), CatalogoMotivos::porClave( 'fin_jornada' ) ),
		);
	}
}
