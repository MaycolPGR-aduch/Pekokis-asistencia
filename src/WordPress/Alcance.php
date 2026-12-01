<?php

namespace Pekokis\Asistencia\WordPress;

use Pekokis\Asistencia\Nucleo\ValidacionTrabajador;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * A quiénes puede ver y sobre quiénes puede actuar el usuario del panel.
 *
 * - Con un rol limitado a ciertas áreas (Roles): solo las personas de esas
 *   áreas, en todas las pantallas, informes y acciones.
 * - Con VER_TODO (administrador, gerencia o un rol de "todo el taller"): todos.
 * - Si no (el jefe de la versión anterior): solo su equipo.
 *
 * Sin un rol por áreas nada cambia: fuera() es siempre falso y filtrar() no quita a nadie.
 */
final class Alcance {
	public const MENSAJE = 'Esa persona no está en las áreas que puedes ver.';

	/** @return string[] Áreas a las que está limitado el usuario actual ([] = sin límite por área). */
	public static function areas(): array {
		$rol = Roles::delUsuario( get_current_user_id() );

		return $rol && Roles::POR_AREAS === $rol['alcance'] ? (array) $rol['areas'] : array();
	}

	public static function limitado(): bool {
		return (bool) self::areas();
	}

	/** @return int[]|null Ids de las personas que puede ver (null = todas). */
	public static function ids(): ?array {
		$areas = self::areas();

		if ( $areas ) {
			return self::idsDeAreas( $areas );
		}

		if ( current_user_can( Capacidades::VER_TODO ) ) {
			return null;
		}

		return array_map(
			static fn( array $t ): int => (int) $t['id'],
			array_filter( Trabajadores::listar(), static fn( array $t ): bool => (int) $t['jefe_user_id'] === get_current_user_id() )
		);
	}

	/** ¿La persona está fuera de las áreas del usuario? (solo con un rol por áreas) */
	public static function fuera( int $trabajadorId ): bool {
		$areas = self::areas();

		return $areas && ! in_array( $trabajadorId, self::idsDeAreas( $areas ), true );
	}

	public static function error(): WP_Error {
		return new WP_Error( 'pka_alcance', self::MENSAJE );
	}

	/**
	 * Quita a quienes están fuera de las áreas del usuario (si tiene un rol por áreas).
	 *
	 * @param array<int, array<string, mixed>> $personas
	 * @return array<int, array<string, mixed>>
	 */
	public static function filtrar( array $personas ): array {
		$areas = self::areas();

		if ( ! $areas ) {
			return $personas;
		}

		$ids = self::idsDeAreas( $areas );

		return array_values( array_filter( $personas, static fn( array $t ): bool => in_array( (int) $t['id'], $ids, true ) ) );
	}

	/**
	 * @param string[] $areas
	 * @return int[] Personas (en cualquier estado) que tienen alguna de esas áreas.
	 */
	public static function idsDeAreas( array $areas ): array {
		global $wpdb;

		$claves = array_map( array( ValidacionTrabajador::class, 'claveArea' ), $areas );
		$tabla  = Tablas::nombre( 'trabajadores' );
		$ids    = array();

		foreach ( (array) $wpdb->get_results( "SELECT id, area FROM {$tabla} WHERE area <> ''", ARRAY_A ) as $f ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( array_intersect( $claves, array_map( array( ValidacionTrabajador::class, 'claveArea' ), ValidacionTrabajador::areas( (string) $f['area'] ) ) ) ) {
				$ids[] = (int) $f['id'];
			}
		}

		return $ids;
	}
}
