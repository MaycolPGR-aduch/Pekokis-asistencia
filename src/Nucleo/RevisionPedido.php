<?php

namespace Pekokis\Asistencia\Nucleo;

use DateTimeZone;

/**
 * Antes de enviar "olvidé marcar": ¿la marca pedida cabe en el día?
 *
 * Usa la misma regla que gerencia al aprobar (entradas y salidas alternadas,
 * MaquinaEstados::permite), pero responde con palabras del trabajador y le
 * sugiere qué quiso pedir. Así a Solicitudes no llegan pedidos imposibles de
 * aprobar (el 27/11 Marcos pidió su regreso como "Salida · Refrigerio").
 */
final class RevisionPedido {
	/**
	 * @param Marca[] $marcas     Marcas del día que cuentan.
	 * @param Marca[] $pedidas    Lo que la persona ya pidió para ese día y espera respuesta.
	 * @param Marca   $nueva      Lo que quiere pedir ahora.
	 * @return string|null Qué no cuadra, o null si se puede enviar.
	 */
	public static function problema( array $marcas, array $pedidas, Marca $nueva, DateTimeZone $zona ): ?string {
		$hora    = static fn( Marca $m ): string => $m->marcadoUtc->setTimezone( $zona )->format( 'H:i' );
		$pedida  = static fn( Marca $m ): bool => in_array( $m, $pedidas, true );
		$describe = static fn( Marca $m ): string => $pedida( $m )
			? 'lo que ya pediste: «' . self::etiqueta( $m ) . '» a las ' . $hora( $m )
			: 'tu «' . self::etiqueta( $m ) . '» de las ' . $hora( $m );

		foreach ( array_merge( $marcas, $pedidas ) as $m ) {
			if ( $m->tipo === $nueva->tipo && $hora( $m ) === $hora( $nueva ) && $m->motivo?->clave === $nueva->motivo?->clave ) {
				return $pedida( $m )
					? 'Ya pediste esa marca (' . self::etiqueta( $m ) . ' a las ' . $hora( $m ) . '). Espera la respuesta de gerencia.'
					: 'Esa marca ya está: ' . $describe( $m ) . '. No hace falta pedirla.';
			}
		}

		$antes = self::primerProblema( array_merge( $marcas, $pedidas ) );
		$con   = self::primerProblema( array_merge( $marcas, $pedidas, array( $nueva ) ) );

		if ( null === $con ) {
			return null;
		}

		[ $x, $previa ] = $con;

		if ( $x === $nueva ) {
			if ( TipoMarca::ENTRADA === $nueva->tipo ) {
				return 'A las ' . $hora( $nueva ) . ' ya estabas dentro (' . $describe( $previa ) . '). ¿Querías marcar una salida?';
			}

			return null === $previa
				? 'Ese día no tienes una entrada antes de las ' . $hora( $nueva ) . '. Revisa el día y la hora (las 8 de la noche son las 20:00), o pide primero tu entrada.'
				: 'A las ' . $hora( $nueva ) . ' ya habías salido (' . $describe( $previa ) . '). ¿Querías marcar tu regreso? Elige «Entrada o regreso».';
		}

		if ( null !== $antes || $x->marcadoUtc < $nueva->marcadoUtc ) {
			return 'Tu día ya tiene marcas que no cuadran (' . $describe( $x ) . '). Cuenta en el comentario qué pasó: gerencia revisará tu día.';
		}

		$tipo = TipoMarca::ENTRADA === $x->tipo ? 'entrada' : 'salida';

		return 'Después ya tienes ' . $describe( $x ) . ', y quedarían dos ' . $tipo . 's seguidas. Si es la misma ' . $tipo . ', no hace falta pedirla.';
	}

	/** "Entrada" o "Salida · Refrigerio", como en la app. */
	public static function etiqueta( Marca $m ): string {
		return TipoMarca::ENTRADA === $m->tipo ? 'Entrada' : 'Salida' . ( $m->motivo ? ' · ' . $m->motivo->nombre : '' );
	}

	/**
	 * La primera marca que no cabe en su lugar y la que va justo antes.
	 *
	 * @param Marca[] $marcas
	 * @return array{0: Marca, 1: ?Marca}|null
	 */
	private static function primerProblema( array $marcas ): ?array {
		$estado = Estado::FUERA;
		$previa = null;

		foreach ( MaquinaEstados::ordenar( $marcas ) as $m ) {
			if ( ! MaquinaEstados::permite( $estado, $m->tipo ) ) {
				return array( $m, $previa );
			}

			$estado = $m->estadoResultante();
			$previa = $m;
		}

		return null;
	}
}
