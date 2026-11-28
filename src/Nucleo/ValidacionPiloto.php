<?php

namespace Pekokis\Asistencia\Nucleo;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Fin de la prueba piloto: lo que se pide para borrar lo registrado en la
 * prueba y empezar de cero (ver WordPress\PruebaPiloto).
 */
final class ValidacionPiloto {
	/** Lo que hay que escribir para confirmar. */
	public const PALABRA = 'BORRAR';

	/** El registro puede empezar hoy o hasta dentro de estos días. */
	public const MAX_DIAS = 31;

	/**
	 * @param array<string, mixed> $datos palabra, inicio (Y-m-d: desde qué día cuenta el registro).
	 * @return array<string, string> Campo => error.
	 */
	public static function errores( array $datos, string $hoy ): array {
		$errores = array();
		$inicio  = trim( (string) ( $datos['inicio'] ?? '' ) );

		if ( self::PALABRA !== mb_strtoupper( trim( (string) ( $datos['palabra'] ?? '' ) ) ) ) {
			$errores['palabra'] = 'Para confirmar, escribe ' . self::PALABRA . '.';
		}

		if ( ! ValidacionTrabajador::esFecha( $inicio ) ) {
			$errores['inicio'] = 'Indica desde qué día cuenta el registro.';
		} elseif ( $inicio < $hoy ) {
			$errores['inicio'] = 'No puede ser un día pasado: lo registrado antes de hoy se borra y esos días saldrían como faltas.';
		} elseif ( $inicio > self::maximo( $hoy ) ) {
			$errores['inicio'] = 'Como máximo, dentro de ' . self::MAX_DIAS . ' días.';
		}

		return $errores;
	}

	/** Último día que se puede poner como inicio del registro. */
	public static function maximo( string $hoy ): string {
		return ( new DateTimeImmutable( $hoy, new DateTimeZone( 'UTC' ) ) )->modify( '+' . self::MAX_DIAS . ' days' )->format( 'Y-m-d' );
	}
}
