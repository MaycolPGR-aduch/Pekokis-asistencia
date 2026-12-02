<?php

namespace Pekokis\Asistencia\Nucleo;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Día de evento de Pekokis (0.29.0): quien está en un evento no puede marcar
 * bien, así que ese día cuenta como trabajado:
 *
 * - En un día laborable, exactamente según su horario: sin tardanza, sin
 *   descuento de comida y sin horas extra.
 * - En su día libre (sábado, domingo o feriado), con el horario del evento
 *   menos la comida (0.32.0). Esas horas se pagan como las de ese día.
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

	/** @return array{0: string, 1: string}|null El horario del evento, si es válido (HH:MM, la entrada antes que la salida). */
	public static function horasEvento( ?string $entrada, ?string $salida ): ?array {
		$entrada = substr( (string) $entrada, 0, 5 );
		$salida  = substr( (string) $salida, 0, 5 );

		if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $entrada ) || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $salida ) || $entrada >= $salida ) {
			return null;
		}

		return array( $entrada, $salida );
	}

	/**
	 * Marcas para calcular el día: las de su horario si trabaja ese día; si es su
	 * día libre, las del evento, con la comida a mitad de la jornada.
	 *
	 * @return Marca[]
	 */
	public static function marcas( HorarioDelDia $horario, string $dia, DateTimeZone $zona, ?string $entradaEvento = null, ?string $salidaEvento = null, int $comidaMin = 0 ): array {
		$enHorario = self::horas( $horario );
		$horas     = $enHorario ?? self::horasEvento( $entradaEvento, $salidaEvento );

		if ( null === $horas ) {
			return array();
		}

		$hora   = static fn( string $hhmm ): DateTimeImmutable => new DateTimeImmutable( $dia . ' ' . $hhmm, $zona );
		$utc    = static fn( DateTimeImmutable $d ): DateTimeImmutable => $d->setTimezone( new DateTimeZone( 'UTC' ) );
		$inicio = $hora( $horas[0] );
		$fin    = $hora( $horas[1] );
		$marcas = array( new Marca( TipoMarca::ENTRADA, $utc( $inicio ) ) );

		// En un día laborable la comida ya la descuenta la regla del horario; en el día libre, va marcada.
		$jornada = intdiv( $fin->getTimestamp() - $inicio->getTimestamp(), 60 );

		if ( null === $enHorario && $comidaMin > 0 && $jornada > $comidaMin ) {
			$sale     = $inicio->modify( '+' . intdiv( $jornada - $comidaMin, 2 ) . ' minutes' );
			$marcas[] = new Marca( TipoMarca::SALIDA, $utc( $sale ), CatalogoMotivos::porClave( 'refrigerio' ) );
			$marcas[] = new Marca( TipoMarca::ENTRADA, $utc( $sale->modify( '+' . $comidaMin . ' minutes' ) ) );
		}

		$marcas[] = new Marca( TipoMarca::SALIDA, $utc( $fin ), CatalogoMotivos::porClave( 'fin_jornada' ) );

		return $marcas;
	}
}
